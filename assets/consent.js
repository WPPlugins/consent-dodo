/*!
 * ConsentDodo 1.0.0 by Vitae — cookie consent. No dependencies.
 * Optional scripts stay inert (type="text/plain" data-cdodo-category="…") until their category is allowed.
 * API: ConsentDodo.open(), .has('analytics'), .get(), .on('analytics', fn)
 */
(function () {
	'use strict';
	var cfg = window.ConsentDodoConfig;
	if (!cfg || window.ConsentDodo) return;

	var NAME = 'consent_dodo', doc = document, state = null, listeners = {};
	var ui = null, mode = 'first', lastFocus = null, revisit = null;
	var cats = cfg.cats || [], optional = cats.filter(function (c) { return !c.locked; }).map(function (c) { return c.key; });
	var SEL = function (attr) { return '[data-cdodo-' + attr + ']'; };
	var attr = function (n, a) { return n.getAttribute('data-cdodo-' + a); };

	/* ---------- helpers ---------- */
	function el(tag, a, kids) {
		var n = doc.createElement(tag);
		if (a) Object.keys(a).forEach(function (k) {
			if (k === 'text') n.textContent = a[k];
			else if (k === 'html') n.innerHTML = a[k];
			else if (k === 'on') Object.keys(a.on).forEach(function (e) { n.addEventListener(e, a.on[e]); });
			else if (a[k] !== null && a[k] !== false) n.setAttribute(k, a[k] === true ? '' : a[k]);
		});
		(kids || []).forEach(function (k) { if (k) n.appendChild(typeof k === 'string' ? doc.createTextNode(k) : k); });
		return n;
	}
	function uuid() {
		if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });
	}
	function cookie(name) { var m = doc.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)')); return m ? m[1] : null; }
	function parse(v) { try { var s = JSON.parse(decodeURIComponent(v)); return s && s.v === cfg.v && Array.isArray(s.c) ? s : null; } catch (e) { return null; } }
	function read() {
		var s = cookie(NAME);
		return s ? parse(s) : null;
	}
	function write(s) {
		var c = NAME + '=' + encodeURIComponent(JSON.stringify(s)) + '; Max-Age=' + (cfg.days * 86400) + '; Path=/; SameSite=Lax';
		if (location.protocol === 'https:') c += '; Secure';
		if (cfg.domain) c += '; Domain=' + cfg.domain;
		doc.cookie = c;
	}
	function has(cat) { return cat === 'necessary' || !!(state && state.c.indexOf(cat) > -1); }
	var markN = 0;
	function mark(size) {   // Shield Dodo
		var m = 'cdodo-mark-js-' + (++markN);
		return '<svg viewBox="0 0 64 64" width="' + size + '" height="' + size + '" aria-hidden="true" focusable="false"><defs><mask id="' + m + '"><rect width="64" height="64" fill="#fff"/>'
			+ '<circle cx="37.2" cy="13.4" r="2.4" fill="#000"/><rect x="44.6" y="4" width="1.8" height="14" fill="#000"/>'
			+ '<circle cx="24" cy="36" r="4.2" fill="#000"/><rect x="22.2" y="38" width="3.6" height="9.5" rx="1.8" fill="#000"/></mask></defs>'
			+ '<g fill="currentColor" mask="url(#' + m + ')"><path d="M8 22H40V36.5C40 47.5 33.5 55.5 24 60 14.5 55.5 8 47.5 8 36.5Z"/>'
			+ '<rect x="31" y="12" width="8" height="16" rx="4"/><circle cx="37" cy="14.5" r="9"/>'
			+ '<path d="M42 6.2H50.4A9.6 9.6 0 0 1 60 15.8V22.2A3 3 0 0 1 54 22.2V20A3.6 3.6 0 0 0 50.4 16.4H42Z"/></g></svg>';
	}

	/* ---------- applying a choice ---------- */
	function consentMode() {
		if (typeof window.gtag !== 'function') return;
		var g = function (k) { return has(k) ? 'granted' : 'denied'; };
		gtag('consent', 'update', { analytics_storage: g('analytics'), ad_storage: g('marketing'), ad_user_data: g('marketing'), ad_personalization: g('marketing'), functionality_storage: g('functional'), personalization_storage: g('functional') });
		(window.dataLayer = window.dataLayer || []).push({ event: 'consent_dodo_update', consent_dodo: { analytics: has('analytics'), marketing: has('marketing'), functional: has('functional') } });
	}
	function activate() {
		doc.querySelectorAll('script[type="text/plain"]').forEach(function (old) {
			var cat = attr(old, 'category');
			if (!cat || !has(cat) || old.__cdodo) return;
			old.__cdodo = true;
			var s = doc.createElement('script');
			Array.prototype.forEach.call(old.attributes, function (a) { if (a.name !== 'type' && a.name.indexOf('data-cdodo-') !== 0) s.setAttribute(a.name, a.value); });
			var src = attr(old, 'src');
			if (src) { s.src = src; s.async = true; } else s.text = old.text;
			old.parentNode.insertBefore(s, old.nextSibling);
		});
		doc.querySelectorAll(SEL('src')).forEach(function (n) {
			if (n.tagName !== 'SCRIPT' && attr(n, 'category') && has(attr(n, 'category')) && !n.getAttribute('src')) n.setAttribute('src', attr(n, 'src'));
		});
		Object.keys(listeners).forEach(function (k) { if (has(k)) { listeners[k].forEach(function (fn) { try { fn(); } catch (e) {} }); listeners[k] = []; } });
	}
	function deleteCookies(cat) {
		var names = [];
		cats.forEach(function (c) { if (c.key === cat) c.cookies.forEach(function (r) { names.push(r[0]); }); });
		if (!names.length) return;
		var res = names.map(function (n) { return new RegExp('^' + n.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$'); });
		var host = location.hostname.split('.'), domains = [''];
		for (var i = 0; i < host.length - 1; i++) { var d = host.slice(i).join('.'); domains.push('; Domain=' + d, '; Domain=.' + d); }
		doc.cookie.split('; ').forEach(function (pair) {
			var name = pair.split('=')[0];
			if (name === NAME || !res.some(function (r) { return r.test(name); })) return;
			domains.forEach(function (d) { doc.cookie = name + '=; Max-Age=0; Path=/' + d; });
		});
	}
	function log(action) {
		if (!cfg.log || !cfg.rest || !window.fetch) return;
		try {
			fetch(cfg.rest, { method: 'POST', keepalive: true, credentials: 'omit', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ id: state.id, action: action, categories: state.c, page: location.href.split('#')[0].split('?')[0] }) });
		} catch (e) {}
	}
	function save(granted, action) {
		var before = state ? state.c.slice() : [];
		state = { v: cfg.v, id: state && state.id ? state.id : uuid(), ts: Date.now(), c: granted.filter(function (k) { return optional.indexOf(k) > -1; }) };
		write(state);
		consentMode();
		var withdrawn = before.filter(function (k) { return state.c.indexOf(k) < 0; });
		withdrawn.forEach(deleteCookies);
		log(withdrawn.length && action === 'custom' ? 'withdraw' : action);
		close(true); showRevisit();
		if (withdrawn.length && cfg.reload) { setTimeout(function () { location.reload(); }, 250); return; }
		activate();
	}
	function selected() {
		var g = [];
		optional.forEach(function (k) { var i = ui && ui.querySelector('input[data-cat="' + k + '"]'); if (i && i.checked) g.push(k); });
		return g;
	}

	/* ---------- the window: a short first view, and a "Choose what to allow" view in the same window ---------- */
	function sw(c) {
		var input = el('input', { type: 'checkbox', role: 'switch', id: 'cdodo-sw-' + c.key, 'data-cat': c.key, disabled: c.locked, 'aria-label': c.label });
		input.checked = c.locked || has(c.key);
		return el('span', { class: 'cdodo-switch' + (c.locked ? ' is-locked' : '') }, [input, el('span', { class: 'cdodo-switch__ui', 'aria-hidden': 'true' })]);
	}
	function linksRow() {
		if (!cfg.links || !cfg.links.length) return null;
		return el('p', { class: 'cdodo-links' }, cfg.links.map(function (l) { return el('a', { href: l[1], text: l[0] }); }));
	}
	function btn(act, text, cls, fn) {
		return el('button', { type: 'button', class: 'cdodo-btn ' + cls, 'data-cdodo-act': act, text: text, on: { click: fn } });
	}
	function equalPair() {   // Deny and Allow all: same size, same colour, side by side.
		return el('div', { class: 'cdodo-pair' }, [
			btn('deny', cfg.t.reject, 'cdodo-btn--main', function () { save([], 'reject_all'); }),
			btn('allow', cfg.t.accept, 'cdodo-btn--main', function () { save(optional.slice(), 'accept_all'); })
		]);
	}
	function viewIntro() {
		return el('section', { class: 'cdodo-view cdodo-view--intro', 'data-view': 'intro' }, [
			el('h2', { class: 'cdodo-h', id: 'cdodo-title', tabindex: '-1', text: cfg.t.title }),
			el('p', { class: 'cdodo-p', text: cfg.t.text }),
			linksRow(),
			equalPair(),
			el('button', { type: 'button', class: 'cdodo-more', 'data-cdodo-act': 'choose', on: { click: function () { setView('choose'); } } }, [
				el('span', { text: cfg.t.custom }), el('span', { class: 'cdodo-more__arrow', 'aria-hidden': 'true', text: '→' })
			])
		]);
	}
	function cookieTable(c) {
		if (!c.cookies.length) return el('p', { class: 'cdodo-none', text: cfg.t.none });
		return el('div', { class: 'cdodo-table' }, [el('table', null, [
			el('thead', null, [el('tr', null, cfg.t.th.map(function (h) { return el('th', { scope: 'col', text: h }); }))]),
			el('tbody', null, c.cookies.map(function (r) { return el('tr', null, r.map(function (v, i) { return el('td', null, [i === 0 ? el('code', { text: v }) : v]); })); }))
		])]);
	}
	function disclosure(label, id, kids, cls) {
		var body = el('div', { class: 'cdodo-disc__body', id: id, hidden: true }, kids);
		var b = el('button', { type: 'button', class: 'cdodo-disc', 'aria-expanded': 'false', 'aria-controls': id, on: { click: function () {
			var open = b.getAttribute('aria-expanded') === 'true'; b.setAttribute('aria-expanded', String(!open)); body.hidden = open;
		} } }, [el('span', { text: label }), el('span', { class: 'cdodo-disc__chev', 'aria-hidden': 'true' })]);
		return el('div', { class: cls || '' }, [b, body]);
	}
	function viewChoose() {
		var list = el('div', { class: 'cdodo-cats' }, cats.map(function (c) {
			var name = el('label', { class: 'cdodo-cat__name', for: 'cdodo-sw-' + c.key }, [c.label, el('span', { class: 'cdodo-count', text: c.cookies.length + ' ' + cfg.t.count })]);
			return el('div', { class: 'cdodo-cat' + (c.locked ? ' is-locked' : '') }, [
				el('div', { class: 'cdodo-cat__row' }, [
					c.locked ? el('span', { class: 'cdodo-cat__name' }, [c.label, el('span', { class: 'cdodo-count', text: c.cookies.length + ' ' + cfg.t.count })]) : name,
					c.locked ? el('span', { class: 'cdodo-always', text: cfg.t.always }) : sw(c)
				]),
				el('p', { class: 'cdodo-p cdodo-cat__desc', text: c.desc }),
				disclosure(cfg.t.cookies, 'cdodo-cookies-' + c.key, [cookieTable(c)], 'cdodo-cat__more')
			]);
		}));
		var about = String(cfg.t.about || '').split(/\n\s*\n/).filter(Boolean).map(function (p) { return el('p', { class: 'cdodo-p', text: p.trim() }); });
		var receipt = null;
		if (state) {
			receipt = el('div', { class: 'cdodo-receipt' }, [
				el('p', { class: 'cdodo-receipt__h', text: cfg.t.when }),
				el('p', { text: new Date(state.ts).toLocaleString() }),
				el('p', null, [cfg.t.id + ': ', el('code', { text: state.id })])
			]);
		}
		return el('section', { class: 'cdodo-view cdodo-view--choose', 'data-view': 'choose', hidden: true }, [
			el('div', { class: 'cdodo-sub' }, [
				el('button', { type: 'button', class: 'cdodo-back', 'aria-label': cfg.t.back, html: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>', on: { click: function () { setView('intro'); } } }),
				el('h2', { class: 'cdodo-h', id: 'cdodo-title-2', tabindex: '-1', text: cfg.t.ptitle })
			]),
			el('div', { class: 'cdodo-scroll', 'data-v-native-scroll': '' }, [
				el('p', { class: 'cdodo-p cdodo-intro', text: cfg.t.pintro }),
				list,
				receipt,
				about.length ? disclosure(cfg.t.aboutT, 'cdodo-about', about, 'cdodo-about') : null,
				linksRow()
			]),
			el('div', { class: 'cdodo-foot' }, [
				equalPair(),
				btn('save', cfg.t.save, 'cdodo-btn--line', function () { save(selected(), 'custom'); })
			])
		]);
	}
	function setView(v) {
		var d = ui.querySelector('.cdodo-dialog');
		d.setAttribute('data-view', v);
		d.setAttribute('aria-labelledby', v === 'choose' ? 'cdodo-title-2' : 'cdodo-title');
		ui.querySelectorAll('.cdodo-view').forEach(function (n) { n.hidden = n.getAttribute('data-view') !== v; });
		var h = ui.querySelector(v === 'choose' ? '#cdodo-title-2' : '#cdodo-title');
		if (h) h.focus({ preventScroll: true });
		var sc = ui.querySelector('.cdodo-scroll'); if (sc) sc.scrollTop = 0;
	}
	function build() {
		// Left: the website (its name, or with Pro its logo). Right: the ConsentDodo mark, "powered by Vitae" smaller.
		var site = cfg.logo
			? el('img', { class: 'cdodo-logo', src: cfg.logo, alt: cfg.site || '' })
			: el('span', { class: 'cdodo-site', text: cfg.site || '' });
		var brand = cfg.brand ? el('span', { class: 'cdodo-brand' }, [
			el('span', { class: 'cdodo-brand__icon', html: mark(18) }),
			el('span', { class: 'cdodo-brand__words' }, [el('span', { class: 'cdodo-brand__name', text: cfg.brand[0] }), el('span', { class: 'cdodo-brand__by', text: cfg.brand[1] })])
		]) : null;
		var head = el('div', { class: 'cdodo-head' }, [
			site,
			brand,
			mode === 'revisit' ? el('button', { type: 'button', class: 'cdodo-x', 'aria-label': cfg.t.close, html: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>', on: { click: function () { close(); } } }) : null
		]);
		var dialog = el('div', { class: 'cdodo-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'cdodo-title', tabindex: '-1', 'data-view': 'intro' }, [head, viewIntro(), viewChoose()]);
		return el('div', { class: 'cdodo-root cdodo-wrap cdodo-pos--' + cfg.pos + ' cdodo-bg--' + cfg.backdrop, lang: cfg.lang || null, 'data-v-native-scroll': '',
			on: { mousedown: function (e) { if (e.target === ui && mode === 'revisit') close(); } } }, [dialog]);
	}
	function open(e, how) {
		if (e && e.preventDefault) e.preventDefault();
		if (ui) return;
		mode = how || (state ? 'revisit' : 'first');
		lastFocus = doc.activeElement;
		ui = build();
		doc.body.appendChild(ui);
		if (mode === 'revisit') setView('choose');
		if (cfg.lock && cfg.backdrop !== 'none') doc.documentElement.classList.add('cdodo-lock');
		doc.addEventListener('keydown', trap, true);
		if (revisit) revisit.hidden = true;
		requestAnimationFrame(function () { ui.classList.add('is-in'); ui.querySelector('.cdodo-dialog').focus({ preventScroll: true }); });
	}
	function close(saved) {
		if (!ui || (mode === 'first' && !saved)) return;
		var u = ui; ui = null;
		u.classList.remove('is-in');
		doc.documentElement.classList.remove('cdodo-lock');
		doc.removeEventListener('keydown', trap, true);
		setTimeout(function () { if (u.parentNode) u.parentNode.removeChild(u); }, 350);
		if (revisit) revisit.hidden = false;
		if (lastFocus && lastFocus.focus && lastFocus !== doc.body) lastFocus.focus({ preventScroll: true });
	}
	function trap(e) {
		if (!ui) return;
		if (e.key === 'Escape') { e.preventDefault(); close(); return; }
		if (e.key !== 'Tab') return;
		var f = Array.prototype.filter.call(ui.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),[tabindex="0"]'), function (n) { return n.offsetParent !== null && n.tabIndex !== -1; });
		if (!f.length) return;
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
		else if (!ui.contains(doc.activeElement)) { e.preventDefault(); first.focus(); }
	}

	/* ---------- round "Cookie settings" button ---------- */
	function showRevisit() {
		if (!cfg.revisit || revisit) return;
		revisit = el('button', { type: 'button', lang: cfg.lang || null, class: 'cdodo-root cdodo-revisit cdodo-revisit--' + cfg.revisit, 'aria-label': cfg.t.revisit, title: cfg.t.revisit, on: { click: function (e) { open(e, 'revisit'); } } });
		revisit.innerHTML = mark(28);
		doc.body.appendChild(revisit);
	}

	/* ---------- start ---------- */
	doc.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('a[href$="#cookie-settings"],' + SEL('open'));
		if (!t) return;
		e.preventDefault(); e.stopPropagation(); open(null, state ? 'revisit' : 'first');
	}, true);

	window.ConsentDodo = {
		open: function () { open(null, state ? 'revisit' : 'first'); },
		has: has,
		get: function () { return state ? { id: state.id, categories: state.c.slice(), time: state.ts } : null; },
		on: function (cat, fn) { if (has(cat)) { try { fn(); } catch (e) {} } else { (listeners[cat] = listeners[cat] || []).push(fn); } }
	};

	function start() {
		if (Array.isArray(cfg.preset)) {           // A choice for this page view only: not saved, not logged, no window.
			state = { v: cfg.v, id: 'preset', ts: Date.now(), c: cfg.preset.slice() };
			activate(); consentMode(); return;
		}
		state = read();
		var preview = /[?&]cdodo-preview=1/.test(location.search);
		if (state) { activate(); showRevisit(); if (preview) open(null, 'revisit'); return; }
		if (cfg.gpc && navigator.globalPrivacyControl === true) { save([], 'gpc'); return; }
		setTimeout(function () { open(null, 'first'); }, cfg.delay || 400);
	}
	if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', start); else start();
})();
