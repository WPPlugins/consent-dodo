<?php
/**
 * Settings: defaults, reading, categories and the cookie list.
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every setting with its default. Wording is empty by default, which means "use the default text" in the language of
 * the page (see consent_dodo_t()). ConsentDodo Pro adds its own settings through the consent_dodo_defaults filter.
 */
function consent_dodo_defaults() {
	return apply_filters(
		'consent_dodo_defaults',
		array(
			// Wording: empty means the default text, translated into the language of the page.
			'title'                => '',
			'text'                 => '',
			'btn_accept'           => '',
			'btn_reject'           => '',
			'btn_custom'           => '',
			'about_title'          => '',
			'about_text'           => '',
			'updated_label'        => '',
			'site_label'           => '',
			'show_brand'           => 0,
			'lock_scroll'          => 1,
			'btn_save'             => '',
			'prefs_title'          => '',
			'prefs_intro'          => '',
			'always_on'            => '',
			'show_cookies'         => '',
			'revisit'              => '',
			'link_privacy'         => '',
			'link_cookies'         => '',
			'privacy_url'          => '',
			'cookie_url'           => '',
			// Categories (necessary is fixed and always on).
			'cat_necessary_label'  => '',
			'cat_necessary_desc'   => '',
			'cat_functional_on'    => 0,
			'cat_functional_label' => '',
			'cat_functional_desc'  => '',
			'cat_analytics_on'     => 1,
			'cat_analytics_label'  => '',
			'cat_analytics_desc'   => '',
			'cat_marketing_on'     => 0,
			'cat_marketing_label'  => '',
			'cat_marketing_desc'   => '',
			// Look.
			'position'             => 'middle-center',
			'backdrop'             => 'soft',
			'show_revisit'         => 1,
			'revisit_pos'          => 'left',
			// Integrations.
			'ga4_id'               => '',
			'ga_mode'              => 'basic',
			'gtm_id'               => '',
			'clarity_id'           => '',
			'meta_pixel'           => '',
			'ads_redact'           => 1,
			// Rules and records.
			'expiry_days'          => 180,
			'version'              => 1,
			'gpc'                  => 1,
			'reload'               => 1,
			'log'                  => 1,
			'retention'            => 24,
			'cookie_domain'        => '',
			'hide_on'              => '',
			'cookies'              => '',
		)
	);
}

/**
 * Default wording, translatable. Used whenever a wording setting is left empty.
 *
 * @return array Setting key => text.
 */
function consent_dodo_default_texts() {
	return array(
		'title'                => __( 'This website uses cookies', 'consent-dodo' ),
		'text'                 => __( 'We use cookies and similar technologies to run this site, remember your preferences, measure traffic and, with our advertising partners, show you relevant ads. Essential cookies are always on so the site works. The others are used only if you allow them. You can change or withdraw your choice at any time in Cookie settings.', 'consent-dodo' ),
		'btn_accept'           => __( 'Allow all', 'consent-dodo' ),
		'btn_reject'           => __( 'Deny', 'consent-dodo' ),
		'btn_custom'           => __( 'Choose what to allow', 'consent-dodo' ),
		'about_title'          => __( 'About cookies', 'consent-dodo' ),
		'about_text'           => __( "Cookies are small text files that websites store in your browser. The law lets us store cookies that are strictly necessary for this website to work. For every other kind of cookie, we need your permission first.\n\nYou can change or withdraw your consent at any time from the “Cookie settings” link or button on every page. Withdrawing is as easy as giving consent, and the cookies of the categories you switch off are deleted.\n\nYour choice applies to this website only. Some cookies are set by other companies whose services appear on our pages; they are listed with each category above.", 'consent-dodo' ),
		'updated_label'        => __( 'Your choice', 'consent-dodo' ),
		'btn_save'             => __( 'Save my choices', 'consent-dodo' ),
		'prefs_title'          => __( 'Choose what to allow', 'consent-dodo' ),
		'prefs_intro'          => __( 'Choose which cookies we may use. Strictly necessary cookies keep the site working and secure, so they are always on. Everything else stays off until you switch it on.', 'consent-dodo' ),
		'always_on'            => __( 'Always on', 'consent-dodo' ),
		'show_cookies'         => __( 'Show cookies', 'consent-dodo' ),
		'revisit'              => __( 'Cookie settings', 'consent-dodo' ),
		'link_privacy'         => __( 'Privacy Policy', 'consent-dodo' ),
		'link_cookies'         => __( 'Cookie Policy', 'consent-dodo' ),
		'cat_necessary_label'  => __( 'Strictly necessary', 'consent-dodo' ),
		'cat_necessary_desc'   => __( 'Needed for the website to work, stay secure and remember your cookie choices. These cannot be switched off.', 'consent-dodo' ),
		'cat_functional_label' => __( 'Functional', 'consent-dodo' ),
		'cat_functional_desc'  => __( 'Remember choices you make, such as language or region, and enable features like embedded videos and maps.', 'consent-dodo' ),
		'cat_analytics_label'  => __( 'Analytics', 'consent-dodo' ),
		'cat_analytics_desc'   => __( 'Help us understand how visitors use the site (pages visited, time spent, where visits come from) so we can improve it. The information is collected in a form that does not identify you directly.', 'consent-dodo' ),
		'cat_marketing_label'  => __( 'Marketing', 'consent-dodo' ),
		'cat_marketing_desc'   => __( 'Measure our advertising campaigns and show you more relevant ads on other websites.', 'consent-dodo' ),
		'cookies'              => implode(
			"\n",
			array(
				/* translators: One line of the default cookie list: name | provider | purpose | duration | category. Translate the provider, purpose and duration only. */
				__( 'consent_dodo | This website | Remembers your cookie choices and when you made them | 6 months | necessary', 'consent-dodo' ),
				/* translators: One line of the default cookie list: name | provider | purpose | duration | category. Translate the purpose and duration only. */
				__( 'wordpress_test_cookie | WordPress | Checks that your browser accepts cookies | Session | necessary', 'consent-dodo' ),
				/* translators: One line of the default cookie list: name | provider | purpose | duration | category. Translate the purpose and duration only. */
				__( '__cf_bm | Cloudflare | Tells people from bots, to protect the site | 30 minutes | necessary', 'consent-dodo' ),
			)
		),
	);
}

