<?php
/**
 * Admin: its own "ConsentDodo" menu (Overview, Banner & look, Categories & cookies, Integrations, Consent records,
 * Rules & tools) and a box on the WordPress Dashboard.
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Screens: slug => [ menu title, page title, field group or callback ].
 */
function consent_dodo_screens() {
	/**
	 * Filters the admin screens (ConsentDodo Pro adds "Website scan").
	 *
	 * @param array $screens slug => [ menu title, page title, field group or callback ].
	 */
	return apply_filters(
		'consent_dodo_screens',
		array(
			'consent-dodo'         => array( __( 'Overview', 'consent-dodo' ), __( 'ConsentDodo', 'consent-dodo' ), 'consent_dodo_screen_overview' ),
			'consent-dodo-banner'  => array( __( 'Banner & look', 'consent-dodo' ), __( 'Banner & look', 'consent-dodo' ), 'banner' ),
			'consent-dodo-cookies' => array( __( 'Categories & cookies', 'consent-dodo' ), __( 'Categories & cookies', 'consent-dodo' ), 'cookies' ),
			'consent-dodo-tags'    => array( __( 'Integrations', 'consent-dodo' ), __( 'Integrations', 'consent-dodo' ), 'tags' ),
			'consent-dodo-records' => array( __( 'Consent records', 'consent-dodo' ), __( 'Consent records', 'consent-dodo' ), 'consent_dodo_screen_records' ),
			'consent-dodo-rules'   => array( __( 'Rules & tools', 'consent-dodo' ), __( 'Rules & tools', 'consent-dodo' ), 'rules' ),
		)
	);
}

