<?php
/**
 * WooCommerce — the order-attribution cookies wait for marketing consent.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce (8.5 and later) records where each order came from with Sourcebuster:
 * seven first-party cookies (`sbjs_*`) written at the first page view. They are
 * attribution, so they need marketing consent — and the banner cannot hold them by
 * itself, because the script that writes them belongs to the shop, not to a third party.
 *
 * WooCommerce follows a consent signal only when the WP Consent API plugin is
 * installed. Without it the cookies were written before any choice and stayed there
 * after a refusal (measured on WooCommerce 9.5.1, 16/11/2026). This class closes the
 * gap with WooCommerce's own two switches, so nothing of WooCommerce is rewritten:
 *
 * 1. `wc_order_attribution_allow_tracking` (PHP): false until the visitor has
 *    consented to marketing. WooCommerce then writes nothing and removes what it finds.
 * 2. A few lines printed right BEFORE WooCommerce's script. They set the same flag
 *    from the banner's live state, so a page served from a cache — where the PHP
 *    filter ran for somebody else — behaves the same; and they follow every later
 *    change of the choice (`spargo:consent`) through `setOrderTracking()`.
 *
 * When the banner is not running for this site (a key Spargo does not know, or a free
 * plan that has used up its visits) nobody is being asked anything: holding the
 * cookies then would switch attribution off for good. The flag goes back to on — the
 * same rule the banner follows for everything else it would otherwise block.
 */
final class Spargo_Consent_WooCommerce {

	/** The handle WooCommerce gives to its order-attribution script. */
	const HANDLE = 'wc-order-attribution';

	/**
	 * Hooks. The filter must exist before WooCommerce evaluates it (`wp_enqueue_scripts`,
	 * priority 10); ours runs later on the same hook, when the handle is there.
	 */
	public static function init() {
		add_filter( 'wc_order_attribution_allow_tracking', array( __CLASS__, 'allow_tracking' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'print_live_switch' ), 100 );
	}

	/**
	 * Whether the integration is on: a site key, and nobody turned it off.
	 *
	 * @return bool
	 */
	private static function enabled() {
		if ( '' === Spargo_Consent_Settings::site_key() ) {
			return false;
		}
		/**
		 * Filters whether WooCommerce's order-attribution cookies wait for the choice
		 * made in the Spargo banner.
		 *
		 * @param bool $enabled Default true.
		 */
		return (bool) apply_filters( 'spargo_consent_woocommerce_attribution', true );
	}

	/**
	 * `wc_order_attribution_allow_tracking`: off until marketing has been consented.
	 * A "no" from somebody else (WooCommerce's own WP Consent API bridge, the shop
	 * owner) is never turned into a "yes".
	 *
	 * @param mixed $allow Value from other filters.
	 * @return mixed
	 */
	public static function allow_tracking( $allow ) {
		if ( ! self::enabled() ) {
			return $allow;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		return ( null !== $choice && $choice['marketing'] ) ? $allow : false;
	}

	/**
	 * The lines that run just before WooCommerce's script.
	 *
	 * @return string
	 */
	public static function live_switch_js() {
		return '(function(){'
			. 'var w=window.wc_order_attribution;if(!w||!w.params){return;}'
			// The banner is not running for this site: nobody is asked, nothing is held.
			. 'function ok(c){var p=window.spargoCmp;'
			. 'if(p&&(p.unknownSite||p.suspended)){return true;}'
			. 'return !!(c&&c.marketing);}'
			// The banner script did not load at all: keep what the server said.
			. 'var a=window.spargoConsent;'
			. 'if(a||window.spargoCmp){w.params.allowTracking=ok(a&&a.categories);}'
			. 'window.addEventListener("spargo:consent",function(ev){var v=ok(ev.detail);'
			. 'if(typeof w.setOrderTracking==="function"){w.setOrderTracking(v);}else{w.params.allowTracking=v;}'
			. '});'
			. '})();';
	}

	/**
	 * Attaches the lines to WooCommerce's script, on the pages that carry the banner.
	 */
	public static function print_live_switch() {
		if ( ! self::enabled() || ! Spargo_Consent_Frontend::should_render() ) {
			return;
		}
		if ( ! wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_add_inline_script( self::HANDLE, self::live_switch_js(), 'before' );
	}
}
