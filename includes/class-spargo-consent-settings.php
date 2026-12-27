<?php
/**
 * Plugin settings and the visitor's stored choice.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One option (`spargo_consent_settings`, an array) and the helpers that read it.
 */
final class Spargo_Consent_Settings {

	/** Same rule as the Spargo API (`SITE_KEY_RE`): a key that fails it is never sent anywhere. */
	const SITE_KEY_PATTERN = '/^[a-z0-9-]{6,40}$/';

	/** The CMP keeps a choice for 12 months (`MAX_AGE` in cmp.js); older cookies are ignored here too. */
	const CHOICE_MAX_AGE = 31536000;

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'site_key'     => '',
			'manage_key'   => '',
			'head_first'   => 1,
			'google_fonts' => 1,
			'hold_scripts' => 1,
			'pys_mode'     => 'auto',
		);
	}

	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved = get_option( SPARGO_CONSENT_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Whether a string is a well-formed site key.
	 *
	 * @param mixed $key Candidate.
	 * @return bool
	 */
	public static function is_valid_site_key( $key ) {
		return is_string( $key ) && 1 === preg_match( self::SITE_KEY_PATTERN, $key );
	}

	/**
	 * The configured site key, or '' when missing/invalid.
	 *
	 * @return string
	 */
	public static function site_key() {
		$key = self::get()['site_key'];
		return self::is_valid_site_key( $key ) ? $key : '';
	}

	/**
	 * Saves a site key that came back from Spargo ("Create your free account").
	 *
	 * A management key belongs to ONE site: when the key changes it is dropped, or the
	 * appearance section would talk to Spargo about the old site with the new key.
	 *
	 * @param string $key A key already checked with is_valid_site_key().
	 */
	public static function save_site_key( $key ) {
		$settings = self::get();
		if ( $settings['site_key'] !== $key ) {
			$settings['manage_key'] = '';
		}
		$settings['site_key'] = $key;
		// Once the setting is registered, update_option() runs sanitize() on the whole
		// array, which keeps every value as it is.
		update_option( SPARGO_CONSENT_OPTION, $settings );
		// The cached verdict, theme and signatures are about the old key (sanitize() does the same).
		delete_transient( Spargo_Consent_Status::TRANSIENT );
		delete_transient( Spargo_Consent_Appearance::TRANSIENT );
		delete_transient( Spargo_Consent_Script_Hold::TRANSIENT );
	}

	/**
	 * Saves a management key that came back from Spargo with "Connect" (1.3.3),
	 * already checked with Spargo_Consent_Appearance::key_works().
	 *
	 * @param string $key Management key.
	 */
	public static function save_manage_key( $key ) {
		$settings               = self::get();
		$settings['manage_key'] = $key;
		update_option( SPARGO_CONSENT_OPTION, $settings );
		delete_transient( Spargo_Consent_Appearance::TRANSIENT );
	}

	/**
	 * Origin of the CMP worker, without trailing slash.
	 *
	 * @return string
	 */
	public static function base_url() {
		$base = defined( 'SPARGO_CONSENT_BASE_URL' ) ? SPARGO_CONSENT_BASE_URL : SPARGO_CONSENT_DEFAULT_BASE_URL;
		/**
		 * Filters the origin of the CMP worker (staging/dev).
		 *
		 * @param string $base Origin, e.g. https://consent.spargosuite.com
		 */
		$base = apply_filters( 'spargo_consent_base_url', $base );
		$base = esc_url_raw( (string) $base, array( 'https', 'http' ) );
		return untrailingslashit( $base );
	}

	/**
	 * URL of the banner script for this site, or '' when the site key is missing.
	 *
	 * `via=wp` and `v=<plugin version>` tell the CMP worker HOW this banner was
	 * installed: from this plugin, not from a line pasted by hand into the theme
	 * and not from a page Spargo hosts itself. The three used to arrive
	 * indistinguishable, so nobody could tell how many sites really run the CMP,
	 * nor by which route. The version is what says how far the upgrade has got:
	 * sites still on 1.1.0 send no marker at all and count as "not attributed" —
	 * an honest bucket, never an estimate.
	 *
	 * @return string
	 */
	public static function script_url() {
		$key = self::site_key();
		if ( '' === $key || '' === self::base_url() ) {
			return '';
		}
		return add_query_arg(
			array(
				'site' => $key,
				'via'  => 'wp',
				'v'    => SPARGO_CONSENT_VERSION,
			),
			self::base_url() . '/cmp.js'
		);
	}

	/**
	 * Name of the cookie the CMP writes on this site (`spargo_consent_<site key>`).
	 *
	 * @return string
	 */
	public static function cookie_name() {
		$key = self::site_key();
		return '' === $key ? '' : 'spargo_consent_' . $key;
	}

	/**
	 * The choice the visitor already made, read from the CMP's own cookie.
	 *
	 * The cookie is written by cmp.js as encodeURIComponent(JSON) — PHP has already
	 * URL-decoded it in $_COOKIE and WordPress has added slashes. Anything that does
	 * not parse, or is older than 12 months, counts as "no choice yet".
	 *
	 * @return array{statistics: bool, marketing: bool, preferences: bool, unclassified: bool, action: string, ts: int}|null
	 */
	public static function stored_choice() {
		$name = self::cookie_name();
		if ( '' === $name || empty( $_COOKIE[ $name ] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, parsed and validated below.
		$raw  = wp_unslash( $_COOKIE[ $name ] );
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			$data = json_decode( rawurldecode( $raw ), true );
		}
		if ( ! is_array( $data ) || empty( $data['ts'] ) ) {
			return null;
		}
		$ts = (int) $data['ts']; // milliseconds, as Date.now().
		if ( $ts <= 0 || ( time() * 1000 - $ts ) > self::CHOICE_MAX_AGE * 1000 ) {
			return null;
		}
		return array(
			'statistics'   => ! empty( $data['statistics'] ),
			'marketing'    => ! empty( $data['marketing'] ),
			'preferences'  => ! empty( $data['preferences'] ),
			'unclassified' => ! empty( $data['unclassified'] ),
			'action'       => isset( $data['action'] ) ? sanitize_key( (string) $data['action'] ) : '',
			'ts'           => $ts,
		);
	}

	/**
	 * Sanitize callback of the Settings API.
	 *
	 * @param mixed $input Raw form values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$out = self::get();
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$key = isset( $input['site_key'] ) ? strtolower( trim( sanitize_text_field( (string) $input['site_key'] ) ) ) : '';
		if ( '' === $key ) {
			$out['site_key'] = '';
		} elseif ( self::is_valid_site_key( $key ) ) {
			$out['site_key'] = $key;
		} elseif ( function_exists( 'add_settings_error' ) ) {
			// Defined only in wp-admin: the callback can also run from WP-CLI (`wp option update`).
			add_settings_error(
				'spargo_consent_settings',
				'site_key',
				__( 'The site key is not valid: it is 6 to 40 characters, lowercase letters, digits and dashes only. Copy it from Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Installation on the site»).', 'spargo-cookie' )
			);
		}

		// The management key opens the appearance section: kept only if well-formed
		// (`sck_` + token), so a pasted site key or a typo is never sent as a Bearer.
		$mk = isset( $input['manage_key'] ) ? trim( sanitize_text_field( (string) $input['manage_key'] ) ) : '';
		if ( '' === $mk ) {
			$out['manage_key'] = '';
		} elseif ( Spargo_Consent_Appearance::is_valid_manage_key( $mk ) ) {
			$out['manage_key'] = $mk;
		} elseif ( function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				'spargo_consent_settings',
				'manage_key',
				__( 'The management key is not valid: it starts with sck_ and is shown once, when you generate it in Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Settings» → «WordPress key»).', 'spargo-cookie' )
			);
		}

		$out['head_first']   = empty( $input['head_first'] ) ? 0 : 1;
		$out['google_fonts'] = empty( $input['google_fonts'] ) ? 0 : 1;
		$out['hold_scripts'] = empty( $input['hold_scripts'] ) ? 0 : 1;

		$mode            = isset( $input['pys_mode'] ) ? sanitize_key( (string) $input['pys_mode'] ) : 'auto';
		$out['pys_mode'] = in_array( $mode, array( 'auto', 'off' ), true ) ? $mode : 'auto';

		// The keys may have changed: the cached verdict, theme and signatures are about the old ones.
		delete_transient( Spargo_Consent_Status::TRANSIENT );
		delete_transient( Spargo_Consent_Appearance::TRANSIENT );
		delete_transient( Spargo_Consent_Script_Hold::TRANSIENT );

		return $out;
	}
}
