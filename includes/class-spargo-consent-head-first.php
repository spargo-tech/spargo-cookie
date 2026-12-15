<?php
/**
 * Guarantees that the banner script is the very first tag inside <head>.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp_head` is not the top of <head>: a theme prints its own <meta> and, too often,
 * a tag manager pasted by hand into header.php ABOVE wp_head(). Preventive blocking
 * can only stop what has not run yet, so that tag would escape.
 *
 * Since 1.6.2 the plugin opens no output buffer of its own: it uses the template
 * output buffer of WordPress 6.9 and later, through the `wp_template_enhancement_output_buffer`
 * filter. WordPress opens that buffer right before the template is included and closes
 * it itself. The filter does the least possible: it never rewrites anyone else's tag. It
 * only takes the block this plugin printed in wp_head and moves it right after the
 * opening <head …> — or inserts it there when a theme never called wp_head() at all.
 * Anything that is not an HTML document with a <head> is returned untouched, byte for
 * byte. On WordPress before 6.9 nothing is moved: the block stays where wp_head() prints it.
 *
 * Buffers nest last-in-first-out: the WordPress buffer opens just before the template,
 * so it is filled with the raw page and runs before a page-cache plugin stores its copy —
 * cached pages carry the line in the right place too.
 */
final class Spargo_Consent_Head_First {

	const MARK_OPEN  = '<!-- Spargo Consent -->';
	const MARK_CLOSE = '<!-- /Spargo Consent -->';

	/**
	 * Whether this WordPress has the template output buffer (6.9 and later).
	 *
	 * @return bool
	 */
	public static function available() {
		return function_exists( 'wp_start_template_enhancement_output_buffer' );
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! self::available() ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 9999 );
	}

	/**
	 * On the pages that get the banner, asks WordPress to pass the page through
	 * `rewrite()`. Added before `wp_before_include_template`, so WordPress opens its
	 * buffer for this request.
	 */
	public static function start() {
		if ( empty( Spargo_Consent_Settings::get()['head_first'] ) ) {
			return;
		}
		if ( ! Spargo_Consent_Frontend::should_render() ) {
			return;
		}
		add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'rewrite' ) );
	}

	/**
	 * Callback of `wp_template_enhancement_output_buffer`. Pure: no side effects, no
	 * output, no buffer of its own, and on any doubt the page comes back unchanged.
	 *
	 * @param string $buffer The whole response.
	 * @return string
	 */
	public static function rewrite( $buffer ) {
		if ( ! is_string( $buffer ) || '' === $buffer ) {
			return $buffer;
		}
		try {
			return self::relocate( $buffer, Spargo_Consent_Frontend::cmp_block() );
		} catch ( \Throwable $e ) {
			return $buffer;
		}
	}

	/**
	 * The actual move. Separated from the buffer so it can be reasoned about (and tested)
	 * on plain strings.
	 *
	 * @param string $html  The document.
	 * @param string $block The `<!-- Spargo Consent -->…<!-- /Spargo Consent -->` block to place.
	 * @return string
	 */
	public static function relocate( $html, $block ) {
		if ( '' === $block || ! preg_match( '/<head\b[^>]*>/i', $html, $head, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$after_head = $head[0][1] + strlen( $head[0][0] );

		$open  = strpos( $html, self::MARK_OPEN );
		$close = false !== $open ? strpos( $html, self::MARK_CLOSE, $open ) : false;

		if ( false !== $open && false !== $close ) {
			$close += strlen( self::MARK_CLOSE );
			// Already the first <script> of the document? Then there is nothing to do.
			$first_script = stripos( $html, '<script', $after_head );
			if ( false !== $first_script && $first_script > $open ) {
				return $html;
			}
			$existing = substr( $html, $open, $close - $open );
			$html     = substr( $html, 0, $open ) . ltrim( substr( $html, $close ), "\n" );
			$block    = $existing;
		}

		return substr( $html, 0, $after_head ) . "\n" . $block . substr( $html, $after_head );
	}
}