/**
 * A wording setting as the visitor should see it: the site's own text, or the default text in the page's language.
 *
 * @param string $key Setting key (title, text, btn_accept, cat_analytics_label, cookies…).
 * @return string
 */
function consent_dodo_t( $key ) {
	$o = consent_dodo_opt();
	/**
	 * Filters a wording setting before the default text is used (ConsentDodo Pro: the French wording on French pages).
	 *
	 * @param string $value Stored text ("" = use the default text).
	 * @param string $key   Setting key.
	 */
	$v = (string) apply_filters( 'consent_dodo_text', isset( $o[ $key ] ) ? (string) $o[ $key ] : '', $key );
	if ( '' !== trim( $v ) ) {
		return $v;
	}
	$d = consent_dodo_default_texts();
	return isset( $d[ $key ] ) ? $d[ $key ] : '';
}

/**
 * The wording settings (all of them can be left empty to use the default text).
 *
 * @return string[]
 */
function consent_dodo_text_keys() {
	return array_keys( consent_dodo_default_texts() );
}

/**
 * One setting, or all of them.
 *
 * @param string|null $key Setting.
 */
function consent_dodo_opt( $key = null ) {
	static $all = null;
	if ( null === $all ) {
		$all = wp_parse_args( (array) get_option( 'consent_dodo', array() ), consent_dodo_defaults() );
	}
	if ( null === $key ) {
		return $all;
	}
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/**
 * The categories visitors can choose, in order. Necessary is always first and locked.
 */
function consent_dodo_categories() {
	$o    = consent_dodo_opt();
	$cats = array(
		'necessary' => array(
			'label'  => consent_dodo_t( 'cat_necessary_label' ),
			'desc'   => consent_dodo_t( 'cat_necessary_desc' ),
			'locked' => true,
		),
	);
	foreach ( array( 'functional', 'analytics', 'marketing' ) as $c ) {
		if ( ! empty( $o[ "cat_{$c}_on" ] ) || consent_dodo_category_needed( $c ) ) {
			$cats[ $c ] = array(
				'label'  => consent_dodo_t( "cat_{$c}_label" ),
				'desc'   => consent_dodo_t( "cat_{$c}_desc" ),
				'locked' => false,
			);
		}
	}
	return $cats;
}

/**
 * A category is shown whenever an integration or a listed cookie needs it, even if switched off in settings.
 *
 * @param string $c Category.
 */
function consent_dodo_category_needed( $c ) {
	$o = consent_dodo_opt();
	if ( 'analytics' === $c && ( $o['ga4_id'] || $o['gtm_id'] || $o['clarity_id'] ) ) {
		return true;
	}
	if ( 'marketing' === $c && $o['meta_pixel'] ) {
		return true;
	}
	foreach ( consent_dodo_cookie_rows( false ) as $r ) {
		if ( $r['category'] === $c ) {
			return true;
		}
	}
	return false;
}

/**
 * Cookie list: the rows typed in settings plus the cookies of each switched-on integration.
 *
 * @param bool $with_integrations Add integration cookies.
 */
function consent_dodo_cookie_rows( $with_integrations = true ) {
	$o    = consent_dodo_opt();
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', consent_dodo_t( 'cookies' ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( count( $p ) < 5 || '' === $p[0] ) {
			continue;
		}
		$rows[] = array(
			'name'     => $p[0],
			'provider' => $p[1],
			'purpose'  => $p[2],
			'duration' => $p[3],
			'category' => sanitize_key( $p[4] ),
		);
	}
	if ( $with_integrations ) {
		if ( $o['ga4_id'] || $o['gtm_id'] ) {
			$rows[] = array(
				'name'     => '_ga',
				'provider' => 'Google Analytics',
				'purpose'  => __( 'Distinguishes one visitor from another', 'consent-dodo' ),
				'duration' => __( '2 years', 'consent-dodo' ),
				'category' => 'analytics',
			);
			$rows[] = array(
				'name'     => '_ga_*',
				'provider' => 'Google Analytics',
				'purpose'  => __( 'Keeps the state of a visit', 'consent-dodo' ),
				'duration' => __( '2 years', 'consent-dodo' ),
				'category' => 'analytics',
			);
		}
		if ( $o['clarity_id'] ) {
			$rows[] = array(
				'name'     => '_clck',
				'provider' => 'Microsoft Clarity',
				'purpose'  => __( 'Keeps the same visitor ID across visits', 'consent-dodo' ),
				'duration' => __( '1 year', 'consent-dodo' ),
				'category' => 'analytics',
			);
			$rows[] = array(
				'name'     => '_clsk',
				'provider' => 'Microsoft Clarity',
				'purpose'  => __( 'Joins page views into one recording', 'consent-dodo' ),
				'duration' => __( '1 day', 'consent-dodo' ),
				'category' => 'analytics',
			);
			$rows[] = array(
				'name'     => 'CLID',
				'provider' => 'Microsoft Clarity',
				'purpose'  => __( 'Recognises the visitor across Clarity sites', 'consent-dodo' ),
				'duration' => __( '1 year', 'consent-dodo' ),
				'category' => 'analytics',
			);
		}
		if ( $o['meta_pixel'] ) {
			$rows[] = array(
				'name'     => '_fbp',
				'provider' => 'Meta (Facebook)',
				'purpose'  => __( 'Measures ads and builds audiences', 'consent-dodo' ),
				'duration' => __( '3 months', 'consent-dodo' ),
				'category' => 'marketing',
			);
			$rows[] = array(
				'name'     => 'fr',
				'provider' => 'Meta (Facebook)',
				'purpose'  => 'Delivers and measures ads',
				'duration' => __( '3 months', 'consent-dodo' ),
				'category' => 'marketing',
			);
		}
	}
	return $rows;
}