add_action(
	'admin_menu',
	function () {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( consent_dodo_mark( '#a7aaad' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		add_menu_page( __( 'ConsentDodo', 'consent-dodo' ), __( 'ConsentDodo', 'consent-dodo' ), 'manage_options', 'consent-dodo', 'consent_dodo_render_screen', $icon, 81 );
		foreach ( consent_dodo_screens() as $slug => $s ) {
			add_submenu_page( 'consent-dodo', $s[1], $s[0], 'manage_options', $slug, 'consent_dodo_render_screen' );
		}
	}
);

add_action(
	'admin_init',
	function () {
		register_setting( 'consent_dodo', 'consent_dodo', array( 'sanitize_callback' => 'consent_dodo_sanitize' ) );
	}
);

/**
 * Field groups: key => [ label, type, help, options ].
 *
 * @param string $group Group key.
 * @return array
 */
function consent_dodo_fields( $group ) {
	$f = array(
		'banner'  => array(
			__( 'Where it appears', 'consent-dodo' ) => array(
				'position'     => array( __( 'Position on the screen', 'consent-dodo' ), 'position', __( 'On phones the window always sits along the bottom of the screen.', 'consent-dodo' ) ),
				'backdrop'     => array(
					__( 'Behind the window', 'consent-dodo' ),
					'select',
					__( 'A backdrop keeps visitors on the window until they choose. Either way, “Deny” is always one click.', 'consent-dodo' ),
					array(
						'soft' => 'Soft shade (recommended)',
						'dim'  => 'Dark shade with blur',
						'none' => 'Nothing — the page stays usable',
					),
				),
				'lock_scroll'  => array( __( 'Stop the page scrolling while it is open', 'consent-dodo' ), 'checkbox' ),
				'show_revisit' => array( __( 'Round “Cookie settings” button after a choice', 'consent-dodo' ), 'checkbox', __( 'Lets visitors change their mind from any page. Any link to #cookie-settings (e.g. in the footer) opens the window too.', 'consent-dodo' ) ),
				'revisit_pos'  => array(
					__( 'Its position', 'consent-dodo' ),
					'select',
					'',
					array(
						'left'  => 'Bottom left',
						'right' => 'Bottom right',
					),
				),
			),
			__( 'Look', 'consent-dodo' )             => array(
				'site_label' => array( __( 'Name at the top left', 'consent-dodo' ), 'text', __( 'Empty: the site title (Settings → General).', 'consent-dodo' ) ),
				'show_brand' => array( __( 'Show “ConsentDodo · powered by Vitae” at the top right', 'consent-dodo' ), 'checkbox', __( 'Off by default. The Shield Dodo with the name, as plain text: it links nowhere.', 'consent-dodo' ) ),
			),
			__( 'Wording', 'consent-dodo' )          => array(
				'_wording_note' => array( '', 'note', __( 'Leave a box empty to use the default text shown in grey, which follows the language of the page.', 'consent-dodo' ) ),
				'_ai_review'    => array( '', 'ai_review' ),
				'title'         => array( __( 'Title', 'consent-dodo' ), 'text' ),
				'text'          => array( __( 'Message', 'consent-dodo' ), 'textarea' ),
				'btn_reject'    => array( __( '“Deny” button', 'consent-dodo' ), 'text', __( 'Shown with exactly the same look as “Allow all”, as GDPR and the Data Protection Act expect.', 'consent-dodo' ) ),
				'btn_accept'    => array( __( '“Allow all” button', 'consent-dodo' ), 'text' ),
				'btn_custom'    => array( __( '“Choose what to allow” link', 'consent-dodo' ), 'text', __( 'Under the two buttons; opens the list of categories.', 'consent-dodo' ) ),
				'prefs_title'   => array( __( 'Title of the list of categories', 'consent-dodo' ), 'text' ),
				'prefs_intro'   => array( __( 'Introduction to the list', 'consent-dodo' ), 'textarea' ),
				'btn_save'      => array( __( '“Save my choices” button', 'consent-dodo' ), 'text' ),
				'show_cookies'  => array( __( '“Show cookies” label', 'consent-dodo' ), 'text' ),
				'always_on'     => array( __( '“Always on” label', 'consent-dodo' ), 'text' ),
				'about_title'   => array( __( '“About cookies” heading', 'consent-dodo' ), 'text' ),
				'about_text'    => array( __( '“About cookies” text', 'consent-dodo' ), 'textarea', __( 'Leave an empty line between paragraphs.', 'consent-dodo' ) ),
				'updated_label' => array( __( '“Your choice” label (consent receipt)', 'consent-dodo' ), 'text' ),
				'revisit'       => array( __( '“Cookie settings” label', 'consent-dodo' ), 'text' ),
				'link_privacy'  => array( __( 'Privacy Policy link text', 'consent-dodo' ), 'text' ),
				'privacy_url'   => array( __( 'Privacy Policy address', 'consent-dodo' ), 'text', __( 'Empty: the page set in Settings → Privacy.', 'consent-dodo' ) ),
				'link_cookies'  => array( __( 'Cookie Policy link text', 'consent-dodo' ), 'text' ),
				'cookie_url'    => array( __( 'Cookie Policy address', 'consent-dodo' ), 'text', __( 'Empty: the page at /cookie-policy/ once it is published.', 'consent-dodo' ) ),
			),
		),
		'cookies' => array(
			__( 'Categories', 'consent-dodo' ) => array(
				'cat_necessary_label'  => array( __( 'Strictly necessary — name', 'consent-dodo' ), 'text' ),
				'cat_necessary_desc'   => array( __( 'Strictly necessary — description', 'consent-dodo' ), 'textarea' ),
				'cat_functional_on'    => array( __( 'Show “Functional”', 'consent-dodo' ), 'checkbox', __( 'A category also appears automatically when an integration or a listed cookie needs it.', 'consent-dodo' ) ),
				'cat_functional_label' => array( __( 'Functional — name', 'consent-dodo' ), 'text' ),
				'cat_functional_desc'  => array( __( 'Functional — description', 'consent-dodo' ), 'textarea' ),
				'cat_analytics_on'     => array( __( 'Show “Analytics”', 'consent-dodo' ), 'checkbox' ),
				'cat_analytics_label'  => array( __( 'Analytics — name', 'consent-dodo' ), 'text' ),
				'cat_analytics_desc'   => array( __( 'Analytics — description', 'consent-dodo' ), 'textarea' ),
				'cat_marketing_on'     => array( __( 'Show “Marketing”', 'consent-dodo' ), 'checkbox' ),
				'cat_marketing_label'  => array( __( 'Marketing — name', 'consent-dodo' ), 'text' ),
				'cat_marketing_desc'   => array( __( 'Marketing — description', 'consent-dodo' ), 'textarea' ),
			),
			__( 'Cookies', 'consent-dodo' )    => array(
				'cookies' => array( __( 'Cookies you use (one per line)', 'consent-dodo' ), 'code', __( 'name | provider | purpose | duration | category (necessary, functional, analytics or marketing). The cookies of your integrations are added automatically. Use * for a family, e.g. _ga_*. These names are also deleted when a visitor withdraws consent for their category.', 'consent-dodo' ) ),
			),
		),
		'tags'    => array(
			__( 'Tools that wait for consent', 'consent-dodo' ) => array(
				'gtm_id'     => array( __( 'Google Tag Manager ID', 'consent-dodo' ), 'text', __( 'GTM-XXXXXXX. Loads with the Analytics category. Add Google Analytics inside Tag Manager, not again below.', 'consent-dodo' ) ),
				'ga4_id'     => array( __( 'Google Analytics 4 ID (without Tag Manager)', 'consent-dodo' ), 'text', __( 'G-XXXXXXXXXX. Only when you don’t use Tag Manager.', 'consent-dodo' ) ),
				'ga_mode'    => array(
					__( 'Google Consent Mode', 'consent-dodo' ),
					'select',
					__( 'Basic is the safest choice under GDPR: nothing from Google loads until the visitor agrees. Advanced loads Google’s tags at once with everything denied (no cookies; anonymous pings let Google model the missing visits).', 'consent-dodo' ),
					array(
						'basic'    => 'Basic — load Google tags only after consent (recommended)',
						'advanced' => 'Advanced — load at once, cookieless until consent',
					),
				),
				'ads_redact' => array( __( 'Redact ad data while ad cookies are refused', 'consent-dodo' ), 'checkbox' ),
				'clarity_id' => array( __( 'Microsoft Clarity project ID', 'consent-dodo' ), 'text', __( 'Analytics category.', 'consent-dodo' ) ),
				'meta_pixel' => array( __( 'Meta (Facebook) Pixel ID', 'consent-dodo' ), 'text', __( 'Marketing category.', 'consent-dodo' ) ),
			),
		),
		'rules'   => array(
			__( 'Rules', 'consent-dodo' ) => array(
				'expiry_days'   => array( __( 'Remember a choice for (days)', 'consent-dodo' ), 'number', __( '180 (6 months) is the usual recommendation; 395 days at most.', 'consent-dodo' ) ),
				'gpc'           => array( __( 'Honour Global Privacy Control', 'consent-dodo' ), 'checkbox', __( 'Browsers that send this signal are treated as “Deny” (visitors can still opt in).', 'consent-dodo' ) ),
				'reload'        => array( __( 'Reload the page when someone withdraws consent', 'consent-dodo' ), 'checkbox', __( 'Stops scripts that were already running.', 'consent-dodo' ) ),
				'log'           => array( __( 'Keep consent records', 'consent-dodo' ), 'checkbox', __( 'Proof of consent, as GDPR art. 7 and the Data Protection Act require.', 'consent-dodo' ) ),
				'retention'     => array( __( 'Keep records for (months)', 'consent-dodo' ), 'number' ),
				'cookie_domain' => array( __( 'Share the choice across subdomains', 'consent-dodo' ), 'text', __( 'e.g. .example.com — empty: this site only.', 'consent-dodo' ) ),
				'hide_on'       => array( __( 'Don’t show the window on (one path per line)', 'consent-dodo' ), 'textarea', __( 'Nothing optional loads there either.', 'consent-dodo' ) ),
			),
		),
	);
	/**
	 * Filters the fields of the settings screens (ConsentDodo Pro adds its Branding section here).
	 *
	 * @param array  $fields Field groups: section title => [ key => [ label, type, help, options ] ].
	 * @param string $group  Screen group: banner, cookies, tags or rules.
	 */
	return apply_filters( 'consent_dodo_admin_fields', isset( $f[ $group ] ) ? $f[ $group ] : array(), $group );
}

/**
 * Admin styles and the media picker.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'index.php' === $hook && current_user_can( 'manage_options' ) ) {
			wp_add_inline_style( 'dashboard', '.cdodo-bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#f0f0f1;margin:6px 0 8px}.cdodo-bar i{display:block}.cdodo-legend{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:12px;color:#50575e}.cdodo-legend b{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}' );
			return;
		}
		if ( false === strpos( (string) $hook, 'consent-dodo' ) ) {
			return;
		}
		wp_add_inline_style(
			'common',
			'
		.cdodo-admin{max-width:1100px}.cdodo-admin__brand{display:flex;align-items:center;gap:12px;margin:18px 0 6px}.cdodo-admin__brand svg{width:36px;height:36px;color:#E0109B}.cdodo-edition{display:inline-block;margin-left:8px;padding:2px 9px;border-radius:99px;background:linear-gradient(100deg,#E0109B,#F26522);color:#fff;font-size:11px;font-weight:600;vertical-align:3px}
		.cdodo-admin__brand h1{padding:0;margin:0;font-size:24px;font-weight:700}.cdodo-admin__brand small{font-size:13px;color:#646970;font-weight:400;margin-left:6px}
		.cdodo-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin:18px 0}
		.cdodo-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:18px 20px;position:relative;overflow:hidden}
		.cdodo-card:before{content:"";position:absolute;left:20px;top:0;width:36px;height:3px;border-radius:0 0 3px 3px;background:linear-gradient(100deg,#E0109B,#F26522)}
		.cdodo-card h3{margin:4px 0 6px;font-size:13px;color:#646970;font-weight:600}.cdodo-card .n{font-size:30px;font-weight:700;line-height:1.1}
		.cdodo-bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#f0f0f1;margin:12px 0 8px}.cdodo-bar i{display:block}
		.cdodo-legend{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:12.5px;color:#50575e}.cdodo-legend b{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:5px;vertical-align:0}
		.cdodo-checks{list-style:none;margin:0;padding:0}.cdodo-checks li{display:flex;gap:10px;align-items:flex-start;padding:9px 0;border-bottom:1px solid #f0f0f1}.cdodo-checks li:last-child{border:0}
		.cdodo-ok,.cdodo-no{flex:0 0 20px;height:20px;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:12px;font-weight:700}.cdodo-ok{background:#00a32a}.cdodo-no{background:#dba617}
		.cdodo-pos{display:grid;grid-template-columns:repeat(3,64px);grid-template-rows:repeat(3,44px);gap:6px;padding:8px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:10px;width:max-content}
		.cdodo-pos label{position:relative;display:block;border:1px dashed #c3c4c7;border-radius:6px;background:#fff;cursor:pointer}
		.cdodo-pos input{position:absolute;opacity:0}.cdodo-pos span{position:absolute;inset:8px;border-radius:4px;background:#dcdcde;transition:background .2s}
		.cdodo-pos span.cdodo-pos__gap{position:static;inset:auto;display:block;background:none;border:1px dashed transparent}.cdodo-pos input:checked+span{background:linear-gradient(100deg,#E0109B,#F26522)}.cdodo-pos input:focus-visible+span{outline:2px solid #2271b1;outline-offset:2px}
	'
		);
	}
);

/**
 * Brand header of every ConsentDodo screen.
 *
 * @param string $title Screen title.
 */
function consent_dodo_header( $title ) {
	/**
	 * Filters the edition label shown next to the version ("Pro" when ConsentDodo Pro is active; empty otherwise).
	 *
	 * @param string $edition Label.
	 */
	$edition = (string) apply_filters( 'consent_dodo_edition', '' );
	echo '<div class="cdodo-admin__brand">' . wp_kses( consent_dodo_mark(), consent_dodo_svg_kses() ) . '<h1>' . esc_html( $title ) . ' <small>v' . esc_html( CONSENT_DODO_VERSION ) . ' · powered by Vitae</small>' . ( $edition ? '<span class="cdodo-edition">' . esc_html( $edition ) . '</span>' : '' ) . '</h1></div>';
}

/**
 * One screen: either a callback or a settings form for a field group.
 */
function consent_dodo_render_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'consent-dodo'; // phpcs:ignore WordPress.Security.NonceVerification
	$screens = consent_dodo_screens();
	$s       = isset( $screens[ $page ] ) ? $screens[ $page ] : $screens['consent-dodo'];
	echo '<div class="wrap cdodo-admin">';
	consent_dodo_header( $s[1] );
	/**
	 * Fires below the brand header of a ConsentDodo screen.
	 *
	 * @param string $page Screen slug.
	 */
	do_action( 'consent_dodo_after_header', $page );
	if ( is_callable( $s[2] ) ) {
		call_user_func( $s[2] );
	} else {
		consent_dodo_form( $s[2] );
		if ( 'rules' === $s[2] ) {
			consent_dodo_tools_box();
		}
	}
	echo '</div>';
}

/**
 * A settings form for one group of fields.
 *
 * @param string $group Group key (banner, cookies, tags, rules).
 */
function consent_dodo_form( $group ) {
	$o    = consent_dodo_opt();
	$keys = array();
	settings_errors();
	echo '<form method="post" action="options.php">';
	settings_fields( 'consent_dodo' );
	foreach ( consent_dodo_fields( $group ) as $title => $fields ) {
		echo '<h2 style="margin-top:26px">' . esc_html( $title ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $k => $f ) {
			if ( '_' === substr( $k, 0, 1 ) && 'note' === $f[1] ) {
				echo '<tr><td colspan="2" style="padding-left:0"><p class="description">' . esc_html( $f[2] ) . '</p></td></tr>';
				continue;
			}
			if ( '_' === substr( $k, 0, 1 ) ) {
				/**
				 * Prints a row that isn't a setting of its own (key starting with "_"), for example Pro's presets.
				 *
				 * @param string $k Row key.
				 * @param array  $f Row: label, type, help.
				 */
				do_action( 'consent_dodo_admin_row', $k, $f );
				continue;
			}
			$keys[] = $k;
			$v      = $o[ $k ];
			$dt     = consent_dodo_default_texts();
			/**
			 * Filters the grey default text shown in an empty wording box.
			 *
			 * @param string $placeholder Default text.
			 * @param string $k           Setting key.
			 */
			$ph   = (string) apply_filters( 'consent_dodo_field_placeholder', isset( $dt[ $k ] ) ? $dt[ $k ] : '', $k );
			$name = 'consent_dodo[' . $k . ']';
			$id   = 'cdodo-' . $k;
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
			switch ( $f[1] ) {
				case 'textarea':
				case 'code':
					echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . ( 'code' === $f[1] ? 8 : 4 ) . '" class="large-text' . ( 'code' === $f[1] ? ' code' : '' ) . '" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( $v ) . '</textarea>';
					break;
				case 'checkbox':
					echo '<label><input id="' . esc_attr( $id ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( (int) $v, 1, false ) . '> ' . esc_html__( 'Yes', 'consent-dodo' ) . '</label>';
					break;
				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
					foreach ( $f[3] as $ov => $ol ) {
						echo '<option value="' . esc_attr( $ov ) . '" ' . selected( $v, $ov, false ) . '>' . esc_html( $ol ) . '</option>';
					}
					echo '</select>';
					break;
				case 'position':
					echo '<div class="cdodo-pos" role="radiogroup" aria-label="' . esc_attr( $f[0] ) . '">';
					foreach ( consent_dodo_positions() as $p ) {
						$label = ucwords( str_replace( '-', ' ', $p ) );
						echo '<label title="' . esc_attr( $label ) . '"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $p ) . '" ' . checked( $v, $p, false ) . ( 'middle-center' === $p ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' aria-label="' . esc_attr( $label ) . '"><span></span></label>';
					}
					echo '</div>';
					break;
				case 'number':
					echo '<input id="' . esc_attr( $id ) . '" type="number" class="small-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">';
					break;
				default:
					if ( has_action( 'consent_dodo_admin_field_' . $f[1] ) ) {
						/**
						 * Prints a field of a type the core doesn't draw (Pro: color, media).
						 *
						 * @param string $id   Input id.
						 * @param string $name Input name.
						 * @param mixed  $v    Current value.
						 * @param array  $f    Field: label, type, help, options.
						 */
						do_action( 'consent_dodo_admin_field_' . $f[1], $id, $name, $v, $f );
						break;
					}
					echo '<input id="' . esc_attr( $id ) . '" type="text" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $ph ) . '">';
			}
			if ( ! empty( $f[2] ) ) {
				echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
	echo '<input type="hidden" name="consent_dodo[_fields]" value="' . esc_attr( implode( ',', $keys ) ) . '">';
	echo '<input type="hidden" name="consent_dodo[version]" value="' . (int) $o['version'] . '">';
	submit_button();
	echo '</form>';
}

/**
 * Statistics: [ accept_all => n, reject_all => n, custom => n, withdraw => n, gpc => n ].
 *
 * @param int $days Number of days to count.
 * @return array
 */
function consent_dodo_stats( $days = 30 ) {
	global $wpdb;
	$t    = consent_dodo_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT action, COUNT(*) n FROM {$t} WHERE created >= %s GROUP BY action", gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) ) ) ); // phpcs:ignore WordPress.DB
	$out  = array(
		'accept_all' => 0,
		'custom'     => 0,
		'reject_all' => 0,
		'withdraw'   => 0,
		'gpc'        => 0,
	);
	foreach ( (array) $rows as $r ) {
		$out[ $r->action ] = (int) $r->n;
	}
	return $out;
}

/**
 * The bar and legend showing the share of each choice.
 *
 * @param array $st Counts by choice.
 */
function consent_dodo_stats_bar( $st ) {
	$total  = array_sum( $st );
	$colors = array(
		'accept_all' => '#00a32a',
		'custom'     => '#E0109B',
		'reject_all' => '#1d2327',
		'withdraw'   => '#F26522',
		'gpc'        => '#8c8f94',
	);
	$names  = array(
		'accept_all' => __( 'Allow all', 'consent-dodo' ),
		'custom'     => __( 'Selection', 'consent-dodo' ),
		'reject_all' => __( 'Deny', 'consent-dodo' ),
		'withdraw'   => __( 'Withdrawn', 'consent-dodo' ),
		'gpc'        => __( 'Browser signal (GPC)', 'consent-dodo' ),
	);
	echo '<div class="cdodo-bar" role="img" aria-label="' . esc_attr__( 'Share of each choice', 'consent-dodo' ) . '">';
	foreach ( $st as $k => $n ) {
		if ( $n && $total ) {
			echo '<i style="width:' . esc_attr( round( 100 * $n / $total, 2 ) ) . '%;background:' . esc_attr( $colors[ $k ] ) . '"></i>';
		}
	}
	echo '</div><div class="cdodo-legend">';
	foreach ( $st as $k => $n ) {
		echo '<span><b style="background:' . esc_attr( $colors[ $k ] ) . '"></b>' . esc_html( $names[ $k ] ) . ' ' . (int) $n . ( $total ? ' (' . esc_html( round( 100 * $n / $total ) ) . '%)' : '' ) . '</span>';
	}
	echo '</div>';
}

/**
 * The Overview screen.
 */
function consent_dodo_screen_overview() {
	$o     = consent_dodo_opt();
	$st    = consent_dodo_stats();
	$total = array_sum( $st );
	$cp    = get_page_by_path( 'cookie-policy' );
	$check = get_option( 'consent_dodo_check' );
	$msg   = isset( $_GET['cdodo'] ) ? sanitize_key( wp_unslash( $_GET['cdodo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$tags  = array_filter( array( $o['gtm_id'] ? 'Tag Manager ' . $o['gtm_id'] : '', $o['ga4_id'] ? 'GA4 ' . $o['ga4_id'] : '', $o['clarity_id'] ? 'Clarity' : '', $o['meta_pixel'] ? 'Meta Pixel' : '' ) );
	if ( 'page' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'The Cookie Policy page is ready.', 'consent-dodo' ) . '</p></div>';
	}
	if ( 'reset' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Done: every visitor will be asked again on their next visit.', 'consent-dodo' ) . '</p></div>';
	}
	?>
	<p style="max-width:820px"><?php esc_html_e( 'Analytics and marketing stay off until a visitor agrees. “Deny” is as easy as “Allow all”, visitors can choose by category and change their mind at any time, and every choice is recorded as proof of consent.', 'consent-dodo' ); ?></p>
	<div class="cdodo-cards">
		<div class="cdodo-card"><h3><?php esc_html_e( 'Choices, last 30 days', 'consent-dodo' ); ?></h3><div class="n"><?php echo (int) $total; ?></div></div>
		<div class="cdodo-card"><h3><?php esc_html_e( 'Allowed analytics or more', 'consent-dodo' ); ?></h3><div class="n"><?php echo $total ? esc_html( round( 100 * ( $st['accept_all'] + $st['custom'] ) / $total ) ) . '%' : '—'; ?></div></div>
		<div class="cdodo-card"><h3><?php esc_html_e( 'Window', 'consent-dodo' ); ?></h3><div class="n" style="font-size:18px;padding-top:8px"><?php echo esc_html( ucwords( str_replace( '-', ' ', $o['position'] ) ) ); ?></div></div>
		<div class="cdodo-card"><h3><?php esc_html_e( 'Choices remembered for', 'consent-dodo' ); ?></h3><div class="n"><?php echo (int) $o['expiry_days']; ?> <span style="font-size:14px;font-weight:400"><?php esc_html_e( 'days', 'consent-dodo' ); ?></span></div></div>
	</div>
	<div class="cdodo-card" style="margin-bottom:14px"><h3><?php esc_html_e( 'What visitors chose (last 30 days)', 'consent-dodo' ); ?></h3><?php consent_dodo_stats_bar( $st ); ?></div>
	<div class="cdodo-card"><h3><?php esc_html_e( 'Checklist', 'consent-dodo' ); ?></h3>
		<ul class="cdodo-checks">
			<?php
			$checks = array(
				/* translators: %s: list of connected tools. */
				array( (bool) $tags, $tags ? sprintf( __( 'Waiting for consent: %s.', 'consent-dodo' ), implode( ', ', $tags ) ) : __( 'No analytics or marketing tool connected yet (Integrations).', 'consent-dodo' ) ),
				array( ! ( $o['gtm_id'] && $o['ga4_id'] ), $o['gtm_id'] && $o['ga4_id'] ? __( 'Both Tag Manager and a GA4 ID are set: visits may be counted twice. Keep GA4 inside Tag Manager only.', 'consent-dodo' ) : __( 'No duplicate Google tags.', 'consent-dodo' ) ),
				array( (bool) get_privacy_policy_url() || $o['privacy_url'], get_privacy_policy_url() || $o['privacy_url'] ? __( 'Privacy Policy linked.', 'consent-dodo' ) : __( 'No Privacy Policy page set (Settings → Privacy).', 'consent-dodo' ) ),
				array( (bool) $cp || $o['cookie_url'], $cp || $o['cookie_url'] ? __( 'Cookie Policy linked.', 'consent-dodo' ) : __( 'No Cookie Policy page yet — create it in Rules & tools.', 'consent-dodo' ) ),
				/* translators: %d: number of months. */
				array( (bool) $o['log'], $o['log'] ? sprintf( __( 'Consent records kept for %d months.', 'consent-dodo' ), (int) $o['retention'] ) : __( 'Consent records are switched off: you may not be able to prove consent.', 'consent-dodo' ) ),
				array( (bool) $o['show_revisit'] || true, __( 'Visitors can change their mind: the round button and any #cookie-settings link.', 'consent-dodo' ) ),
				/* translators: %d: number of days. */
				array( (int) $o['expiry_days'] <= 365, (int) $o['expiry_days'] <= 365 ? sprintf( __( 'Choices are asked again after %d days (6 to 12 months is usual; never more than 13).', 'consent-dodo' ), (int) $o['expiry_days'] ) : __( 'Choices are kept for more than a year: 6 to 12 months is usual.', 'consent-dodo' ) ),
				$check ? array( empty( $check['issues'] ) && empty( $check['error'] ), empty( $check['issues'] ) && empty( $check['error'] ) ? __( 'Before-consent check: nothing optional loads before a choice.', 'consent-dodo' ) : __( 'The before-consent check needs attention: see Rules & tools.', 'consent-dodo' ) ) : array( false, __( 'Run the before-consent check in Rules & tools (and again after each site update).', 'consent-dodo' ) ),
			);
			foreach ( $checks as $c ) {
				echo '<li><span class="' . ( $c[0] ? 'cdodo-ok' : 'cdodo-no' ) . '" aria-hidden="true">' . ( $c[0] ? '✓' : '!' ) . '</span><span>' . esc_html( $c[1] ) . '</span></li>';
			}
			?>
		</ul>
	</div>
	<p style="margin-top:16px"><a class="button button-primary" href="<?php echo esc_url( home_url( '/?cdodo-preview=1' ) ); ?>" target="_blank"><?php esc_html_e( 'See the window on the site', 'consent-dodo' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=consent-dodo-banner' ) ); ?>"><?php esc_html_e( 'Change its look', 'consent-dodo' ); ?></a></p>
	<?php
}

/**
 * The Consent records screen.
 */
function consent_dodo_screen_records() {
	global $wpdb;
	$t     = consent_dodo_table();
	$q     = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$paged = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
	$per   = 50;
	$where = $q ? $wpdb->prepare( 'WHERE consent_id LIKE %s', '%' . $wpdb->esc_like( $q ) . '%' ) : '';
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} {$where}" ); // phpcs:ignore WordPress.DB
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $paged - 1 ) * $per ) ); // phpcs:ignore WordPress.DB
	?>
	<p style="max-width:820px"><?php /* translators: %d: number of months. */ echo esc_html( sprintf( __( 'Each choice is kept for %d months as proof of consent: a random consent ID, the time (UTC), the choice, the policy version, a shortened IP address, the browser and the page. Visitors see their consent ID under “Choose what to allow”, so a question about their consent can be matched to a record.', 'consent-dodo' ), (int) consent_dodo_opt( 'retention' ) ) ); ?></p>
	<form method="get" style="display:flex;gap:8px;margin:12px 0"><input type="hidden" name="page" value="consent-dodo-records">
		<label class="screen-reader-text" for="cdodo-q"><?php esc_html_e( 'Find a consent ID', 'consent-dodo' ); ?></label>
		<input id="cdodo-q" type="search" name="id" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Find a consent ID', 'consent-dodo' ); ?>" class="regular-text">
		<button class="button"><?php esc_html_e( 'Search', 'consent-dodo' ); ?></button>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:12px"><?php wp_nonce_field( 'consent_dodo_tools' ); ?><input type="hidden" name="action" value="consent_dodo_tools"><button class="button" name="do" value="export"><?php esc_html_e( 'Export all records (CSV)', 'consent-dodo' ); ?></button></form>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Time (UTC)', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'Consent ID', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'Choice', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'Categories', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'Version', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'IP (shortened)', 'consent-dodo' ); ?></th><th><?php esc_html_e( 'Page', 'consent-dodo' ); ?></th></tr></thead>
		<tbody>
		<?php
		if ( ! $rows ) :
			?>
			<tr><td colspan="7"><?php esc_html_e( 'No records yet.', 'consent-dodo' ); ?></td></tr><?php endif; ?>
		<?php foreach ( (array) $rows as $r ) : ?>
			<tr><td><?php echo esc_html( $r->created ); ?></td><td><code><?php echo esc_html( $r->consent_id ); ?></code></td><td><?php echo esc_html( str_replace( '_', ' ', $r->action ) ); ?></td><td><?php echo esc_html( $r->categories ); ?></td><td><?php echo (int) $r->version; ?></td><td><?php echo esc_html( $r->ip ); ?></td><td><?php echo esc_html( $r->page ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	$pages = (int) ceil( $total / $per );
	if ( $pages > 1 ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
			paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				)
			)
		) . '</div></div>';
	}
}

/**
 * The Tools box under "Rules & tools".
 */
function consent_dodo_tools_box() {
	$cp = get_page_by_path( 'cookie-policy' );
	echo '<h2 style="margin-top:28px">' . esc_html__( 'Tools', 'consent-dodo' ) . '</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;flex-wrap:wrap;gap:8px">';
	wp_nonce_field( 'consent_dodo_tools' );
	echo '<input type="hidden" name="action" value="consent_dodo_tools">';
	if ( $cp ) {
		echo '<a class="button" href="' . esc_url( get_edit_post_link( $cp->ID ) ) . '">' . esc_html__( 'Edit the Cookie Policy page', 'consent-dodo' ) . '</a>';
	} else {
		echo '<button class="button button-primary" name="do" value="page">' . esc_html__( 'Create the Cookie Policy page', 'consent-dodo' ) . '</button>';
	}
	/**
	 * Prints more buttons in the Tools box (each a submit button with name="do").
	 */
	do_action( 'consent_dodo_tools_buttons' );
	echo '<button class="button" name="do" value="check">' . esc_html__( 'Run the before-consent check', 'consent-dodo' ) . '</button>';
	echo '<button class="button" name="do" value="reset" onclick="return confirm(\'' . esc_js( __( 'Ask every visitor for their consent again? Use this after adding new cookies or tools.', 'consent-dodo' ) ) . '\')">' . esc_html__( 'Ask everyone again', 'consent-dodo' ) . '</button>';
	echo '</form>';
	$check = get_option( 'consent_dodo_check' );
	if ( is_array( $check ) ) {
		echo '<div class="cdodo-card" style="margin-top:14px;max-width:820px"><h3>' . esc_html__( 'Before-consent check', 'consent-dodo' ) . '</h3>';
		/* translators: %s: date and time. */
		echo '<p>' . esc_html( sprintf( __( 'Home page fetched as a new visitor on %s.', 'consent-dodo' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $check['time'] ) ) ) . '</p>';
		if ( ! empty( $check['error'] ) ) {
			echo '<p><span class="cdodo-no" aria-hidden="true">!</span> ' . esc_html( $check['error'] ) . '</p>';
		} elseif ( empty( $check['issues'] ) ) {
			echo '<p><span class="cdodo-ok" aria-hidden="true">✓</span> ' . esc_html__( 'No tracker script, embed or optional cookie loads before the visitor chooses.', 'consent-dodo' ) . '</p>';
		} else {
			echo '<ul class="cdodo-checks">';
			foreach ( $check['issues'] as $issue ) {
				echo '<li><span class="cdodo-no" aria-hidden="true">!</span><span>' . esc_html( $issue ) . '</span></li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Block a script by changing it to type="text/plain" with data-cdodo-category="analytics" (or marketing, functional); for embeds use data-cdodo-src instead of src. Cookies the server sets must be strictly necessary, or be listed and blocked.', 'consent-dodo' ) . '</p>';
		}
		echo '</div>';
	}
}

/**
 * Before-consent check: fetch the home page the way a new visitor would (no cookies) and look for tracker scripts,
 * embeds and cookies that are active before any choice. Runs only when asked, and only against this site.
 *
 * @return array time, issues (messages), error.
 */
function consent_dodo_run_check() {
	$out = array(
		'time'   => time(),
		'issues' => array(),
		'error'  => '',
	);
	$res = wp_remote_get(
		add_query_arg( 'cdodo-check', wp_rand(), home_url( '/' ) ),
		array(
			'timeout'   => 20,
			'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WordPress core filter.
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$out['error'] = is_wp_error( $res ) ? $res->get_error_message() : __( 'The home page did not answer with 200 OK.', 'consent-dodo' );
		update_option( 'consent_dodo_check', $out, false );
		return $out;
	}
	$html     = (string) wp_remote_retrieve_body( $res );
	$trackers = array(
		'googletagmanager.com'   => 'Google Tag Manager / gtag.js',
		'google-analytics.com'   => 'Google Analytics',
		'googleadservices.com'   => 'Google Ads',
		'doubleclick.net'        => 'Google Ads (DoubleClick)',
		'connect.facebook.net'   => 'Meta Pixel',
		'clarity.ms'             => 'Microsoft Clarity',
		'hotjar.com'             => 'Hotjar',
		'snap.licdn.com'         => 'LinkedIn Insight Tag',
		'analytics.tiktok.com'   => 'TikTok Pixel',
		'bat.bing.com'           => 'Microsoft Advertising',
		'static.ads-twitter.com' => 'X (Twitter) Pixel',
		'youtube.com/embed'      => 'YouTube embed',
		'player.vimeo.com'       => 'Vimeo embed',
		'google.com/maps/embed'  => 'Google Maps embed',
	);
	$found    = array();
	if ( preg_match_all( '#<(script|iframe)\b([^>]*)>(.*?)</\1>#is', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $tag ) {
			$attrs = $tag[2];
			if ( preg_match( '#type\s*=\s*["\']text/plain["\']#i', $attrs ) || preg_match( '#id\s*=\s*["\']consent-dodo-#', $attrs ) ) {
				continue; // Waiting for consent, or ConsentDodo's own consent defaults.
			}
			$src = preg_match( '#\ssrc\s*=\s*["\']([^"\']+)#i', $attrs, $sm ) ? $sm[1] : '';
			foreach ( $trackers as $needle => $label ) {
				if ( false !== stripos( $src, $needle ) || ( '' === $src && false !== stripos( $tag[3], $needle ) ) ) {
					$found[ $label ] = $label;
				}
			}
		}
	}
	$o = consent_dodo_opt();
	foreach ( $found as $label ) {
		if ( 'advanced' === $o['ga_mode'] && 0 === strpos( $label, 'Google' ) ) {
			/* translators: %s: name of a tool. */
			$out['issues'][] = sprintf( __( '%s loads before a choice because Google Consent Mode is set to Advanced (cookieless pings). Choose Basic to load nothing from Google before consent.', 'consent-dodo' ), $label );
		} else {
			/* translators: %s: name of a tool. */
			$out['issues'][] = sprintf( __( '%s loads before a choice. Connect it under Integrations, or mark it to wait for consent.', 'consent-dodo' ), $label );
		}
	}
	$allowed = array( 'wordpress_test_cookie', 'wp-settings', 'wordpress_logged_in', 'wordpress_sec', 'PHPSESSID', 'woocommerce_cart_hash', 'woocommerce_items_in_cart', 'wp_woocommerce_session', 'consent_dodo' );
	foreach ( consent_dodo_cookie_rows() as $row ) {
		if ( 'necessary' === $row['category'] ) {
			$allowed[] = rtrim( $row['name'], '*' );
		}
	}
	foreach ( wp_remote_retrieve_cookies( $res ) as $c ) {
		$ok = false;
		foreach ( $allowed as $n ) {
			if ( '' !== $n && 0 === strpos( $c->name, $n ) ) {
				$ok = true;
				break;
			}
		}
		if ( ! $ok ) {
			/* translators: %s: cookie name. */
			$out['issues'][] = sprintf( __( 'The server sets the cookie “%s” before a choice. If it is not strictly necessary it needs consent; if it is, add it to the cookie list as strictly necessary.', 'consent-dodo' ), $c->name );
		}
	}
	update_option( 'consent_dodo_check', $out, false );
	return $out;
}

add_action(
	'admin_post_consent_dodo_tools',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'consent-dodo' ) );
		}
		check_admin_referer( 'consent_dodo_tools' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'check' === $do ) {
			consent_dodo_run_check();
			wp_safe_redirect( admin_url( 'admin.php?page=consent-dodo-rules' ) );
			exit;
		}
		if ( 'reset' === $do ) {
			$o            = (array) get_option( 'consent_dodo', array() );
			$o['version'] = (int) consent_dodo_opt( 'version' ) + 1;
			update_option( 'consent_dodo', wp_parse_args( $o, consent_dodo_defaults() ) );
			wp_safe_redirect( admin_url( 'admin.php?page=consent-dodo&cdodo=reset' ) );
			exit;
		}
		if ( 'page' === $do && ! get_page_by_path( 'cookie-policy' ) ) {
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Cookie Policy',
					'post_name'    => 'cookie-policy',
					'post_content' => consent_dodo_policy_content(),
				)
			);
			wp_safe_redirect( admin_url( 'admin.php?page=consent-dodo&cdodo=page' ) );
			exit;
		}
		if ( 'export' === $do ) {
			global $wpdb;
			$t = consent_dodo_table();
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename=consent-records-' . gmdate( 'Y-m-d' ) . '.csv' );
			$f = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			fputcsv( $f, array( 'time_utc', 'consent_id', 'choice', 'categories', 'version', 'ip_shortened', 'browser', 'page' ) );
			$offset = 0;
			do {
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT created, consent_id, action, categories, version, ip, agent, page FROM {$t} ORDER BY id ASC LIMIT 2000 OFFSET %d", $offset ), ARRAY_N ); // phpcs:ignore WordPress.DB
				foreach ( $rows as $r ) {
					fputcsv( $f, $r );
				}
				$offset += 2000;
				$batch   = count( $rows );
			} while ( 2000 === $batch );
			exit;
		}
		/**
		 * Runs a tool added with consent_dodo_tools_buttons (the nonce and capability are already checked).
		 *
		 * @param string $do Tool name.
		 */
		do_action( 'consent_dodo_tool', $do );
		wp_safe_redirect( admin_url( 'admin.php?page=consent-dodo' ) );
		exit;
	}
);

/**
 * Box on the WordPress Dashboard.
 */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'consent_dodo_widget',
			__( 'ConsentDodo — cookie choices (30 days)', 'consent-dodo' ),
			function () {
				$st = consent_dodo_stats();
				echo '<p style="margin-top:0"><strong>' . (int) array_sum( $st ) . '</strong> ' . esc_html__( 'choices recorded.', 'consent-dodo' ) . '</p>';
				consent_dodo_stats_bar( $st );
				echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=consent-dodo' ) ) . '">' . esc_html__( 'Open ConsentDodo', 'consent-dodo' ) . ' →</a></p>';
			}
		);
	}
);
