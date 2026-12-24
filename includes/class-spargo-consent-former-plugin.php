<?php
/**
 * The old "Spargo Consent" plugin and its settings (1.5.0).
 *
 * Spargo Cookie is Spargo Consent under a new name and a new slug: the old plugin
 * (`spargo-consent/spargo-consent.php`, up to 1.4.x) and this one share the same
 * settings. Deleting the old one from the Plugins screen runs its uninstall.php,
 * which deletes those settings: the site key would go with them, and the banner
 * would disappear from the site. So they are put aside just before that file runs
 * (`pre_uninstall_plugin`) and written back right after it (`delete_plugin`, in the
 * same request, before the files are removed).
 *
 * @package Spargo_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the shared settings when the old plugin is deleted.
 */
final class Spargo_Consent_Former_Plugin {

	/**
	 * The options the old uninstall.php deletes and this plugin still uses. Transients
	 * and scheduled events are not kept: they come back by themselves.
	 */
	const OPTIONS = array( 'spargo_consent_settings', 'spargo_consent_policies', 'spargo_consent_policy_pages', 'spargo_consent_flying_press_purged' );

	/**
	 * The options put aside, or null.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $kept = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'pre_uninstall_plugin', array( __CLASS__, 'keep' ) );
		add_action( 'delete_plugin', array( __CLASS__, 'restore' ) );
	}

	/**
	 * The plugin being deleted is the old Spargo Consent, not this one.
	 *
	 * @param string $plugin Plugin file, relative to the plugins folder.
	 * @return bool
	 */
	public static function is_former( $plugin ) {
		$plugin = (string) $plugin;
		return 'spargo-consent.php' === basename( $plugin ) && plugin_basename( SPARGO_CONSENT_FILE ) !== $plugin;
	}

	/**
	 * `pre_uninstall_plugin`: puts the settings aside.
	 *
	 * @param string $plugin Plugin file, relative to the plugins folder.
	 */
	public static function keep( $plugin ) {
		if ( ! self::is_former( $plugin ) ) {
			return;
		}
		self::$kept = array();
		foreach ( self::OPTIONS as $name ) {
			$value = get_option( $name, null );
			if ( null !== $value ) {
				self::$kept[ $name ] = $value;
			}
		}
	}

	/**
	 * `delete_plugin`: writes them back.
	 *
	 * @param string $plugin Plugin file, relative to the plugins folder.
	 */
	public static function restore( $plugin ) {
		if ( null === self::$kept || ! self::is_former( $plugin ) ) {
			return;
		}
		foreach ( self::$kept as $name => $value ) {
			update_option( $name, $value );
		}
		self::$kept = null;
	}
}
