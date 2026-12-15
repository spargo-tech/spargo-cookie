<?php
/**
 * PixelYourSite (free and Pro) — consent taken from the Spargo banner.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How the two fit together (verified on PixelYourSite Pro 11.2.1.1, `includes/class-consent.php`,
 * `includes/class-events-manager.php`, `dist/scripts/public.js`; the filter names are the
 * public ones from pixelyoursite.com/docs/consent-filters-hooks):
 *
 * 1. THE PIXELS. PixelYourSite inserts every loader (fbevents.js, gtag/js, TikTok, Bing,
 *    Pinterest) from JavaScript, so the Spargo banner already holds them until the visitor
 *    chooses and releases them on the same page — no reload. We therefore do NOT disable a
 *    pixel while the visitor has not chosen yet: doing so would remove PixelYourSite's code
 *    from the page and the pixel would fire only from the next page view.
 *    We disable a pixel — through PixelYourSite's own `pys_disable_<pixel>_by_gdpr` filters —
 *    only when the visitor has REFUSED its category: then nothing of it reaches the page,
 *    including the server-side (CAPI) events.
 *
 * 2. THE COOKIES. PixelYourSite's own first-party cookies (landing page, traffic source, UTM,
 *    external id "pbid") are attribution: they need marketing consent. Here the rule is the
 *    strict one — no cookie until the visitor has consented — because a cookie written before
 *    the choice cannot be taken back.
 *
 * 3. PAGE CACHES. With a full-page cache the PHP filters never run for a cached page; that is
 *    what PixelYourSite's "Enable AJAX filter values update" option is for (it asks the server
 *    for the filter values at every page view). The settings page says so when it is off.
 *    The banner's own blocking stays underneath as the safety net in every case.
 *
 * 4. GOOGLE CONSENT MODE (1.3.2). The banner sends Consent Mode v2 to `window.dataLayer`:
 *    "denied" first, then an update at every choice. PixelYourSite loads Google Analytics on
 *    a data layer of its own (`dataLayerPYS` by default) and pushes there its own
 *    `consent default`, from its settings or from the filters `pys_analytics_storage_mode`,
 *    `pys_ad_storage_mode`, `pys_ad_user_data_mode`, `pys_ad_personalization_mode` (true =
 *    granted). Nothing of the banner reached that data layer: with "statistics yes, marketing
 *    no" Google Analytics loaded with the three ad signals granted (seen on a customer's shop,
 *    25/11/2026). Now the four filters follow the stored choice, and a few lines printed just
 *    before PixelYourSite's script set the same values from the banner's live state — the
 *    AJAX refresh above does not carry them, so a cached page would keep somebody else's —
 *    and push a `consent update` to PixelYourSite's data layer at every change of choice.
 */
final class Spargo_Consent_PYS {

	/** Pixels that need the marketing category. `analytics` (GA4/GTM) needs statistics. */
	const MARKETING_PIXELS = array( 'facebook', 'google_ads', 'tiktok', 'pinterest', 'bing', 'reddit', 'openai' );

	/** PixelYourSite cookie filters: return true = do not write the cookie. */
	const COOKIE_FILTERS = array(
		'pys_disable_all_cookie',
		'pys_disable_externalID_by_gdpr',
		'pys_disable_first_visit_cookie',
		'pys_disable_landing_page_cookie',
		'pys_disable_trafficsource_cookie',
		'pys_disable_utmTerms_cookie',
		'pys_disable_utmId_cookie',
		'pys_disable_advance_data_cookie',
		'pys_disable_advanced_form_data_cookie',
		'pys_disable_google_alternative_id',
	);

