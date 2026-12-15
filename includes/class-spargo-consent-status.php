<?php
/**
 * "Is this site key known to Spargo?" — asked to the CMP worker itself.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The worker never answers 404 for an unknown key: it serves a script that draws no
 * banner and blocks nothing, so that a wrong key never breaks the customer's site.
 * That script declares itself (`unknownSite:true`), and that is what we look for.
 *
 * The same happens when a FREE plan has used up its monthly visits: the worker serves
 * a script that draws no banner and blocks nothing, and that script declares itself
 * too (`suspended:true`, with how many visits were used and the day the banner starts
 * again). Until 1.2.0 this page did not look for it, and went on saying "Connected —
 * the banner is served on every public page" over a site that had no banner at all.
 *
 * The verdict is cached for an hour; "Check again" and saving the settings clear it.
 */
final class Spargo_Consent_Status {

	const TRANSIENT = 'spargo_consent_status';

	/** How the worker's script says "free plan used up: no banner, nothing blocked". */
	const SUSPENDED_MARK = 'suspended:true';

	/**
	 * The three values the suspended script carries: visits used, visits included,
	 * the day the banner starts again (`u = 3120, x = 3000, r = "2026-12-01"`).
	 * If the worker ever writes them differently the verdict stays "suspended" and
	 * only the figures are left out — never a wrong number.
	 */
	const SUSPENDED_FIGURES = '/,\s*u\s*=\s*(\d+)\s*,\s*x\s*=\s*(\d+)\s*,\s*r\s*=\s*"(\d{4}-\d{2}-\d{2})"/';

	/**
	 * Current verdict.
	 *
	 * @param bool $force Skip the cache.
	 * @return array{state: string, key: string, checked: int, message: string, used?: int, max?: int, resets?: string}
	 */
	public static function get( $force = false ) {
		$key = Spargo_Consent_Settings::site_key();
		if ( '' === $key ) {
			return array(
				'state'   => 'missing',
				'key'     => '',
				'checked' => 0,
				'message' => '',
			);
		}
		$cached = get_transient( self::TRANSIENT );
		if ( ! $force && is_array( $cached ) && isset( $cached['key'] ) && $cached['key'] === $key ) {
			return $cached;
		}

		$response = wp_remote_get(
			Spargo_Consent_Settings::script_url(),
			array(
				'timeout'    => 10,
				'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);

		if ( is_wp_error( $response ) ) {
			$state   = 'error';
			$message = $response->get_error_message();
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = (string) wp_remote_retrieve_body( $response );
			if ( 200 !== $code ) {
				$state = 'error';
				/* translators: %d: HTTP status code */
				$message = sprintf( __( 'The Spargo server answered HTTP %d.', 'spargo-cookie' ), $code );
			} elseif ( false !== strpos( $body, 'unknownSite:true' ) ) {
				$state   = 'unknown';
				$message = '';
			} elseif ( false !== strpos( $body, self::SUSPENDED_MARK ) ) {
				$state   = 'suspended';
				$message = '';
				$figures = self::suspended_figures( $body );
			} else {
				$state   = 'ok';
				$message = '';
			}
		}

		$out = array(
			'state'   => $state,
			'key'     => $key,
			'checked' => time(),
			'message' => $message,
		);
		if ( ! empty( $figures ) ) {
			$out = array_merge( $out, $figures );
		}
		// A suspended site comes back the minute its owner moves to a paid plan: that
		// verdict is kept for five minutes, not an hour.
		set_transient( self::TRANSIENT, $out, 'suspended' === $state ? 5 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Visits used, visits included and restart day, read from the suspended script.
	 *
	 * @param string $body The script served by the worker.
	 * @return array{used: int, max: int, resets: string}|array{}
	 */
	public static function suspended_figures( $body ) {
		if ( ! is_string( $body ) || 1 !== preg_match( self::SUSPENDED_FIGURES, $body, $m ) ) {
			return array();
		}
		return array(
			'used'   => (int) $m[1],
			'max'    => (int) $m[2],
			'resets' => $m[3],
		);
	}
}