/**
 * Clean a submitted settings form.
 *
 * @param array $in Raw.
 */
function consent_dodo_sanitize( $in ) {
	$d      = consent_dodo_defaults();
	$cur    = consent_dodo_opt();
	$out    = array();
	$in     = is_array( $in ) ? $in : array();
	$checks = array( 'cat_functional_on', 'cat_analytics_on', 'cat_marketing_on', 'show_revisit', 'ads_redact', 'gpc', 'reload', 'log', 'show_brand', 'lock_scroll' );
	// Each admin screen saves only its own fields; everything else keeps its current value.
	$only = isset( $in['_fields'] ) ? array_filter( explode( ',', sanitize_text_field( wp_unslash( $in['_fields'] ) ) ) ) : array();
	foreach ( $d as $k => $def ) {
		if ( $only && ! in_array( $k, $only, true ) && 'version' !== $k ) {
			$out[ $k ] = $cur[ $k ];
			continue;
		}
		if ( in_array( $k, $checks, true ) ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			continue;
		}
		$v = isset( $in[ $k ] ) ? wp_unslash( $in[ $k ] ) : $cur[ $k ];
		switch ( $k ) {
			case 'text':
			case 'prefs_intro':
			case 'cat_necessary_desc':
			case 'cat_functional_desc':
			case 'cat_analytics_desc':
			case 'cat_marketing_desc':
			case 'cookies':
			case 'hide_on':
			case 'about_text':
				$out[ $k ] = sanitize_textarea_field( $v );
				break;
			case 'privacy_url':
			case 'cookie_url':
				$out[ $k ] = esc_url_raw( trim( $v ) );
				break;
			case 'expiry_days':
				$out[ $k ] = max( 1, min( 395, (int) $v ) );
				break;
			case 'retention':
				$out[ $k ] = max( 1, min( 120, (int) $v ) );
				break;
			case 'version':
				$out[ $k ] = max( 1, (int) $v );
				break;
			case 'position':
				$out[ $k ] = in_array( $v, consent_dodo_positions(), true ) ? $v : $def;
				break;
			case 'backdrop':
				$out[ $k ] = in_array( $v, array( 'none', 'soft', 'dim' ), true ) ? $v : $def;
				break;
			case 'revisit_pos':
				$out[ $k ] = in_array( $v, array( 'left', 'right' ), true ) ? $v : $def;
				break;
			case 'ga_mode':
				$out[ $k ] = in_array( $v, array( 'basic', 'advanced' ), true ) ? $v : $def;
				break;
			case 'ga4_id':
				$v         = strtoupper( trim( $v ) );
				$out[ $k ] = preg_match( '/^G-[A-Z0-9]{4,20}$/', $v ) ? $v : '';
				break;
			case 'gtm_id':
				$v         = strtoupper( trim( $v ) );
				$out[ $k ] = preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $v ) ? $v : '';
				break;
			case 'clarity_id':
				$v         = strtolower( trim( $v ) );
				$out[ $k ] = preg_match( '/^[a-z0-9]{6,20}$/', $v ) ? $v : '';
				break;
			case 'meta_pixel':
				$v         = trim( $v );
				$out[ $k ] = preg_match( '/^\d{6,20}$/', $v ) ? $v : '';
				break;
			case 'cookie_domain':
				$v         = strtolower( trim( $v ) );
				$out[ $k ] = preg_match( '/^\.?[a-z0-9.-]+\.[a-z]{2,}$/', $v ) ? $v : '';
				break;
			case 'font':
				$out[ $k ] = preg_replace( '/[^a-zA-Z0-9 ,"\'-]/', '', $v );
				break;
			default:
				$out[ $k ] = sanitize_text_field( $v );
		}
	}
	// Keep stored settings this edition doesn't know (for example Pro's colours while Pro is switched off),
	// so nothing is lost when a site moves between the free and Pro editions.
	$stored = get_option( 'consent_dodo', array() );
	if ( is_array( $stored ) ) {
		$out = array_merge( array_diff_key( $stored, $out ), $out );
	}
	/**
	 * Filters the cleaned settings before they are saved (Pro checks its own fields here).
	 *
	 * @param array $out Clean settings.
	 * @param array $in  Submitted values (unslashed per field by the callback that reads them).
	 */
	return apply_filters( 'consent_dodo_sanitized', $out, $in );
}