	/**
	 * Hooks. Cheap, and they must exist before PixelYourSite evaluates them.
	 */
	public static function init() {
		add_filter( 'pys_disable_by_gdpr', array( __CLASS__, 'disable_all' ) );
		add_filter( 'pys_disable_analytics_by_gdpr', array( __CLASS__, 'disable_statistics' ) );
		foreach ( self::MARKETING_PIXELS as $pixel ) {
			add_filter( 'pys_disable_' . $pixel . '_by_gdpr', array( __CLASS__, 'disable_marketing' ) );
		}
		foreach ( self::COOKIE_FILTERS as $filter ) {
			add_filter( $filter, array( __CLASS__, 'disable_cookie' ) );
		}
		add_filter( 'pys_gdpr_ajax_enabled', array( __CLASS__, 'ajax_enabled' ) );
		add_filter( 'pys_skip_session', array( __CLASS__, 'skip_session' ) );
		add_filter( 'pys_disable_server_event_filter', array( __CLASS__, 'disable_server_events' ), 10, 3 );
		// The Consent Mode filters only when the integration is on: PixelYourSite turns its
		// Consent Mode on as soon as one of them exists (`has_filter`).
		add_action( 'init', array( __CLASS__, 'hook_consent_mode' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'print_consent_mode' ), 100 );
	}

	/** PixelYourSite's script handle (`class-events-manager.php`, `wp_enqueue_script( 'pys', … )`). */
	const HANDLE = 'pys';

	/**
	 * The four Consent Mode filters of PixelYourSite, hooked when the integration is on.
	 */
	public static function hook_consent_mode() {
		if ( ! self::enabled() ) {
			return;
		}
		add_filter( 'pys_analytics_storage_mode', array( __CLASS__, 'mode_statistics' ) );
		add_filter( 'pys_ad_storage_mode', array( __CLASS__, 'mode_marketing' ) );
		add_filter( 'pys_ad_user_data_mode', array( __CLASS__, 'mode_marketing' ) );
		add_filter( 'pys_ad_personalization_mode', array( __CLASS__, 'mode_marketing' ) );
	}

	/**
	 * `pys_analytics_storage_mode`: granted only with statistics consented.
	 *
	 * @param mixed $value Value from PixelYourSite (true) and other filters.
	 * @return bool
	 */
	public static function mode_statistics( $value ) {
		$choice = Spargo_Consent_Settings::stored_choice();
		return (bool) $value && null !== $choice && $choice['statistics'];
	}

	/**
	 * `pys_ad_storage_mode`, `pys_ad_user_data_mode`, `pys_ad_personalization_mode`:
	 * granted only with marketing consented.
	 *
	 * @param mixed $value Value from PixelYourSite (true) and other filters.
	 * @return bool
	 */
	public static function mode_marketing( $value ) {
		$choice = Spargo_Consent_Settings::stored_choice();
		return (bool) $value && null !== $choice && $choice['marketing'];
	}

	/**
	 * The lines that run just before PixelYourSite's script.
	 *
	 * They set the four signals in `pysOptions` from the banner's live state (PixelYourSite
	 * reads them when it loads Google Analytics), and at every change of choice they set
	 * them again and push a `consent update` to PixelYourSite's own data layer.
	 *
	 * @return string
	 */
	public static function consent_mode_js() {
		return '(function(){'
			. 'var o=window.pysOptions;if(!o){return;}'
			// The banner is not running for this site: nobody is asked, PixelYourSite keeps its settings.
			. 'var p=window.spargoCmp;if(p&&(p.unknownSite||p.suspended)){return;}'
			// The banner script did not load at all: keep what the server said.
			. 'var a=window.spargoConsent;if(!a&&!p){return;}'
			. 'function v(b){return b?"granted":"denied";}'
			. 'function sig(c){c=c||{};return{analytics_storage:v(c.statistics),ad_storage:v(c.marketing),ad_user_data:v(c.marketing),ad_personalization:v(c.marketing)};}'
			. 'function metti(s){o.google_consent_mode=true;o.gdpr=o.gdpr||{};for(var k in s){o.gdpr[k]={enabled:true,value:s[k],filter:true};}}'
			// PixelYourSite's data layer for Google Analytics: `dataLayerPYS` unless set otherwise (public.js, loadGoogleTag).
			. 'function strato(){var g=o.GATags;if(!g||g.ga_datalayer_type==="default"){return "dataLayerPYS";}if(g.ga_datalayer_type==="custom"&&g.ga_datalayer_name){return g.ga_datalayer_name;}return "dataLayer";}'
			. 'metti(sig(a&&a.categories));'
			. 'window.addEventListener("spargo:consent",function(ev){var s=sig(ev.detail);metti(s);'
			. 'var n=strato();var l=window[n]=window[n]||[];(function(){l.push(arguments);})("consent","update",s);'
			. '});'
			. '})();';
	}

