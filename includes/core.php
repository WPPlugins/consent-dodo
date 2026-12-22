<?php
/**
 * ConsentDodo itself, shared by ConsentDodo (Light, WordPress.org) and ConsentDodo Pro (Vitae Portal). Both packages
 * are built from the same source by build.sh, so they never drift apart. Loaded by the main plugin file after its
 * guard, so only one copy can ever run.
 *
 * @package ConsentDodo
 */

defined( 'ABSPATH' ) || exit;

require_once CONSENT_DODO_DIR . 'includes/settings.php';
require_once CONSENT_DODO_DIR . 'includes/records.php';
require_once CONSENT_DODO_DIR . 'includes/frontend.php';
require_once CONSENT_DODO_DIR . 'includes/shortcodes.php';
if ( is_admin() ) {
	require_once CONSENT_DODO_DIR . 'includes/admin.php';
	require_once CONSENT_DODO_DIR . 'includes/ai.php';
}

register_deactivation_hook(
	CONSENT_DODO_FILE,
	function () {
		wp_clear_scheduled_hook( 'consent_dodo_purge' );
	}
);

/**
 * Activation: records table, default settings, daily clean-up.
 */
function consent_dodo_activate() {
	consent_dodo_install_table();
	if ( false === get_option( 'consent_dodo' ) ) {
		add_option( 'consent_dodo', consent_dodo_defaults(), '', true );
		update_option( 'consent_dodo_settings_v', CONSENT_DODO_VERSION, false );
	}
	if ( ! wp_next_scheduled( 'consent_dodo_purge' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'consent_dodo_purge' );
	}
}

/**
 * Keep the table and the schedule in place after updates (no re-activation needed).
 */
add_action(
	'admin_init',
	function () {
		if ( CONSENT_DODO_DB !== get_option( 'consent_dodo_db' ) ) {
			consent_dodo_install_table();
		}
		consent_dodo_upgrade();
		if ( ! wp_next_scheduled( 'consent_dodo_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'consent_dodo_purge' );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( CONSENT_DODO_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=consent-dodo' ) ) . '">' . esc_html__( 'Dashboard', 'consent-dodo' ) . '</a>' );
		return $links;
	}
);

/**
 * The ConsentDodo mark, "Shield Dodo": the dodo of Mauritius (Raphus cucullatus) with a privacy shield for a
 * body and a keyhole in it, drawn on a 64 × 64 grid. One colour; the eye and the keyhole are cut out with a mask.
 *
 * @param string $fill Colour (any CSS colour; "currentColor" follows the text colour).
 * @return string SVG markup.
 */
function consent_dodo_mark( $fill = 'currentColor' ) {
	static $n = 0;
	++$n;
	$m = 'cdodo-mark-' . $n;
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true" focusable="false">'
		. '<defs><mask id="' . $m . '"><rect width="64" height="64" fill="#fff"/>'
		. '<circle cx="37.2" cy="13.4" r="2.4" fill="#000"/><rect x="44.6" y="4" width="1.8" height="14" fill="#000"/>'
		. '<circle cx="24" cy="36" r="4.2" fill="#000"/><rect x="22.2" y="38" width="3.6" height="9.5" rx="1.8" fill="#000"/></mask></defs>'
		. '<g fill="' . esc_attr( $fill ) . '" mask="url(#' . $m . ')">'
		. '<path d="M8 22H40V36.5C40 47.5 33.5 55.5 24 60 14.5 55.5 8 47.5 8 36.5Z"/>'
		. '<rect x="31" y="12" width="8" height="16" rx="4"/><circle cx="37" cy="14.5" r="9"/>'
		. '<path d="M42 6.2H50.4A9.6 9.6 0 0 1 60 15.8V22.2A3 3 0 0 1 54 22.2V20A3.6 3.6 0 0 0 50.4 16.4H42Z"/>'
		. '</g></svg>';
}

/**
 * Allowed tags for printing the mark with wp_kses().
 *
 * @return array
 */
function consent_dodo_svg_kses() {
	$common = array(
		'x'         => true,
		'y'         => true,
		'width'     => true,
		'height'    => true,
		'rx'        => true,
		'fill'      => true,
		'transform' => true,
	);
	return array(
		'svg'     => array(
			'xmlns'       => true,
			'viewbox'     => true,
			'aria-hidden' => true,
			'focusable'   => true,
			'width'       => true,
			'height'      => true,
		),
		'defs'    => array(),
		'mask'    => array( 'id' => true ),
		'g'       => array(
			'fill' => true,
			'mask' => true,
		),
		'rect'    => $common,
		'ellipse' => array(
			'cx'        => true,
			'cy'        => true,
			'rx'        => true,
			'ry'        => true,
			'transform' => true,
		),
		'circle'  => array(
			'cx'   => true,
			'cy'   => true,
			'r'    => true,
			'fill' => true,
		),
		'path'    => array( 'd' => true ),
	);
}
