<?php
/**
 * The optimisation plugins that leave a script alone only through their own filter.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Most optimisation plugins read an attribute of the script tag (see
 * Spargo_Consent_Frontend::script_attributes()). These do not:
 *
 * - SiteGround Speed Optimizer, "Combine JavaScript Files": it moves external scripts into
 *   one file loaded later, so the tag of the banner disappears from the page;
 * - Breeze, "Delay All JavaScript": the tag becomes a hidden <div>, loaded at the first
 *   interaction. Breeze skips what is between two noptimize comments;
 * - Hummingbird Pro, "Delay JavaScript": a list of keywords.
 *
 * LiteSpeed Cache leaves the banner alone, but "JS Combine External and Inline" copies the
 * trackers of the page into one file served by the site itself: nobody can tell them apart
 * any more, and they run without consent. With the banner on, the well-known trackers stay
 * out of that file; every other script is combined as before.
 *
 * Tried on 24/12/2026 with the most aggressive options of each plugin.
 */
final class Spargo_Consent_Optimizers {

	/** The id of the banner tag. */
	const SCRIPT_ID = 'spargo-consent-cmp';

	/** Used until the list of the well-known trackers arrives from Spargo. */
	const TRACKERS = array( 'googletagmanager.com', 'google-analytics.com', 'facebook.net', 'clarity.ms' );

	/**
	 * Hooks. Without those plugins none of them ever fires.
	 */
	public static function init() {
		add_filter( 'sgo_javascript_combine_exclude_ids', array( __CLASS__, 'add_id' ) );
		add_filter( 'wphb_delay_js_exclusions', array( __CLASS__, 'add_id' ) );
		add_filter( 'litespeed_optimize_js_excludes', array( __CLASS__, 'keep_trackers_apart' ) );
	}

	/**
	 * Adds the id of the banner tag to a list of exclusions.
	 *
	 * @param mixed $list Current list.
	 * @return mixed
	 */
	public static function add_id( $list ) {
		if ( is_array( $list ) && ! in_array( self::SCRIPT_ID, $list, true ) ) {
			$list[] = self::SCRIPT_ID;
		}
		return $list;
	}

	/**
	 * LiteSpeed Cache: the well-known trackers stay out of the site's combined file.
	 *
	 * @param mixed $excludes Current list: text looked for in the address of a script.
	 * @return mixed
	 */
	public static function keep_trackers_apart( $excludes ) {
		if ( ! is_array( $excludes ) || ! Spargo_Consent_Frontend::should_render() ) {
			return $excludes;
		}
		$data  = Spargo_Consent_Script_Hold::data();
		$hosts = is_array( $data ) && ! empty( $data['known'] ) ? array_column( $data['known'], 0 ) : self::TRACKERS;
		return array_values( array_unique( array_merge( $excludes, $hosts ) ) );
	}

	/**
	 * The banner tag, between noptimize comments when Breeze is active.
	 *
	 * @param string $tag Script tag.
	 * @return string
	 */
	public static function protect( $tag ) {
		return defined( 'BREEZE_VERSION' ) ? '<!--noptimize-->' . trim( $tag ) . "<!--/noptimize-->\n" : $tag;
	}
}