	/**
	 * Attaches the lines to PixelYourSite's script, on the pages that carry the banner.
	 * WordPress prints them after `pysOptions` and before the script.
	 */
	public static function print_consent_mode() {
		if ( ! self::enabled() || ! Spargo_Consent_Frontend::should_render() ) {
			return;
		}
		if ( ! wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_add_inline_script( self::HANDLE, self::consent_mode_js(), 'before' );
	}

	/**
	 * Whether PixelYourSite (free or Pro) is loaded.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return function_exists( 'PixelYourSite\PYS' );
	}

	/**
	 * Whether PixelYourSite's "Enable AJAX filter values update" is on. null = unknown.
	 *
	 * @return bool|null
	 */
	public static function ajax_option_enabled() {
		if ( ! self::is_active() ) {
			return null;
		}
		try {
			$pys = \PixelYourSite\PYS();
			if ( is_object( $pys ) && method_exists( $pys, 'getOption' ) ) {
				return (bool) $pys->getOption( 'gdpr_ajax_enabled' );
			}
		} catch ( \Throwable $e ) {
			return null;
		}
		return null;
	}

	/**
	 * Whether the integration is on: PixelYourSite present, a site key, mode not "off".
	 *
	 * @return bool
	 */
	private static function enabled() {
		if ( ! self::is_active() || '' === Spargo_Consent_Settings::site_key() ) {
			return false;
		}
		return 'off' !== Spargo_Consent_Settings::get()['pys_mode'];
	}

	/**
	 * `pys_disable_by_gdpr`: everything off when the visitor refused both statistics and marketing.
	 *
	 * @param mixed $value Value from other filters.
	 * @return mixed
	 */
	public static function disable_all( $value ) {
		if ( ! self::enabled() ) {
			return $value;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		if ( null === $choice ) {
			return $value;
		}
		return ( ! $choice['statistics'] && ! $choice['marketing'] ) ? true : $value;
	}

	/**
	 * `pys_disable_analytics_by_gdpr`: GA4/GTM off when statistics were refused.
	 *
	 * @param mixed $value Value from other filters.
	 * @return mixed
	 */
	public static function disable_statistics( $value ) {
		if ( ! self::enabled() ) {
			return $value;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		return ( null !== $choice && ! $choice['statistics'] ) ? true : $value;
	}

	/**
	 * `pys_disable_<pixel>_by_gdpr`: the pixel off when marketing was refused.
	 *
	 * @param mixed $value Value from other filters.
	 * @return mixed
	 */
	public static function disable_marketing( $value ) {
		if ( ! self::enabled() ) {
			return $value;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		return ( null !== $choice && ! $choice['marketing'] ) ? true : $value;
	}

	/**
	 * Cookie filters: no PixelYourSite cookie until marketing has been consented.
	 *
	 * @param mixed $value Value from other filters.
	 * @return mixed
	 */
	public static function disable_cookie( $value ) {
		if ( ! self::enabled() ) {
			return $value;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		return ( null === $choice || ! $choice['marketing'] ) ? true : $value;
	}

	/**
	 * `pys_skip_session`: no PHP session until marketing has been consented.
	 *
	 * PixelYourSite opens a PHP session at the first page view (cookie `PHPSESSID`) and
	 * keeps the visitor's traffic source, landing page and UTM parameters in it, for its
	 * server-side events. That is attribution, the same data its own cookies carry, so
	 * the same rule applies: nothing before the choice. Measured on PixelYourSite 11.4.5
	 * (16/11/2026): the cookie was written before the banner was even answered. With the
	 * session skipped PixelYourSite falls back to its cookies, which wait as well, and it
	 * opens the session on the first page after the consent.
	 *
	 * The filter exists in PixelYourSite 11.4 and later; older versions only have their
	 * own "Disable session" setting.
	 *
	 * @param mixed $skip Value from PixelYourSite (robots, feeds, sitemaps) and other filters.
	 * @return mixed
	 */
	public static function skip_session( $skip ) {
		if ( $skip || ! self::enabled() ) {
			return $skip;
		}
		$choice = Spargo_Consent_Settings::stored_choice();
		return ( null === $choice || ! $choice['marketing'] ) ? true : $skip;
	}

	/**
	 * `pys_disable_server_event_filter`: no server-side event before the visitor has
	 * consented to marketing (1.3.3).
	 *
	 * PixelYourSite also sends its events to Meta (Conversions API) and TikTok from the
	 * site's server. The browser asks the site for it (`pys_api_event`, or the REST route
	 * `pys-facebook/v1/event`), and the site sends them out in a second request to itself
	 * (`wp_async_pys_send_server_event`, which carries the visitor's cookies). The banner
	 * cannot hold any of that: it never leaves the site from the browser. Until 1.3.2
	 * PixelYourSite was switched off only after a refusal, so before any choice the call
	 * was answered (a PageView on a customer's shop, 26/11/2026). Now the server-side
	 * channel stays shut until marketing has been consented. The pixel in the browser is
	 * not touched: the banner holds it and releases it on the same page.
	 *
	 * Only in requests that come from the visitor: an event sent from wp-admin (an order
	 * completed by the shop manager) or WP-Cron has no visitor to ask, and stays
	 * PixelYourSite's decision.
	 *
	 * 1.3.4 — WHERE THE QUEUE IS FILLED. PixelYourSite 12 queues the events (table
	 * `…_pys_events_queue`) and sends them from WP-Cron, where nobody asks for consent.
	 * But this filter runs before the event enters the queue (`sendEventsToQueue()` →
	 * `isEventDisabledByFilter()`), inside the request where the visitor acts: adding to
	 * the cart fires `woocommerce_add_to_cart`, usually from WooCommerce's own AJAX
	 * (`?wc-ajax=add_to_cart`) or from the Store API of the block cart. Those are
	 * visitor requests too (in 1.3.3 they were not counted, and AddToCart went through).
	 * And the platform decides the category: GA4 (Measurement Protocol) is statistics,
	 * Meta, TikTok and the others are marketing.
	 *
	 * @param mixed  $disable  Value from PixelYourSite (false) and other filters.
	 * @param string $event    Event name (PixelYourSite 12; empty before).
	 * @param string $platform `facebook`, `tiktok`, `ga4`, … (PixelYourSite 12; empty before).
	 * @return mixed
	 */
	public static function disable_server_events( $disable, $event = '', $platform = '' ) {
		if ( $disable || ! self::enabled() || ! self::visitor_request() ) {
			return $disable;
		}
		$choice   = Spargo_Consent_Settings::stored_choice();
		$category = self::server_category( $platform );
		return ( null === $choice || empty( $choice[ $category ] ) ) ? true : $disable;
	}

	/**
	 * The consent a server-side channel needs: statistics for GA4, marketing for the rest.
	 *
	 * @param mixed $platform Platform name passed by PixelYourSite.
	 * @return string
	 */
	public static function server_category( $platform ) {
		return in_array( strtolower( (string) $platform ), array( 'ga4', 'ga', 'google_analytics', 'analytics' ), true ) ? 'statistics' : 'marketing';
	}

	/**
	 * Whether this request comes from a visitor: a public page, PixelYourSite's own event
	 * call from the browser, or its second request that carries the visitor's cookies.
	 *
	 * @return bool
	 */
	private static function visitor_request() {
		if ( wp_doing_cron() ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only, nothing is saved.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( 0 === strpos( $action, 'wp_async_pys_' ) ) {
			return true;
		}
		if ( wp_doing_ajax() ) {
			// PixelYourSite's own call, or a public AJAX request: WooCommerce's
			// `?wc-ajax=…` (add to cart) runs on the public side, where is_admin() is false.
			return 0 === strpos( $action, 'pys_' ) || ! is_admin();
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$route = ltrim( isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '', '/' );
			// PixelYourSite's event route, and WooCommerce's Store API (the block cart).
			return 0 === strpos( $route, 'pys' ) || 0 === strpos( $route, 'wc/store' );
		}
		return ! is_admin();
	}

	/**
	 * `pys_gdpr_ajax_enabled`: PixelYourSite applies it when its settings are saved.
	 * With the integration on, the AJAX update is what makes the filters above hold
	 * behind a page cache, so we answer yes.
	 *
	 * @param mixed $value Current option value.
	 * @return mixed
	 */
	public static function ajax_enabled( $value ) {
		return self::enabled() ? true : $value;
	}
}
