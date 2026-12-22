<?php
/**
 * ConsentDodo (Light) only: one modest, dismissible link to ConsentDodo Pro on ConsentDodo's own Overview screen.
 * It is a plain link to the Vitae Portal: nothing is downloaded, installed or checked, and nothing is switched off.
 *
 * @package ConsentDodo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'consent_dodo_after_header',
	function ( $page ) {
		if ( 'consent-dodo' !== $page || ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), 'consent_dodo_hide_pro_link', true ) ) {
			return;
		}
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=consent_dodo_hide_pro_link' ), 'consent_dodo_hide_pro_link' );
		echo '<p class="cdodo-pro-link">'
			. '<a href="' . esc_url( 'https://portal.vitae.africa/products' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get ConsentDodo Pro', 'consent-dodo' ) . '</a> · '
			. '<span class="description">' . esc_html__( 'Your own colours and logo, English and French, and the website scan.', 'consent-dodo' ) . '</span> '
			. '<a href="' . esc_url( $hide ) . '" class="cdodo-pro-link__hide">' . esc_html__( 'Hide', 'consent-dodo' ) . '</a></p>';
	}
);

add_action(
	'admin_post_consent_dodo_hide_pro_link',
	function () {
		check_admin_referer( 'consent_dodo_hide_pro_link' );
		if ( current_user_can( 'manage_options' ) ) {
			update_user_meta( get_current_user_id(), 'consent_dodo_hide_pro_link', 1 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=consent-dodo' ) );
		exit;
	}
);
