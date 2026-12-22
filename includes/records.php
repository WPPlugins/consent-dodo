<?php
/**
 * Consent records: proof of each choice (GDPR art. 7(1); DPA 2017 s. 24), kept for a set time, exportable.
 * Each row: random consent ID, time (UTC), action, categories, policy version, shortened IP, browser, page.
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name of the consent records table.
 *
 * @return string
 */
function consent_dodo_table() {
	global $wpdb;
	return $wpdb->prefix . 'consent_dodo_log';
}

/**
 * Create or update the consent records table.
 */
function consent_dodo_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t  = consent_dodo_table();
	$cs = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		consent_id varchar(40) NOT NULL,
		created datetime NOT NULL,
		action varchar(20) NOT NULL,
		categories varchar(190) NOT NULL,
		version int(11) NOT NULL DEFAULT 1,
		ip varchar(64) NOT NULL DEFAULT '',
		agent varchar(190) NOT NULL DEFAULT '',
		page varchar(190) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY consent_id (consent_id),
		KEY created (created)
	) {$cs};"
	);
	update_option( 'consent_dodo_db', CONSENT_DODO_DB );
}

/**
 * IP with the last part removed (IPv4 /24, IPv6 /48): enough to show a record is genuine, not enough to identify a person.
 */
function consent_dodo_anon_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		return preg_replace( '/\.\d+$/', '.0', $ip );
	}
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		$bin = inet_pton( $ip );
		return inet_ntop( substr( $bin, 0, 6 ) . str_repeat( "\0", 10 ) );
	}
	return '';
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'consent-dodo/v1',
			'/log',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // Visitors are anonymous; the input is checked strictly below.
				'callback'            => 'consent_dodo_rest_log',
			)
		);
	}
);

/**
 * Save one choice.
 *
 * @param WP_REST_Request $req Request.
 */
function consent_dodo_rest_log( $req ) {
	if ( ! consent_dodo_opt( 'log' ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	$id     = (string) $req->get_param( 'id' );
	$action = (string) $req->get_param( 'action' );
	$cats   = (array) $req->get_param( 'categories' );
	if ( ! preg_match( '/^[a-f0-9-]{16,40}$/', $id ) || ! in_array( $action, array( 'accept_all', 'reject_all', 'custom', 'gpc', 'withdraw' ), true ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}
	// At most 20 records an hour from one network, so the table can't be flooded.
	$key = 'consent_dodo_rl_' . md5( consent_dodo_anon_ip() . wp_salt( 'nonce' ) );
	$n   = (int) get_transient( $key );
	if ( $n >= 20 ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$allowed = array_keys( consent_dodo_categories() );
	$granted = array( 'necessary' );
	foreach ( $cats as $c ) {
		$c = sanitize_key( $c );
		if ( in_array( $c, $allowed, true ) && ! in_array( $c, $granted, true ) ) {
			$granted[] = $c;
		}
	}
	$page = esc_url_raw( (string) $req->get_param( 'page' ) );
	$path = (string) wp_parse_url( $page, PHP_URL_PATH );
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- the plugin's own table; nothing to cache.
	$wpdb->insert(
		consent_dodo_table(),
		array(
			'consent_id' => $id,
			'created'    => current_time( 'mysql', true ),
			'action'     => $action,
			'categories' => implode( ',', $granted ),
			'version'    => (int) consent_dodo_opt( 'version' ),
			'ip'         => consent_dodo_anon_ip(),
			'agent'      => substr( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '', 0, 190 ),
			'page'       => substr( $path, 0, 190 ),
		)
	);
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/**
 * Daily: delete records older than the retention period.
 */
add_action(
	'consent_dodo_purge',
	function () {
		global $wpdb;
		$months = max( 1, (int) consent_dodo_opt( 'retention' ) );
		$t      = consent_dodo_table();
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE created < %s", gmdate( 'Y-m-d H:i:s', strtotime( "-{$months} months" ) ) ) ); // phpcs:ignore WordPress.DB
	}
);
