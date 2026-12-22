<?php
/**
 * Plugin Name:       ConsentDodo Cookie Consent
 * Description:       Cookie consent made in Mauritius: blocks analytics and marketing until visitors agree, with equal Deny / Allow all choices, Google Consent Mode v2 and proof of consent.
 * Version:           1.4.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Vitae
 * Author URI:        https://vitae.africa
 * Text Domain:       consent-dodo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'consent_dodo_light_pro_is_active' ) ) {
	/**
	 * Whether ConsentDodo Pro is active on this website. Pro already contains everything in this plugin, so this
	 * plugin then steps aside and loads nothing. Only the active-plugins lists are read: no request is made.
	 *
	 * @return bool
	 */
	function consent_dodo_light_pro_is_active() {
		$file = 'consent-dodo-pro/consent-dodo-pro.php';
		if ( ! defined( 'WP_PLUGIN_DIR' ) || ! file_exists( WP_PLUGIN_DIR . '/' . $file ) ) {
			return false;
		}
		if ( in_array( $file, (array) get_option( 'active_plugins', array() ), true ) ) {
			return true;
		}
		return is_multisite() && isset( ( (array) get_site_option( 'active_sitewide_plugins', array() ) )[ $file ] );
	}
}

// Only one copy of ConsentDodo may run. If ConsentDodo Pro has loaded, or is about to, stop here.
if ( defined( 'CONSENT_DODO_VERSION' ) || consent_dodo_light_pro_is_active() ) {
	return;
}

define( 'CONSENT_DODO_VERSION', '1.4.1' );
define( 'CONSENT_DODO_FILE', __FILE__ );
define( 'CONSENT_DODO_DIR', plugin_dir_path( __FILE__ ) );
define( 'CONSENT_DODO_URL', plugin_dir_url( __FILE__ ) );
define( 'CONSENT_DODO_DB', '1' );

require_once CONSENT_DODO_DIR . 'includes/core.php';
if ( is_admin() ) {
	require_once CONSENT_DODO_DIR . 'includes/light.php';
}

register_activation_hook( __FILE__, 'consent_dodo_activate' );
