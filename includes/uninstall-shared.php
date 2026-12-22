<?php
/**
 * Removal of ConsentDodo's shared data, used by the uninstall routines of both ConsentDodo and ConsentDodo Pro.
 * Returns closures rather than declaring functions, so removing both plugins in one go can't redeclare anything.
 *
 * @package ConsentDodo
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

return array(
	// Whether the other ConsentDodo package (by its text domain) is still on disk. It uses the same settings.
	'other_installed' => static function ( $text_domain ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $file => $data ) {
			if ( isset( $data['TextDomain'] ) && $text_domain === $data['TextDomain'] && file_exists( WP_PLUGIN_DIR . '/' . $file ) ) {
				return true;
			}
		}
		return false;
	},
	// Run a callback once for each website (each site of a multisite network).
	'each_site'       => static function ( $callback ) {
		if ( ! is_multisite() ) {
			$callback();
			return;
		}
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			switch_to_blog( $site_id );
			$callback();
			restore_current_blog();
		}
	},
	// The settings and schedules both packages share. Consent records are kept unless CONSENT_DODO_DELETE_RECORDS is
	// true, because they may be needed as proof of consent.
	'delete_shared'   => static function () {
		delete_option( 'consent_dodo' );
		delete_option( 'consent_dodo_db' );
		delete_option( 'consent_dodo_check' );
		delete_option( 'consent_dodo_scan' );
		delete_option( 'consent_dodo_settings_v' );
		wp_clear_scheduled_hook( 'consent_dodo_purge' );
		if ( defined( 'CONSENT_DODO_DELETE_RECORDS' ) && CONSENT_DODO_DELETE_RECORDS ) {
			global $wpdb;
			$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'consent_dodo_log' ); // phpcs:ignore WordPress.DB
		}
	},
);
