<?php
/**
 * Front end: Consent Mode defaults (first thing in <head>), the visitor's saved choice, blocked integrations,
 * the banner script and styles.
 *
 * Blocking your own scripts or embeds (works in any theme or page builder):
 *   <script type="text/plain" data-cdodo-category="analytics"> … </script>
 *   <script type="text/plain" data-cdodo-category="marketing" data-cdodo-src="https://…"></script>
 *   <iframe data-cdodo-category="functional" data-cdodo-src="https://www.youtube.com/embed/…"></iframe>
 * A link to "#cookie-settings" (or any element with data-cdodo-open) opens the preferences.
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the banner runs on this request.
 */
function consent_dodo_active() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_customize_preview() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( isset( $_GET['elementor-preview'] ) || ( isset( $_GET['cdodo-off'] ) && current_user_can( 'manage_options' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( preg_split( '/\r\n|\r|\n/', (string) consent_dodo_opt( 'hide_on' ) ) as $p ) {
		$p = trim( $p );
		if ( '' !== $p && untrailingslashit( $p ) === untrailingslashit( $path ) ) {
			return false;
		}
	}
	return (bool) apply_filters( 'consent_dodo_active', true );
}

/**
 * Configuration handed to the script.
 */
function consent_dodo_config() {
	$o    = consent_dodo_opt();
	$cats = array();
	$rows = consent_dodo_cookie_rows();
	foreach ( consent_dodo_categories() as $k => $c ) {
		$list = array();
		foreach ( $rows as $r ) {
			if ( $r['category'] === $k ) {
				$list[] = array( $r['name'], $r['provider'], $r['purpose'], $r['duration'] );
			}
		}
		$cats[] = array(
			'key'     => $k,
			'label'   => $c['label'],
			'desc'    => $c['desc'],
			'locked'  => $c['locked'],
			'cookies' => $list,
		);
	}
	$privacy = $o['privacy_url'] ? $o['privacy_url'] : ( get_privacy_policy_url() ? get_privacy_policy_url() : '' );
	$cookie  = $o['cookie_url'];
	if ( ! $cookie ) {
		$cp     = get_page_by_path( 'cookie-policy' );
		$cookie = $cp && 'publish' === $cp->post_status ? get_permalink( $cp ) : '';
	}
	$cfg = array(
		'v'        => (int) $o['version'],
		'days'     => (int) $o['expiry_days'],
		'gpc'      => (bool) $o['gpc'],
		'reload'   => (bool) $o['reload'],
		'log'      => (bool) $o['log'],
		'rest'     => esc_url_raw( rest_url( 'consent-dodo/v1/log' ) ),
		'domain'   => $o['cookie_domain'],
		'pos'      => $o['position'],
		'backdrop' => $o['backdrop'],
		'delay'    => 400,
		'revisit'  => $o['show_revisit'] ? $o['revisit_pos'] : '',
		'lock'     => (bool) $o['lock_scroll'],
		'site'     => '' !== trim( $o['site_label'] ) ? $o['site_label'] : get_bloginfo( 'name' ),
		'logo'     => '',
		'brand'    => $o['show_brand'] ? array( 'ConsentDodo', __( 'powered by Vitae', 'consent-dodo' ) ) : null,
		'cats'     => $cats,
		'links'    => array_values(
			array_filter(
				array(
					$privacy ? array( consent_dodo_t( 'link_privacy' ), $privacy ) : null,
					$cookie ? array( consent_dodo_t( 'link_cookies' ), $cookie ) : null,
				)
			)
		),
		't'        => array(
			'title'   => consent_dodo_t( 'title' ),
			'text'    => consent_dodo_t( 'text' ),
			'accept'  => consent_dodo_t( 'btn_accept' ),
			'reject'  => consent_dodo_t( 'btn_reject' ),
			'custom'  => consent_dodo_t( 'btn_custom' ),
			'save'    => consent_dodo_t( 'btn_save' ),
			'ptitle'  => consent_dodo_t( 'prefs_title' ),
			'pintro'  => consent_dodo_t( 'prefs_intro' ),
			'always'  => consent_dodo_t( 'always_on' ),
			'cookies' => consent_dodo_t( 'show_cookies' ),
			'revisit' => consent_dodo_t( 'revisit' ),
			'aboutT'  => consent_dodo_t( 'about_title' ),
			'about'   => consent_dodo_t( 'about_text' ),
			'back'    => __( 'Back', 'consent-dodo' ),
			'count'   => __( 'cookies', 'consent-dodo' ),
			'when'    => consent_dodo_t( 'updated_label' ),
			'close'   => __( 'Close', 'consent-dodo' ),
			'id'      => __( 'Your consent ID', 'consent-dodo' ),
			'th'      => array( __( 'Cookie', 'consent-dodo' ), __( 'Provider', 'consent-dodo' ), __( 'Purpose', 'consent-dodo' ), __( 'Duration', 'consent-dodo' ) ),
			'none'    => __( 'No cookies listed in this category.', 'consent-dodo' ),
		),
	);
	/**
	 * Filters the configuration handed to the banner script (Pro sets the logo here).
	 *
	 * @param array $cfg Configuration.
	 */
	return apply_filters( 'consent_dodo_config', $cfg );
}

/**
 * 1. First thing in <head>: Google Consent Mode v2 defaults (everything denied except security), then the
 *    saved choice of a returning visitor, so no Google tag ever runs before consent is known.
 */
add_action(
	'wp_head',
	function () {
		if ( ! consent_dodo_active() ) {
			return;
		}
		$o    = consent_dodo_opt();
		$code = "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}\n"
			. "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'denied',personalization_storage:'denied',security_storage:'granted',wait_for_update:500});\n"
			. ( $o['ads_redact'] ? "gtag('set','ads_data_redaction',true);\n" : '' )
			. 'window.ConsentDodoConfig=' . wp_json_encode( consent_dodo_config() ) . ";\n"
			. '(function(){try{var m=document.cookie.match(/(?:^|; )consent_dodo=([^;]*)/);if(!m)return;var s=JSON.parse(decodeURIComponent(m[1]));if(!s||s.v!==' . (int) $o['version'] . ")return;var c=s.c||[],g=function(k){return c.indexOf(k)>-1?'granted':'denied';};\n"
			. "gtag('consent','update',{analytics_storage:g('analytics'),ad_storage:g('marketing'),ad_user_data:g('marketing'),ad_personalization:g('marketing'),functionality_storage:g('functional'),personalization_storage:g('functional')});window.ConsentDodoSaved=s;}catch(e){}})();";
		wp_print_inline_script_tag( $code, array( 'id' => 'consent-dodo-defaults' ) );
		consent_dodo_print_integrations();
	},
	1
);

/**
 * 2. Integrations. "basic" (default): the tools' scripts are printed inert (type="text/plain") and run only after
 *    the visitor agrees to their category. "advanced": Google tags load at once with everything denied (cookieless
 *    pings), and use cookies only after consent. Each integration loads only when its ID is entered in the settings.
 */
function consent_dodo_print_integrations() {
	$o     = consent_dodo_opt();
	$early = 'advanced' === $o['ga_mode'];
	$wrap  = function ( $cat, $code, $src = '', $force = false ) {
		if ( $force ) {
			if ( $src ) {
				wp_print_script_tag(
					array(
						'src'   => esc_url( $src ),
						'async' => true,
					)
				);
			}
			if ( $code ) {
				wp_print_inline_script_tag( $code );
			}
			return;
		}
		if ( $src ) {
			wp_print_script_tag(
				array(
					'type'                => 'text/plain',
					'data-cdodo-category' => $cat,
					'data-cdodo-src'      => esc_url( $src ),
				)
			);
		}
		if ( $code ) {
			wp_print_inline_script_tag(
				$code,
				array(
					'type'                => 'text/plain',
					'data-cdodo-category' => $cat,
				)
			);
		}
	};
	if ( $o['gtm_id'] ) {
		$id = esc_js( $o['gtm_id'] );
		$wrap( 'analytics', "gtag('js',new Date());(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$id}');", '', $early );
	}
	if ( $o['ga4_id'] ) {
		$id = esc_js( $o['ga4_id'] );
		$wrap( 'analytics', "gtag('js',new Date());gtag('config','{$id}');", 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $o['ga4_id'] ), $early );
	}
	if ( $o['clarity_id'] ) {
		$id = esc_js( $o['clarity_id'] );
		$wrap( 'analytics', "(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','{$id}');window.clarity('consent');" );
	}
	if ( $o['meta_pixel'] ) {
		$id = esc_js( $o['meta_pixel'] );
		$wrap( 'marketing', "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{$id}');fbq('track','PageView');" );
	}
}

/**
 * 3. Script and styles (the look comes from consent_dodo_style()).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! consent_dodo_active() ) {
			return;
		}
		$st = consent_dodo_style();
		wp_enqueue_style( 'consent-dodo', CONSENT_DODO_URL . 'assets/consent.css', array(), CONSENT_DODO_VERSION );
		wp_add_inline_style(
			'consent-dodo',
			sprintf(
				'.cdodo-root{--cdodo-from:%1$s;--cdodo-to:%2$s;--cdodo-ink:%3$s;--cdodo-bg:%4$s;--cdodo-text:%5$s;--cdodo-radius:%6$dpx;--cdodo-font:%7$s;--cdodo-btn:%8$s}',
				esc_attr( $st['from'] ),
				esc_attr( $st['to'] ),
				esc_attr( $st['ink'] ),
				esc_attr( $st['bg'] ),
				esc_attr( $st['text'] ),
				(int) $st['radius'],
				esc_attr( $st['font'] ),
				esc_attr( $st['btn'] )
			)
		);
		wp_enqueue_script(
			'consent-dodo',
			CONSENT_DODO_URL . 'assets/consent.js',
			array(),
			CONSENT_DODO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => false,
			)
		);
	},
	5
);

/**
 * Elementor and similar builders: never cache-bust the banner into the editor.
 */
add_filter(
	'consent_dodo_active',
	function ( $on ) {
		return $on && ! ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() );
	}
);
