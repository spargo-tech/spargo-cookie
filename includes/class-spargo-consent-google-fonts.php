<?php
/**
 * Google Fonts served by Spargo instead of Google.
 *
 * A stylesheet link to fonts.googleapis.com is requested by the browser while it
 * reads the page, before the banner can run: the visitor's IP address reaches
 * Google anyway, whatever the visitor chooses. Spargo's consent server serves the
 * same stylesheets and font files (`/_spargo/gfonts/css`, `css2`, `icon`), with the
 * same names and weights, so the site looks the same and Google receives nothing.
 *
 * Until 1.3.0 the site owner had to edit the theme by hand to swap the address,
 * which is exactly what a WordPress site owner cannot do. This class swaps the
 * address of every stylesheet WordPress enqueues (themes, Elementor and other
 * page builders) and drops the preconnect / dns-prefetch hints to Google's font
 * hosts. A link written by hand into a theme file is not enqueued and stays as it
 * is: the scan on the site card in Spargo still shows it.
 *
 * On by default; it can be turned off on the settings page.
 *
 * @package Spargo_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrites Google Fonts stylesheets to Spargo's copy.
 */
class Spargo_Consent_Google_Fonts {

	/** The hosts whose resource hints are dropped once the fonts come from Spargo. */
	const HOSTS = array( 'fonts.googleapis.com', 'fonts.gstatic.com' );

	/**
	 * Hooks (public pages only).
	 */
	public static function init() {
		if ( is_admin() ) {
			return;
		}
		add_filter( 'style_loader_src', array( __CLASS__, 'rewrite' ), 20 );
		add_filter( 'wp_resource_hints', array( __CLASS__, 'drop_hints' ), 20, 2 );
	}

	/**
	 * On when the site is connected and the option is not turned off.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return '' !== Spargo_Consent_Settings::site_key()
			&& '' !== Spargo_Consent_Settings::base_url()
			&& ! empty( Spargo_Consent_Settings::get()['google_fonts'] );
	}

	/**
	 * Spargo's address for a Google Fonts stylesheet, or the address unchanged.
	 *
	 * @param string $src Address of an enqueued stylesheet.
	 * @return string
	 */
	public static function local_url( $src ) {
		if ( ! is_string( $src ) || ! preg_match( '#^(?:https?:)?//fonts\.googleapis\.com/(css2?|icon)(\?[^\#]*)?$#i', $src, $m ) ) {
			return $src;
		}
		return Spargo_Consent_Settings::base_url() . '/_spargo/gfonts/' . strtolower( $m[1] ) . ( isset( $m[2] ) ? $m[2] : '' );
	}

	/**
	 * `style_loader_src` filter.
	 *
	 * @param string $src Address of an enqueued stylesheet.
	 * @return string
	 */
	public static function rewrite( $src ) {
		return self::enabled() ? self::local_url( $src ) : $src;
	}

	/**
	 * `wp_resource_hints` filter: no preconnect to Google when nothing goes there.
	 *
	 * @param array<int, string|array<string, string>> $urls     Hints.
	 * @param string                                   $relation preconnect, dns-prefetch, …
	 * @return array<int, string|array<string, string>>
	 */
	public static function drop_hints( $urls, $relation ) {
		if ( ! self::enabled() || ! in_array( $relation, array( 'preconnect', 'dns-prefetch' ), true ) ) {
			return $urls;
		}
		$kept = array();
		foreach ( (array) $urls as $url ) {
			$href = is_array( $url ) ? ( isset( $url['href'] ) ? (string) $url['href'] : '' ) : (string) $url;
			$host = wp_parse_url( 0 === strpos( $href, '//' ) ? 'https:' . $href : $href, PHP_URL_HOST );
			if ( ! in_array( strtolower( (string) $host ), self::HOSTS, true ) ) {
				$kept[] = $url;
			}
		}
		return $kept;
	}
}
