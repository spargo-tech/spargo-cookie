<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes every option and
 * transient the plugin created. The consent choices of the visitors live in the CMP
 * cookie/localStorage of their browsers and in the Spargo register, not in WordPress.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin data of the current site.
 */
function spargo_consent_uninstall_site() {
	delete_option( 'spargo_consent_settings' );
	delete_option( 'spargo_consent_flying_press_purged' );
	delete_transient( 'spargo_consent_status' );
	delete_transient( 'spargo_consent_theme' );
	delete_transient( 'spargo_consent_theme_error' );
	delete_transient( 'spargo_consent_blocking' );
	// 1.7.0: the figures of the summary, one copy per period.
	foreach ( array( 7, 30, 90 ) as $spargo_consent_days ) {
		delete_transient( 'spargo_consent_summary_' . $spargo_consent_days );
	}
	wp_clear_scheduled_hook( 'spargo_consent_refresh_blocking' );
	// 1.4.0: the copy of the published policies. The pages created by «Create the pages» are content of the site and stay.
	delete_option( 'spargo_consent_policies' );
	delete_option( 'spargo_consent_policy_pages' );
	wp_clear_scheduled_hook( 'spargo_consent_refresh_policies' );
}

if ( is_multisite() ) {
	$spargo_consent_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $spargo_consent_site_ids as $spargo_consent_site_id ) {
		switch_to_blog( $spargo_consent_site_id );
		spargo_consent_uninstall_site();
		restore_current_blog();
	}
} else {
	spargo_consent_uninstall_site();
}
