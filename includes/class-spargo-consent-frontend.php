<?php
/**
 * What the visitor gets: the banner script as the very first tag of <head>, and a
 * way to reopen the preferences from a link or a button.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end output.
 */
final class Spargo_Consent_Frontend {

	/**
	 * Before everything else in wp_head: preventive blocking only works for what has
	 * not run yet. Analytics plugins print their tags at priority 1–10; the title tag
	 * itself is at 1. Nothing sane hooks lower than this. (What a theme prints ABOVE
	 * wp_head() is handled by Spargo_Consent_Head_First.)
	 */
	const HEAD_PRIORITY = -100000;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_cmp_tag' ), self::HEAD_PRIORITY );
		add_action( 'wp_footer', array( __CLASS__, 'print_footer_bridge' ), 20 );
		add_shortcode( 'spargo_consent_preferences', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Whether the banner belongs on the current response.
	 *
	 * @return bool
	 */
	public static function should_render() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() ) {
			return false;
		}
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		if ( is_customize_preview() ) {
			return false;
		}
		if ( '' === Spargo_Consent_Settings::script_url() ) {
			return false;
		}
		/**
		 * Filters whether the banner script is printed on this request.
		 *
		 * @param bool $render Default true.
		 */
		return (bool) apply_filters( 'spargo_consent_should_render', true );
	}

	/**
	 * Attributes of the script tag.
	 *
	 * No async/defer: the script must run before the parser meets the first tracker.
	 * The data-* attributes keep optimisation layers from deferring, delaying or
	 * combining it (Cloudflare Rocket Loader, WP Rocket, LiteSpeed Cache, Autoptimize,
	 * WP Fastest Cache, PageSpeed module; since 1.6.4 NitroPack, WP-Optimize and Jetpack
	 * Boost). The ones that only have a filter are in Spargo_Consent_Optimizers.
	 *
	 * @return array<string, string|bool>
	 */
	public static function script_attributes() {
		$attributes = array(
			'id'                      => 'spargo-consent-cmp',
			'src'                     => Spargo_Consent_Settings::script_url(),
			'data-cfasync'            => 'false',
			'nowprocket'              => true,
			'data-no-defer'           => '1',
			'data-no-optimize'        => '1',
			'data-noptimize'          => '1',
			'data-wpfc-render'        => 'false',
			'data-pagespeed-no-defer' => true,
			'nitro-exclude'           => true,
			'data-no-delay-js'        => '1',
			'data-jetpack-boost'      => 'ignore',
		);
		/**
		 * Filters the attributes of the banner script tag.
		 *
		 * @param array<string, string|bool> $attributes Attributes (true = boolean attribute).
		 */
		return (array) apply_filters( 'spargo_consent_script_attributes', $attributes );
	}

	/**
	 * The block printed in <head>: markers + script tag. The markers are what
	 * Spargo_Consent_Head_First looks for, so they are part of the contract.
	 *
	 * @return string
	 */
	public static function cmp_block() {
		if ( '' === Spargo_Consent_Settings::script_url() ) {
			return '';
		}
		return Spargo_Consent_Head_First::MARK_OPEN . "\n"
			. Spargo_Consent_Optimizers::protect( wp_get_script_tag( self::script_attributes() ) )
			. Spargo_Consent_Head_First::MARK_CLOSE . "\n";
	}

	/**
	 * The banner script.
	 */
	public static function print_cmp_tag() {
		if ( ! self::should_render() ) {
			return;
		}
		echo "\n" . self::cmp_block(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by wp_get_script_tag().
	}

	/**
	 * Two small things at the end of the page:
	 *
	 * 1. Any link to `#spargo-consent` (a menu item, the privacy policy) or any element
	 *    with the class `spargo-consent-open` reopens the preferences panel. Art. 7(3)
	 *    GDPR: withdrawing must be as easy as consenting — the CMP already shows its own
	 *    🍪 tab; this is for sites that want the link in their own menu.
	 * 2. When the WP Consent API plugin is installed, every choice is mirrored into it
	 *    (`wp_set_consent`), at load and at every change (`spargo:consent` event).
	 */
	public static function print_footer_bridge() {
		if ( ! self::should_render() ) {
			return;
		}
		$js = '(function(){'
			. 'document.addEventListener("click",function(ev){'
			. 'var t=ev.target;if(!t||!t.closest){return;}'
			. 'var a=t.closest(\'a[href$="#spargo-consent"],.spargo-consent-open\');'
			. 'if(!a){return;}'
			. 'ev.preventDefault();'
			. 'var api=window.spargoConsent;if(api&&api.open){api.open();}'
			. '},true);';

		if ( Spargo_Consent_WP_Consent_API::is_available() ) {
			$js .= 'var map=' . wp_json_encode( Spargo_Consent_WP_Consent_API::category_map() ) . ';'
				. 'function push(c){'
				. 'if(typeof window.wp_set_consent!=="function"||!c){return;}'
				. 'window.wp_consent_type="optin";'
				. 'for(var k in map){if(!map.hasOwnProperty(k)){continue;}'
				. 'var s=map[k];var ok=(s==="necessary")||!!c[s];'
				. 'try{window.wp_set_consent(k,ok?"allow":"deny");}catch(e){}}'
				. '}'
				. 'window.addEventListener("spargo:consent",function(ev){push(ev.detail);});'
				. 'var api=window.spargoConsent;if(api&&api.categories){push(api.categories);}';
		}

		$js .= '})();';
		wp_print_inline_script_tag( $js, array( 'id' => 'spargo-consent-bridge' ) );
	}

	/**
	 * [spargo_consent_preferences text="Cookie preferences" class=""]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'text'  => __( 'Cookie preferences', 'spargo-cookie' ),
				'class' => '',
			),
			$atts,
			'spargo_consent_preferences'
		);
		$classes = array( 'spargo-consent-open' );
		foreach ( preg_split( '/\s+/', (string) $atts['class'] ) as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$classes[] = $class;
			}
		}
		return sprintf(
			'<a href="#spargo-consent" class="%s">%s</a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_html( $atts['text'] )
		);
	}
}
