<?php
/**
 * AI wording review, on the Banner & look screen.
 *
 * Runs only in the administrator's own browser, with the AI model built into Google Chrome (Gemini Nano, through the
 * Prompt API). ConsentDodo sends nothing anywhere: the wording never leaves the computer, and nothing is saved until
 * the administrator presses "Save Changes". Where the browser can't run the model, the button explains why.
 *
 * @package ConsentDodo
 */

defined( 'ABSPATH' ) || exit;

/**
 * The wording fields the review reads, with their labels.
 *
 * @return string[] Setting key => label.
 */
function consent_dodo_ai_review_fields() {
	$out = array();
	foreach ( consent_dodo_fields( 'banner' ) as $fields ) {
		foreach ( $fields as $k => $f ) {
			if ( '_' !== substr( $k, 0, 1 ) && in_array( $f[1], array( 'text', 'textarea' ), true ) && isset( consent_dodo_default_texts()[ $k ] ) ) {
				$out[ $k ] = $f[0];
			}
		}
	}
	return $out;
}

add_action(
	'consent_dodo_admin_row',
	function ( $k ) {
		if ( '_ai_review' !== $k ) {
			return;
		}
		echo '<tr><td colspan="2" style="padding-left:0"><div class="cdodo-ai" id="cdodo-ai-review">';
		echo '<h3 class="cdodo-ai__title"><span class="cdodo-ai__badge">' . esc_html__( 'AI', 'consent-dodo' ) . '</span> ' . esc_html__( 'Review the wording with AI', 'consent-dodo' ) . '</h3>';
		echo '<p class="description">' . esc_html__( 'Checks the wording below for pressure, unclear purposes and anything that may mislead visitors, and suggests plainer text. It uses the AI built into Google Chrome on this computer: your text is not sent anywhere. Suggestions can be wrong, so read them; nothing changes until you save.', 'consent-dodo' ) . '</p>';
		echo '<p><button type="button" class="button" data-cdodo-ai-review>' . esc_html__( 'Review the wording', 'consent-dodo' ) . '</button> <span class="cdodo-ai__status" role="status" aria-live="polite"></span></p>';
		echo '<div class="cdodo-ai__results"></div></div></td></tr>';
	}
);

/**
 * The strings the AI scripts show. Shared with ConsentDodo Pro's cookie explainer.
 *
 * @return array
 */
function consent_dodo_ai_strings() {
	return array(
		'noApi'       => __( 'This needs Google Chrome 148 or later on a computer (Windows, macOS, Linux or a Chromebook Plus). It is not available on phones or in other browsers.', 'consent-dodo' ),
		'unavailable' => __( 'Chrome’s built-in AI can’t run on this computer. It needs more than 4 GB of graphics memory, or 16 GB of memory with 4 processor cores, and about 22 GB of free disk space.', 'consent-dodo' ),
		'download'    => __( 'Chrome is downloading its built-in AI model. This happens once and can take a few minutes.', 'consent-dodo' ),
		/* translators: %d: percentage downloaded. */
		'progress'    => __( 'Downloading Chrome’s AI model: %d percent', 'consent-dodo' ),
		'dlFailed'    => __( 'Chrome could not download its AI model. Check the internet connection and that about 22 GB of disk space is free, then try again.', 'consent-dodo' ),
		'tooLong'     => __( 'This text is too long for Chrome’s built-in AI to read in one go. Try a shorter text.', 'consent-dodo' ),
		/* translators: 1: part number, 2: number of parts. */
		'part'        => __( 'Reading part %1$d of %2$d… (on this computer)', 'consent-dodo' ),
		'working'     => __( 'Reading… (on this computer)', 'consent-dodo' ),
		'failed'      => __( 'The AI could not answer. Please try again.', 'consent-dodo' ),
		'none'        => __( 'No problems found. Read it once more yourself: AI can miss things.', 'consent-dodo' ),
		/* translators: %d: number of suggestions. */
		'found'       => __( '%d suggestions. Use the ones you agree with, then save.', 'consent-dodo' ),
		'use'         => __( 'Use this', 'consent-dodo' ),
		'used'        => __( 'Used: save to keep it', 'consent-dodo' ),
		'suggest'     => __( 'Suggestion:', 'consent-dodo' ),
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( false === strpos( (string) $hook, 'consent-dodo-banner' ) ) {
			return;
		}
		wp_enqueue_script( 'consent-dodo-ai', CONSENT_DODO_URL . 'assets/ai.js', array(), CONSENT_DODO_VERSION, true );
		$defaults = consent_dodo_default_texts();
		$fields   = array();
		foreach ( consent_dodo_ai_review_fields() as $k => $label ) {
			$fields[ $k ] = array(
				'label'   => $label,
				'default' => $defaults[ $k ],
			);
		}
		wp_localize_script(
			'consent-dodo-ai',
			'ConsentDodoAI',
			array(
				'fields' => $fields,
				'i18n'   => consent_dodo_ai_strings(),
			)
		);
		wp_add_inline_style( 'common', '.cdodo-ai{background:#fff;border:1px solid #dcdcde;border-left:4px solid #C70F8A;border-radius:8px;padding:12px 16px;max-width:820px}.cdodo-ai__title{margin:2px 0 6px;font-size:14px}.cdodo-ai__badge{display:inline-block;padding:1px 7px;border-radius:99px;background:linear-gradient(100deg,#C70F8A,#C84A12);color:#fff;font-size:11px;vertical-align:1px}.cdodo-ai__item{border-top:1px solid #f0f0f1;padding:10px 0}.cdodo-ai__item p{margin:3px 0}.cdodo-ai__field{font-weight:600}.cdodo-ai__sugg{background:#f6f7f7;border-radius:6px;padding:6px 9px}' );
	}
);
