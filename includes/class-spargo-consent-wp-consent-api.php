<?php
/**
 * WP Consent API — the WordPress-wide consent signal other plugins listen to.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WP Consent API (wordpress.org/plugins/wp-consent-api) is the neutral channel
 * between a consent banner and the plugins that set cookies: WooCommerce's Google
 * Analytics, Site Kit, PixelYourSite, Burst… ask `wp_has_consent('marketing')` and
 * follow whatever the banner said. When it is installed, this plugin registers as
 * the banner and mirrors every choice into it — server side here, browser side in
 * the footer bridge (`wp_set_consent(category, 'allow'|'deny')`).
 */
final class Spargo_Consent_WP_Consent_API {

	/**
	 * Hooks. Priority 11: after the API plugin has declared its functions on `init`.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
	}

	/**
	 * Whether the WP Consent API plugin is active.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return function_exists( 'wp_has_consent' );
	}

	/**
	 * Declares this plugin as the consent management provider, opt-in model.
	 */
	public static function register() {
		if ( ! self::is_available() || '' === Spargo_Consent_Settings::site_key() ) {
			return;
		}
		add_filter( 'wp_consent_api_registered_' . plugin_basename( SPARGO_CONSENT_FILE ), '__return_true' );
		add_filter( 'wp_get_consent_type', array( __CLASS__, 'consent_type' ) );
	}

	/**
	 * GDPR/ePrivacy: nothing before the choice.
	 *
	 * @return string
	 */
	public static function consent_type() {
		return 'optin';
	}

	/**
	 * WP Consent API category → Spargo category. `necessary` is always allowed.
	 *
	 * @return array<string, string>
	 */
	public static function category_map() {
		$map = array(
			'functional'           => 'necessary',
			'preferences'          => 'preferences',
			'statistics'           => 'statistics',
			'statistics-anonymous' => 'statistics',
			'marketing'            => 'marketing',
		);
		/**
		 * Filters how Spargo categories feed the WP Consent API ones.
		 *
		 * @param array<string, string> $map WP Consent API category => Spargo category.
		 */
		return (array) apply_filters( 'spargo_consent_wp_consent_api_map', $map );
	}
}
