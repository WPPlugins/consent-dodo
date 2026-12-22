<?php
/**
 * Shortcodes:
 *   [consent_dodo_cookie_list]                     every cookie, grouped by category (for the Cookie Policy)
 *   [consent_dodo_cookie_settings text="…"]        a link that opens the cookie preferences
 *
 * @package ConsentDodo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode(
	'consent_dodo_cookie_list',
	function () {
		$rows = consent_dodo_cookie_rows();
		$out  = '<div class="cdodo-list">';
		foreach ( consent_dodo_categories() as $k => $c ) {
			$out .= '<h3 class="cdodo-list__cat">' . esc_html( $c['label'] ) . ( $c['locked'] ? ' <span>' . esc_html( consent_dodo_opt( 'always_on' ) ) . '</span>' : '' ) . '</h3>';
			$out .= '<p>' . esc_html( $c['desc'] ) . '</p>';
			$list = array_filter(
				$rows,
				function ( $r ) use ( $k ) {
					return $r['category'] === $k;
				}
			);
			if ( ! $list ) {
				$out .= '<p class="cdodo-list__none">' . esc_html__( 'We don’t use any cookies in this category at the moment.', 'consent-dodo' ) . '</p>';
				continue;
			}
			$out .= '<div class="cdodo-list__wrap"><table class="cdodo-list__table"><thead><tr><th scope="col">' . esc_html__( 'Cookie', 'consent-dodo' ) . '</th><th scope="col">' . esc_html__( 'Provider', 'consent-dodo' ) . '</th><th scope="col">' . esc_html__( 'Purpose', 'consent-dodo' ) . '</th><th scope="col">' . esc_html__( 'Duration', 'consent-dodo' ) . '</th></tr></thead><tbody>';
			foreach ( $list as $r ) {
				$out .= '<tr><td><code>' . esc_html( $r['name'] ) . '</code></td><td>' . esc_html( $r['provider'] ) . '</td><td>' . esc_html( $r['purpose'] ) . '</td><td>' . esc_html( $r['duration'] ) . '</td></tr>';
			}
			$out .= '</tbody></table></div>';
		}
		return $out . '</div>';
	}
);

add_shortcode(
	'consent_dodo_cookie_settings',
	function ( $atts ) {
		$a = shortcode_atts( array( 'text' => consent_dodo_opt( 'revisit' ) ), $atts );
		return '<a href="#cookie-settings" class="cdodo-open-link" data-cdodo-open>' . esc_html( $a['text'] ) . '</a>';
	}
);

/**
 * Styles for the cookie list (only on pages that use it).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		global $post;
		if ( $post && has_shortcode( (string) $post->post_content, 'consent_dodo_cookie_list' ) ) {
			wp_enqueue_style( 'consent-dodo' );
		}
	},
	20
);

/**
 * The Cookie Policy page text (ConsentDodo → Tools → Create the Cookie Policy page).
 */
function consent_dodo_policy_content() {
	$priv = get_privacy_policy_url();
	$pp   = $priv ? '<a href="' . esc_url( $priv ) . '">' . esc_html__( 'Privacy Policy', 'consent-dodo' ) . '</a>' : esc_html__( 'Privacy Policy', 'consent-dodo' );
	$p    = function ( $t ) {
		return "<!-- wp:paragraph -->\n<p>{$t}</p>\n<!-- /wp:paragraph -->\n\n";
	};
	$h    = function ( $t ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$t}</h2>\n<!-- /wp:heading -->\n\n";
	};
	/* translators: %s: link to the Privacy Policy. */
	$c  = $p( sprintf( esc_html__( 'This Cookie Policy explains what cookies are, which ones we use on this website, why, and how you can control them. It completes our %s.', 'consent-dodo' ), $pp ) );
	$c .= $h( esc_html__( 'What cookies are', 'consent-dodo' ) );
	$c .= $p( esc_html__( 'Cookies are small text files that a website stores in your browser. Similar technologies, such as pixels and local storage, work in the same way. We call them all “cookies” here.', 'consent-dodo' ) );
	$c .= $h( esc_html__( 'Your choice', 'consent-dodo' ) );
	$c .= $p( esc_html__( 'Strictly necessary cookies are always on, because the website cannot work or stay secure without them. Every other cookie is off until you agree to it. You can accept all, reject all or choose by category, and change or withdraw your choice at any time: withdrawing is as easy as agreeing.', 'consent-dodo' ) );
	$c .= $p( esc_html__( 'When you withdraw your consent, we delete the cookies of that category that our website can reach and stop using them from then on.', 'consent-dodo' ) );
	$c .= "<!-- wp:shortcode -->\n[consent_dodo_cookie_settings text=\"" . esc_attr__( 'Change my cookie settings', 'consent-dodo' ) . "\"]\n<!-- /wp:shortcode -->\n\n";
	$c .= $h( esc_html__( 'How long we keep your choice', 'consent-dodo' ) );
	/* translators: %d: number of days. */
	$keep = sprintf( esc_html__( 'We remember your choice for %d days, then ask you again. We may also ask you again earlier when we change the cookies we use.', 'consent-dodo' ), (int) consent_dodo_opt( 'expiry_days' ) );
	if ( consent_dodo_opt( 'log' ) ) {
		/* translators: %d: number of months. */
		$keep .= ' ' . sprintf( esc_html__( 'A record of your choice (a random ID, the date and time, what you chose, and a shortened IP address) is kept for %d months as proof of consent.', 'consent-dodo' ), (int) consent_dodo_opt( 'retention' ) );
	}
	$c .= $p( $keep );
	$c .= $h( esc_html__( 'Browser signals', 'consent-dodo' ) );
	$c .= $p( esc_html__( 'If your browser sends a Global Privacy Control signal, we treat it as a refusal of analytics and marketing cookies.', 'consent-dodo' ) );
	$c .= $h( esc_html__( 'The cookies we use', 'consent-dodo' ) );
	$c .= "<!-- wp:shortcode -->\n[consent_dodo_cookie_list]\n<!-- /wp:shortcode -->\n\n";
	$c .= $h( esc_html__( 'Controlling cookies in your browser', 'consent-dodo' ) );
	$c .= $p( esc_html__( 'You can also block or delete cookies in your browser settings. If you block strictly necessary cookies, parts of the website may not work.', 'consent-dodo' ) );
	$c .= $h( esc_html__( 'Contact', 'consent-dodo' ) );
	/* translators: %s: link to the Privacy Policy. */
	$c .= $p( sprintf( esc_html__( 'For any question about cookies or your personal information, please write to our Data Protection Officer, whose details are in our %s.', 'consent-dodo' ), $pp ) );
	return $c;
}
