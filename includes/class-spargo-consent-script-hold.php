<?php
/**
 * Tracking scripts that leave the server already held (1.3.3).
 *
 * The banner holds a `<script src>` written into the page before it can run: it
 * turns it into `type="text/plain"` as soon as the browser adds it to the page.
 * But browsers read the page ahead with a "preload scanner" and request the files
 * of the scripts they find before any JavaScript runs. The script never runs, yet
 * its server receives the visitor's IP address anyway (seen on a customer's shop
 * with the Trustpilot widget, 26/11/2026). Only the site can avoid that: by
 * printing the tag already held.
 *
 * For every script WordPress enqueues (themes and plugins), this class asks the
 * same question as `decideUrl` in the banner, in the same order: the site's own
 * rules, the hosts that are never held, the site's signatures, the well-known
 * trackers in automatic mode. When the answer is a consent category, the tag is
 * printed as `type="text/plain" data-spargo-src="…" data-cookiecategory="…"`: the
 * hand-marking the banner has always understood. The banner loads it when the
 * visitor accepts that category, and at once for a returning visitor who already
 * has. Anything the answer leaves out (unknown third parties, this site, Spargo,
 * Google Fonts, payments) is printed as before and left to the banner.
 *
 * The data come from Spargo (`GET /consent/blocking/{site_key}`, the same that
 * every `cmp.js` carries) and are refreshed by WP-Cron, never while a page is
 * being built: a page never waits for Spargo. Until the first refresh nothing is
 * held here, exactly as before. On a site where WP-Cron never runs
 * (`DISABLE_WP_CRON` and no system cron) opening the settings page refreshes them
 * too, and the page says whether they arrived (1.3.4).
 *
 * A `<script>` written by hand into the theme does not go through WordPress's
 * script functions and is not changed here: the banner still holds it.
 *
 * When the banner is not running for the site (a key Spargo does not know, a free
 * plan that has used up its visits) nobody is asked anything: the held tags are
 * then loaded at once, by a few lines printed in the footer.
 *
 * On by default; it can be turned off on the settings page.
 *
 * @package Spargo_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds tracking scripts on the server.
 */
final class Spargo_Consent_Script_Hold {

	/** Cached blocking data of the site. */
	const TRANSIENT = 'spargo_consent_blocking';

	/** WP-Cron event that refreshes the data. */
	const CRON_HOOK = 'spargo_consent_refresh_blocking';

	/** After this the data are refreshed in the background (they are used meanwhile). */
	const FRESH_FOR = HOUR_IN_SECONDS;

	/** How long a failed refresh waits before the next attempt. */
	const RETRY_AFTER = 15 * MINUTE_IN_SECONDS;

	/** The categories a held tag can wait for: the banner loads only these. */
	const CATEGORIES = array( 'statistics', 'marketing', 'preferences' );

	/** Google Fonts hosts: the plugin serves those itself (Spargo_Consent_Google_Fonts). */
	const GOOGLE_FONTS_HOSTS = array( 'fonts.googleapis.com', 'fonts.gstatic.com' );

	/**
	 * Tags held during this request.
	 *
	 * @var int
	 */
	private static $held = 0;

