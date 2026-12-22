/*
 * ConsentDodo AI helper and wording review. Uses only the AI model built into Google Chrome (the Prompt API,
 * Gemini Nano), in the administrator's own browser. Nothing is sent to any server by ConsentDodo.
 */
( function () {
	'use strict';
	var cfg = window.ConsentDodoAI || { fields: {}, i18n: {} };
	var t = cfg.i18n || {};

	function say( el, text ) {
		if ( el ) {
			el.textContent = text || '';
		}
	}

	/**
	 * Ask Chrome's built-in model one question and get JSON back, shaped by a JSON Schema.
	 * Must be called from a click (Chrome only downloads the model after a user action).
	 */
	function known( message ) {
		var e = new Error( message );
		e.cdodo = true;
		return e;
	}

	function ask( system, question, schema, statusEl ) {
		if ( typeof window.LanguageModel === 'undefined' ) {
			return Promise.reject( known( t.noApi ) );
		}
		var fresh = false;
		var opts = {
			expectedInputs: [ { type: 'text', languages: [ 'en' ] } ],
			expectedOutputs: [ { type: 'text', languages: [ 'en' ] } ]
		};
		return window.LanguageModel.availability( opts ).then( function ( state ) {
			if ( 'unavailable' === state ) {
				throw known( t.unavailable );
			}
			if ( 'available' !== state ) {
				fresh = true;
				say( statusEl, t.download );
			}
			return window.LanguageModel.create( {
				expectedInputs: opts.expectedInputs,
				expectedOutputs: opts.expectedOutputs,
				initialPrompts: [ { role: 'system', content: system } ],
				monitor: function ( m ) {
					m.addEventListener( 'downloadprogress', function ( e ) {
						say( statusEl, ( t.progress || '%d' ).replace( '%d', Math.round( ( e.loaded || 0 ) * 100 ) ) );
					} );
				}
			} ).catch( function ( e ) {
				throw fresh ? known( t.dlFailed ) : e;
			} );
		} ).then( function ( session ) {
			say( statusEl, t.working );
			if ( session.contextWindow && session.contextWindow < 2048 ) {
				throw known( t.noApi ); // Not Google's model (Chromium's stand-in has a tiny window).
			}
			var check = session.measureContextUsage ? session.measureContextUsage( question, { responseConstraint: schema } ) : Promise.resolve( 0 );
			return Promise.resolve( check ).then( function ( need ) {
				if ( session.contextWindow && need > session.contextWindow - ( session.contextUsage || 0 ) ) {
					throw known( t.tooLong );
				}
				return session.prompt( question, { responseConstraint: schema } );
			} ).catch( function ( e ) {
				throw ( e && 'QuotaExceededError' === e.name ) ? known( t.tooLong ) : e;
			} ).then( function ( out ) {
				if ( session.destroy ) {
					session.destroy();
				}
				if ( 0 === String( out ).indexOf( 'On-device model is not available' ) ) {
					throw known( t.noApi ); // Chromium without Google's model just echoes the question back.
				}
				return JSON.parse( out );
			} );
		} );
	}

	window.CDodoAI = { ask: ask, say: say, i18n: t };

	// ---- Wording review (Banner & look screen) ----
	var box = document.getElementById( 'cdodo-ai-review' );
	if ( ! box ) {
		return;
	}
	var btn = box.querySelector( '[data-cdodo-ai-review]' );
	var status = box.querySelector( '.cdodo-ai__status' );
	var results = box.querySelector( '.cdodo-ai__results' );
	var keys = Object.keys( cfg.fields || {} );

	function input( k ) {
		return document.getElementById( 'cdodo-' + k );
	}
	function current( k ) {
		var el = input( k );
		var v = el ? el.value.trim() : '';
		return v || cfg.fields[ k ].default;
	}

	var SYSTEM = 'You review the wording of a website cookie consent banner, as an expert in the GDPR and plain English. ' +
		'Flag only real problems: pressure or nudging towards accepting (for example recommending acceptance, guilt, urgency, "we value your privacy" fluff), ' +
		'wording that makes Deny sound worse or harder than Allow all, vague or hidden purposes, statements that may mislead, jargon, ' +
		'and very long or hard sentences. The banner must say that the visitor can change or withdraw consent at any time. ' +
		'Do not flag text that is already clear and neutral. For each problem give the field key, the problem in one short sentence, ' +
		'and a replacement for the whole field with the same meaning, in plain British English, no longer than the original. Return at most 8 problems.';

	btn.addEventListener( 'click', function () {
		var text = keys.map( function ( k ) {
			return '[' + k + '] ' + cfg.fields[ k ].label + ': ' + current( k );
		} ).join( '\n' );
		var schema = {
			type: 'object',
			properties: {
				issues: {
					type: 'array',
					maxItems: 8,
					items: {
						type: 'object',
						properties: {
							field: { type: 'string', enum: keys },
							problem: { type: 'string' },
							suggestion: { type: 'string' }
						},
						required: [ 'field', 'problem', 'suggestion' ]
					}
				}
			},
			required: [ 'issues' ]
		};
		btn.disabled = true;
		results.textContent = '';
		// Small parts, so the text fits the model's context window on any computer.
		var parts = [];
		var part = '';
		text.split( '\n[' ).forEach( function ( line, n ) {
			line = ( n ? '[' : '' ) + line;
			if ( part && ( part.length + line.length ) > 1200 ) {
				parts.push( part );
				part = '';
			}
			part += ( part ? '\n' : '' ) + line;
		} );
		if ( part ) {
			parts.push( part );
		}
		var found = [];
		var chain = Promise.resolve();
		parts.forEach( function ( chunk, n ) {
			chain = chain.then( function () {
				if ( parts.length > 1 ) {
					say( status, ( t.part || '%1$d / %2$d' ).replace( '%1$d', n + 1 ).replace( '%2$d', parts.length ) );
				}
				return ask( SYSTEM, 'Review this banner wording. Each line is [field key] label: text.\n\n' + chunk, schema, status ).then( function ( data ) {
					found = found.concat( data && Array.isArray( data.issues ) ? data.issues : [] );
				} );
			} );
		} );
		chain.then( function () {
			var issues = found.filter( function ( i ) {
				return i && -1 !== keys.indexOf( i.field ) && 'string' === typeof i.suggestion && i.suggestion.trim();
			} ).slice( 0, 12 );
			say( status, issues.length ? ( t.found || '%d' ).replace( '%d', issues.length ) : t.none );
			issues.forEach( function ( i ) {
				var item = document.createElement( 'div' );
				item.className = 'cdodo-ai__item';
				var f = document.createElement( 'p' );
				f.className = 'cdodo-ai__field';
				f.textContent = cfg.fields[ i.field ].label;
				var pr = document.createElement( 'p' );
				pr.textContent = String( i.problem || '' ).slice( 0, 300 );
				var sg = document.createElement( 'p' );
				sg.className = 'cdodo-ai__sugg';
				sg.textContent = t.suggest + ' ' + String( i.suggestion ).slice( 0, 1200 );
				var use = document.createElement( 'button' );
				use.type = 'button';
				use.className = 'button button-small';
				use.textContent = t.use;
				use.addEventListener( 'click', function () {
					var el = input( i.field );
					if ( el ) {
						el.value = String( i.suggestion ).slice( 0, 1200 );
						el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
						el.focus();
					}
					use.disabled = true;
					use.textContent = t.used;
				} );
				item.appendChild( f );
				item.appendChild( pr );
				item.appendChild( sg );
				item.appendChild( use );
				results.appendChild( item );
			} );
		} ).catch( function ( e ) {
			say( status, e && e.cdodo ? e.message : t.failed );
		} ).then( function () {
			btn.disabled = false;
		} );
	} );
}() );