/**
 * Look of the window: colours, corner roundness and font, as CSS variable values.
 * The default look is the Vitae look: a white window with the magenta-to-sunset buttons and side
 * line, white button text at 4.7:1 contrast or more, 20 px corners and the site's font. ConsentDodo Pro changes it
 * through the filter.
 *
 * @return array from, to, ink, bg, text, radius, font.
 */
function consent_dodo_style() {
	/**
	 * Filters the window's look.
	 *
	 * @param array $style from, to (accent and buttons), ink (headings, lines), bg, text, btn (button text) as hex
	 *                     colours; radius (px); font (CSS font-family).
	 */
	return apply_filters(
		'consent_dodo_style',
		array(
			'from'   => '#C70F8A',
			'to'     => '#C84A12',
			'ink'    => '#0E0A2B',
			'bg'     => '#FFFFFF',
			'text'   => '#3D3A5C',
			'btn'    => '#FFFFFF',
			'radius' => 20,
			'font'   => 'inherit',
		)
	);
}

/**
 * The places the window can appear in this edition.
 */
function consent_dodo_positions() {
	return consent_dodo_all_positions();
}

/**
 * Every position the window can take, in grid order (rows top, middle, bottom × columns left, center, right).
 *
 * @return string[]
 */
function consent_dodo_all_positions() {
	$out = array();
	foreach ( array( 'top', 'middle', 'bottom' ) as $r ) {
		foreach ( array( 'left', 'center', 'right' ) as $c ) {
			$out[] = $r . '-' . $c;
		}
	}
	return $out;
}

/**
 * Settings saved by 1.0.0 hold the English default wording. From 1.1.0 an empty setting means "default text in the
 * page's language", so stored texts still equal to the English defaults are emptied. Texts a site wrote are kept.
 */
function consent_dodo_upgrade() {
	if ( version_compare( (string) get_option( 'consent_dodo_settings_v', '0' ), '1.1.0', '>=' ) ) {
		return;
	}
	$o = get_option( 'consent_dodo' );
	if ( is_array( $o ) ) {
		$switched = switch_to_locale( 'en_US' );
		$english  = consent_dodo_default_texts();
		if ( $switched ) {
			restore_previous_locale();
		}
		foreach ( $english as $k => $text ) {
			if ( isset( $o[ $k ] ) && trim( str_replace( "\r", '', (string) $o[ $k ] ) ) === trim( $text ) ) {
				$o[ $k ] = '';
			}
		}
		update_option( 'consent_dodo', $o );
	}
	update_option( 'consent_dodo_settings_v', CONSENT_DODO_VERSION, false );
}
