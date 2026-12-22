<?php
/**
 * Removing ConsentDodo deletes its settings, unless ConsentDodo Pro is installed: Pro uses the same settings.
 * Consent records are kept unless CONSENT_DODO_DELETE_RECORDS is true, because they may be needed as proof of consent.
 *
 * @package ConsentDodo
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$consent_dodo_un = require __DIR__ . '/includes/uninstall-shared.php';
delete_metadata( 'user', 0, 'consent_dodo_hide_pro_link', '', true );
if ( ! $consent_dodo_un['other_installed']( 'consent-dodo-pro' ) ) {
	$consent_dodo_un['each_site']( $consent_dodo_un['delete_shared'] );
}
