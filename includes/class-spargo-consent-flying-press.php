<?php
/**
 * FlyingPress — the banner script is never deferred, delayed or minified.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * FlyingPress ignores the opt-out attributes of the script tag: with "Delay JavaScript" it
 * turns `src` into `data-src` and loads the banner at the first interaction. The visitor sees
 * no banner until then, and a tag manager that is not delayed runs before it (seen on a
 * customer's shop, 24/12/2026).
 *
 * 1. FlyingPress 4 and minification: its exclusion filters.
 * 2. FlyingPress 5 has no filter for the delay: it reads the exclusions from its loaded
 *    configuration while it optimises the page. Our keyword is added there in memory, on
 *    front-end requests only, so it is never saved in the FlyingPress settings.
 * 3. Safety net: if our tag was delayed anyway, it is put back on the optimised page.
 *
 * Pages cached before this class existed still carry the delayed tag, so the FlyingPress
 * page cache is purged once for each plugin version.
 */
final class Spargo_Consent_Flying_Press {

	/** Found in the id of every script tag of this plugin. FlyingPress looks for it in the whole tag. */
	const KEYWORD = 'spargo-consent';

	/** FlyingPress 5 settings that list the scripts to leave alone. */
	const CONFIG_LISTS = array( 'js_delay_excludes', 'js_delay_third_party_excludes' );

	/** Plugin version the page cache was last purged for. */
	const PURGED_OPTION = 'spargo_consent_flying_press_purged';

	/**
	 * Hooks. Without FlyingPress none of them ever fires, or it returns at once.
	 */
	public static function init() {
		foreach ( array( 'delay', 'defer', 'minify' ) as $step ) {
			add_filter( 'flying_press_exclude_from_' . $step . ':js', array( __CLASS__, 'add_keyword' ) );
		}
		add_filter( 'flying_press_optimization:after', array( __CLASS__, 'restore' ), 100 );
		add_action( 'template_redirect', array( __CLASS__, 'exclude_in_config' ), 0 );
		add_action( 'init', array( __CLASS__, 'purge_once' ), 100 );
	}

	/**
	 * Adds our keyword to a list of exclusions.
	 *
	 * @param mixed $keywords Current list.
	 * @return array
	 */
	public static function add_keyword( $keywords ) {
		$keywords = is_array( $keywords ) ? $keywords : array_filter( array( $keywords ), 'is_string' );
		if ( ! in_array( self::KEYWORD, $keywords, true ) ) {
			$keywords[] = self::KEYWORD;
		}
		return $keywords;
	}

	/**
	 * FlyingPress 5: the same keyword in the configuration held in memory.
	 */
	public static function exclude_in_config() {
		if ( ! class_exists( '\FlyingPress\Config' ) || ! property_exists( '\FlyingPress\Config', 'config' ) ) {
			return;
		}
		try {
			$config = \FlyingPress\Config::$config;
			if ( ! is_array( $config ) ) {
				return;
			}
			foreach ( self::CONFIG_LISTS as $list ) {
				if ( array_key_exists( $list, $config ) ) {
					$config[ $list ] = self::add_keyword( $config[ $list ] );
				}
			}
			\FlyingPress\Config::$config = $config;
		} catch ( \Throwable $e ) {
			return; // A FlyingPress that changed shape: the safety net below still applies.
		}
	}

	/**
	 * Puts back the banner tag when it was delayed or deferred. No other tag is touched.
	 *
	 * @param mixed $html The optimised page.
	 * @return mixed
	 */
	public static function restore( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'spargo-consent-cmp' ) ) {
			return $html;
		}
		$out = preg_replace_callback(
			'/<script\b[^>]*\bid=(["\'])spargo-consent-cmp\1[^>]*>/i',
			static function ( $found ) {
				$tag = preg_replace( '/\sdata-loading-method=(["\']).*?\1/i', '', $found[0] );
				$tag = preg_replace( '/\s(?:defer|async)(?:=(["\']).*?\1)?(?=[\s>])/i', '', $tag );
				if ( ! preg_match( '/\ssrc=/i', $tag ) ) {
					$tag = preg_replace( '/\sdata-src=/i', ' src=', $tag, 1 );
				}
				return $tag;
			},
			$html
		);
		return is_string( $out ) ? $out : $html;
	}

	/**
	 * Purges the FlyingPress page cache once for each version of this plugin.
	 */
	public static function purge_once() {
		if ( ! is_callable( array( '\FlyingPress\Purge', 'purge_pages' ) ) ) {
			return;
		}
		if ( SPARGO_CONSENT_VERSION === get_option( self::PURGED_OPTION ) ) {
			return;
		}
		update_option( self::PURGED_OPTION, SPARGO_CONSENT_VERSION, true );
		try {
			\FlyingPress\Purge::purge_pages();
		} catch ( \Throwable $e ) {
			return;
		}
	}
}