	/**
	 * Hooks. The refresh runs from WP-Cron, so it is hooked everywhere.
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'refresh' ) );
		if ( is_admin() ) {
			return;
		}
		add_filter( 'wp_script_attributes', array( __CLASS__, 'attributes' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'print_release' ), 99 );
	}

	/**
	 * On when the site is connected and the option is not turned off.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return '' !== Spargo_Consent_Settings::site_key()
			&& '' !== Spargo_Consent_Settings::base_url()
			&& ! empty( Spargo_Consent_Settings::get()['hold_scripts'] );
	}

	/**
	 * The site's blocking data, or null when there are none yet. Never calls Spargo:
	 * a missing or old copy schedules a refresh and the page goes on.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function data() {
		$key    = Spargo_Consent_Settings::site_key();
		$cached = get_transient( self::TRANSIENT );
		$ours   = is_array( $cached ) && isset( $cached['key'] ) && $cached['key'] === $key;
		if ( ! $ours || ( isset( $cached['next'] ) && time() >= (int) $cached['next'] ) ) {
			self::schedule_refresh();
		}
		return $ours && isset( $cached['data'] ) && is_array( $cached['data'] ) ? $cached['data'] : null;
	}

	/**
	 * Asks WP-Cron for a refresh, once.
	 */
	private static function schedule_refresh() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time(), self::CRON_HOOK );
		}
	}

	/**
	 * WP-Cron: reads the data from Spargo and keeps them. A failure keeps the copy
	 * already there (the site does not change its signatures every hour) and tries
	 * again later.
	 */
	public static function refresh() {
		$key  = Spargo_Consent_Settings::site_key();
		$base = Spargo_Consent_Settings::base_url();
		if ( '' === $key || '' === $base ) {
			return;
		}
		$cached = get_transient( self::TRANSIENT );
		$old    = is_array( $cached ) && isset( $cached['key'] ) && $cached['key'] === $key && isset( $cached['data'] ) ? $cached['data'] : null;

		$response = wp_remote_get(
			$base . '/consent/blocking/' . rawurlencode( $key ),
			array(
				'timeout'    => 10,
				'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$data = $old;
		$at   = is_array( $cached ) && isset( $cached['at'] ) && null !== $old ? (int) $cached['at'] : 0;
		$next = time() + self::RETRY_AFTER;
		if ( 200 === $code ) {
			$parsed = self::parse( json_decode( (string) wp_remote_retrieve_body( $response ), true ) );
			if ( null !== $parsed ) {
				$data = $parsed;
				$at   = time();
				$next = time() + self::FRESH_FOR;
			}
		} elseif ( 404 === $code ) {
			// Spargo does not know this key (any more): nothing to hold.
			$data = null;
			$at   = 0;
			$next = time() + self::FRESH_FOR;
		}
		set_transient(
			self::TRANSIENT,
			array(
				'key'  => $key,
				'data' => $data,
				'at'   => $at,
				'next' => $next,
			),
			WEEK_IN_SECONDS
		);
	}

	/**
	 * Spargo Cookie page (`load-toplevel_page_…`): refreshes the data when they are missing
	 * or old. It is what keeps the hold working on a site where WP-Cron never runs.
	 */
	public static function refresh_if_stale() {
		if ( ! self::enabled() ) {
			return;
		}
		$cached = get_transient( self::TRANSIENT );
		$ours   = is_array( $cached ) && isset( $cached['key'] ) && $cached['key'] === Spargo_Consent_Settings::site_key();
		if ( ! $ours || ! isset( $cached['next'] ) || time() >= (int) $cached['next'] ) {
			self::refresh();
		}
	}

	/**
	 * What the settings page says: how many signatures arrived, and when.
	 *
	 * @return array{loaded: bool, patterns: int, at: int}
	 */
	public static function status() {
		$cached = get_transient( self::TRANSIENT );
		$ours   = is_array( $cached ) && isset( $cached['key'] ) && $cached['key'] === Spargo_Consent_Settings::site_key();
		$data   = $ours && isset( $cached['data'] ) && is_array( $cached['data'] ) ? $cached['data'] : null;
		return array(
			'loaded'   => null !== $data,
			'patterns' => null !== $data && isset( $data['patterns'] ) ? count( $data['patterns'] ) : 0,
			'at'       => null !== $data && isset( $cached['at'] ) ? (int) $cached['at'] : 0,
		);
	}

	/**
	 * Keeps only what the decision needs, in a known shape. Signatures that are not
	 * valid PCRE are dropped here, once, instead of failing on every script.
	 *
	 * @param mixed $json Decoded answer of `/consent/blocking`.
	 * @return array<string, mixed>|null
	 */
	public static function parse( $json ) {
		if ( ! is_array( $json ) || ! isset( $json['v'], $json['mode'] ) || 1 !== (int) $json['v'] ) {
			return null;
		}
		$out = array(
			'mode'     => in_array( $json['mode'], array( 'auto', 'known', 'off' ), true ) ? $json['mode'] : 'auto',
			'gf'       => ! empty( $json['gfNecessary'] ),
			'patterns' => array(),
			'rules'    => array(),
			'safe'     => array(),
			'known'    => array(),
		);
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- a bad signature must not print a warning; it is dropped.
		set_error_handler( '__return_true' );
		foreach ( isset( $json['patterns'] ) && is_array( $json['patterns'] ) ? $json['patterns'] : array() as $p ) {
			if ( ! is_array( $p ) || ! isset( $p['p'], $p['c'] ) || ! is_string( $p['p'] ) || '' === $p['p'] ) {
				continue;
			}
			$re = self::regex( $p['p'] );
			if ( false === preg_match( $re, '' ) ) {
				continue;
			}
			$out['patterns'][] = array(
				're' => $re,
				'c'  => (string) $p['c'],
				'h'  => ! empty( $p['h'] ),
			);
		}
		restore_error_handler();
		foreach ( isset( $json['rules'] ) && is_array( $json['rules'] ) ? $json['rules'] : array() as $r ) {
			if ( is_array( $r ) && isset( $r['m'], $r['a'] ) && is_string( $r['m'] ) && '' !== trim( $r['m'] ) ) {
				$out['rules'][] = array(
					'm' => trim( $r['m'] ),
					'a' => 'block' === $r['a'] ? 'block' : 'allow',
					'c' => isset( $r['c'] ) ? (string) $r['c'] : '',
				);
			}
		}
		foreach ( isset( $json['safe'] ) && is_array( $json['safe'] ) ? $json['safe'] : array() as $h ) {
			if ( is_string( $h ) && '' !== $h ) {
				$out['safe'][] = strtolower( $h );
			}
		}
		foreach ( isset( $json['known'] ) && is_array( $json['known'] ) ? $json['known'] : array() as $k ) {
			if ( is_array( $k ) && isset( $k[0], $k[1] ) && is_string( $k[0] ) ) {
				$out['known'][] = array( strtolower( $k[0] ), (string) $k[1] );
			}
		}
		return $out;
	}

	/**
	 * A banner signature (a JavaScript regular expression, case-insensitive) as PCRE.
	 *
	 * @param string $source Signature.
	 * @return string
	 */
	private static function regex( $source ) {
		return '~' . str_replace( '~', '\~', $source ) . '~i';
	}

	/**
	 * The consent category a script waits for, or null when it is not held here.
	 * The same order as `decideUrl` in cmp.js.
	 *
	 * @param string                    $src  Address of the script, as WordPress prints it.
	 * @param array<string, mixed>|null $data Blocking data (`parse()`).
	 * @return string|null
	 */
	public static function category_for( $src, $data ) {
		$url = trim( (string) $src );
		if ( '' === $url || ! is_array( $data ) || 'off' === $data['mode'] ) {
			return null;
		}
		$host = strtolower( (string) wp_parse_url( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return null; // A relative address: this site.
		}
		// 1. The site's own rules: an "allow" always wins, a "block" says the category.
		foreach ( $data['rules'] as $rule ) {
			if ( false !== stripos( $url, $rule['m'] ) ) {
				return 'block' === $rule['a'] ? self::category( $rule['c'] ) : null;
			}
		}
		// 2. This site, and Spargo itself.
		$site = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$cmp  = strtolower( (string) wp_parse_url( Spargo_Consent_Settings::base_url(), PHP_URL_HOST ) );
		if ( self::registered_domain( $host ) === self::registered_domain( $site ) || ( '' !== $cmp && self::registered_domain( $host ) === self::registered_domain( $cmp ) ) ) {
			return null;
		}
		// 3. Google Fonts (served from Spargo by this plugin), payments, captchas, CDNs.
		foreach ( array_merge( self::GOOGLE_FONTS_HOSTS, $data['safe'] ) as $safe ) {
			if ( self::ends_with_host( $host, $safe ) ) {
				return null;
			}
		}
		if ( false !== stripos( $url, '/recaptcha/' ) || false !== stripos( $url, '/turnstile/' ) ) {
			return null;
		}
		// 4. The site's signatures, in order: the first that matches decides.
		foreach ( $data['patterns'] as $p ) {
			if ( 1 === preg_match( $p['re'], $p['h'] ? $host : $url ) ) {
				return self::category( $p['c'] );
			}
		}
		// 5. The well-known trackers, in automatic mode.
		if ( 'auto' === $data['mode'] ) {
			foreach ( $data['known'] as $known ) {
				if ( self::ends_with_host( $host, $known[0] ) ) {
					return self::category( $known[1] );
				}
			}
		}
		return null;
	}

	/**
	 * A category the banner can load a held tag for, or null ("unclassified" and the
	 * rest stay with the banner, which releases them with "Accept all").
	 *
	 * @param string $category Category.
	 * @return string|null
	 */
	private static function category( $category ) {
		return in_array( $category, self::CATEGORIES, true ) ? $category : null;
	}

	/**
	 * `www.example.co.uk` → `co.uk` is wrong in general, but it is exactly what the
	 * banner's `regDom()` does, and the two must agree.
	 *
	 * @param string $host Host.
	 * @return string
	 */
	private static function registered_domain( $host ) {
		$host = strtolower( (string) $host );
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		$parts = explode( '.', $host );
		return count( $parts ) <= 2 ? $host : implode( '.', array_slice( $parts, -2 ) );
	}

	/**
	 * `$host` is `$domain` or one of its subdomains.
	 *
	 * @param string $host   Host.
	 * @param string $domain Domain.
	 * @return bool
	 */
	private static function ends_with_host( $host, $domain ) {
		$domain = strtolower( (string) $domain );
		if ( '' === $domain ) {
			return false;
		}
		return $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain;
	}

	/**
	 * `wp_script_attributes`: an enqueued tracking script leaves the server held.
	 *
	 * @param array<string, string|bool> $attributes Attributes of the script tag.
	 * @return array<string, string|bool>
	 */
	public static function attributes( $attributes ) {
		if ( ! is_array( $attributes ) || empty( $attributes['src'] ) || isset( $attributes['data-spargo-src'] ) ) {
			return $attributes;
		}
		if ( ! self::enabled() || ! Spargo_Consent_Frontend::should_render() ) {
			return $attributes;
		}
		$type = isset( $attributes['type'] ) ? strtolower( trim( (string) $attributes['type'] ) ) : '';
		if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
			return $attributes; // Not JavaScript (a template, JSON): not ours to hold.
		}
		$category = self::category_for( (string) $attributes['src'], self::data() );
		if ( null === $category ) {
			return $attributes;
		}
		$attributes['data-spargo-src'] = $attributes['src'];
		unset( $attributes['src'] );
		if ( 'module' === $type ) {
			$attributes['data-spargo-type'] = 'module';
		}
		$attributes['type']                = 'text/plain';
		$attributes['data-cookiecategory'] = $category;
		$attributes['data-spargo-held']    = '1';
		++self::$held;
		return $attributes;
	}

	/**
	 * The lines that load the held tags when the banner is not running for the site.
	 *
	 * @return string
	 */
	public static function release_js() {
		return '(function(){function go(){var p=window.spargoCmp;'
			// The banner is running: it decides, and loads what the visitor accepts.
			. 'if(!p||!(p.unknownSite||p.suspended)){return;}'
			. 'var l=document.querySelectorAll("script[data-spargo-held]");'
			. 'for(var i=0;i<l.length;i++){var o=l[i];if(o.getAttribute("data-spargo-activated")){continue;}'
			. 'var s=document.createElement("script");var t=o.getAttribute("data-spargo-type");if(t){s.type=t;}'
			. 's.src=o.getAttribute("data-spargo-src");o.setAttribute("data-spargo-activated","1");'
			. 'o.parentNode.insertBefore(s,o.nextSibling);}}'
			. 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",go);}else{go();}'
			. '})();';
	}

	/**
	 * Prints the release lines, only on pages where something was held.
	 */
	public static function print_release() {
		if ( 0 === self::$held ) {
			return;
		}
		$attributes = Spargo_Consent_Frontend::script_attributes();
		unset( $attributes['src'] );
		$attributes['id'] = 'spargo-consent-release';
		wp_print_inline_script_tag( self::release_js(), $attributes );
	}
}
