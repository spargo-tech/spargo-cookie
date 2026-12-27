<?php
/**
 * Plugin Name:       Spargo Cookie
 * Plugin URI:        https://spargosuite.com/prodotti/consent
 * Description:       Cookie banner that holds trackers until the visitor chooses (scripts, iframes, pixels, cookies), with Google Consent Mode v2 and a tamper-evident consent register, plus the privacy and cookie policy written in Spargo on your own pages. Connects your WordPress site to Spargo with one key. Needs a Spargo account: free for one site.
 * Version:           1.8.1
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Spargo
 * Author URI:        https://spargosuite.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       spargo-cookie
 * Domain Path:       /languages
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translations. WordPress loads them by itself the first time a string of the plugin is
 * translated (just-in-time loading), looking for a language pack from translate.wordpress.org
 * in wp-content/languages/plugins/. This filter (WordPress 6.6+) points it to the plugin's
 * own languages/ folder only when there is no such pack: that is where the translations of
 * the zip downloaded from Spargo live, outside WordPress.org. Hooked before the check on the
 * old plugin below, so its notice is translated too. No string is translated before `init`.
 *
 * @param string|false $path   Languages folder found by WordPress, or false.
 * @param string       $domain Text domain.
 * @param string       $locale Locale.
 * @return string|false
 */
function spargo_cookie_languages_dir( $path, $domain, $locale ) {
	if ( 'spargo-cookie' !== $domain || $path ) {
		return $path;
	}
	$dir  = plugin_dir_path( __FILE__ ) . 'languages/';
	$file = $dir . 'spargo-cookie-' . $locale;
	return ( is_readable( $file . '.l10n.php' ) || is_readable( $file . '.mo' ) ) ? $dir : $path;
}
add_filter( 'lang_dir_for_domain', 'spargo_cookie_languages_dir', 10, 3 );

/**
 * Shown on the Plugins screen while the old "Spargo Consent" plugin is active next to
 * this one. It goes away by itself once the old plugin is deactivated.
 */
function spargo_cookie_old_plugin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) || ! defined( 'SPARGO_CONSENT_FILE' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	$old = plugin_basename( SPARGO_CONSENT_FILE );
	printf(
		'<div class="notice notice-warning"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
		esc_html__( 'Spargo Cookie is the new name of Spargo Consent. Deactivate the old plugin: Spargo Cookie takes over at once, with its settings and its site key. You can then delete it.', 'spargo-cookie' ),
		esc_url( wp_nonce_url( admin_url( 'plugins.php?action=deactivate&plugin=' . rawurlencode( $old ) ), 'deactivate-plugin_' . $old ) ),
		esc_html__( 'Deactivate Spargo Consent', 'spargo-cookie' )
	);
}

/*
 * Spargo Cookie is Spargo Consent under a new name (1.5.0, slug spargo-cookie): the
 * same classes, constants and settings. While the old plugin is still active (it is
 * loaded first: `spargo-consent/` comes before `spargo-cookie/`) it keeps doing the
 * work, and this one only asks for it to be deactivated; loading both would declare
 * every class twice.
 */
if ( defined( 'SPARGO_CONSENT_FILE' ) ) {
	add_action( 'admin_notices', 'spargo_cookie_old_plugin_notice' );
	return;
}

define( 'SPARGO_CONSENT_VERSION', '1.8.1' );
define( 'SPARGO_CONSENT_FILE', __FILE__ );
define( 'SPARGO_CONSENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPARGO_CONSENT_OPTION', 'spargo_consent_settings' );
/** The CMP worker that serves the banner. Override for staging/dev with the constant SPARGO_CONSENT_BASE_URL in wp-config.php or the filter `spargo_consent_base_url`. */
define( 'SPARGO_CONSENT_DEFAULT_BASE_URL', 'https://consent.spargosuite.com' );
/** The Spargo API, used only with a management key (banner appearance, published policies, figures of the site). Override with the constant SPARGO_CONSENT_API_URL or the filter `spargo_consent_api_url`. */
define( 'SPARGO_CONSENT_DEFAULT_API_URL', 'https://api.spargosuite.com' );
/** The Spargo app, opened in the administrator's browser by "Create your free account" and by the links to the account. Override with the constant SPARGO_CONSENT_APP_URL or the filter `spargo_consent_app_url`. */
define( 'SPARGO_CONSENT_DEFAULT_APP_URL', 'https://app.spargosuite.com' );

require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-settings.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-status.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-appearance.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-frontend.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-head-first.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-flying-press.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-optimizers.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-google-fonts.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-script-hold.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-wp-consent-api.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-pys.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-woocommerce.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-policies.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-former-plugin.php';
require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-elementor.php';

Spargo_Consent_Frontend::init();
Spargo_Consent_Head_First::init();
// FlyingPress ignores the attributes of the script tag: it needs its own exclusions.
Spargo_Consent_Flying_Press::init();
// The optimisers with a filter instead of an attribute.
Spargo_Consent_Optimizers::init();
Spargo_Consent_Google_Fonts::init();
Spargo_Consent_Script_Hold::init();
Spargo_Consent_WP_Consent_API::init();
// The PixelYourSite filters must exist before PixelYourSite evaluates them (page render
// and its `pys_get_gdpr_filters_values` AJAX call), so they are hooked at load time.
Spargo_Consent_PYS::init();
// Same reason for WooCommerce: its order-attribution switch is read while the scripts are enqueued.
Spargo_Consent_WooCommerce::init();
// Privacy policy, cookie policy and terms from Spargo LexAI: shortcodes on the front end, refresh in WP-Cron.
Spargo_Consent_Policies::init();
// Deleting the old Spargo Consent keeps the settings this plugin shares with it: from the
// Plugins screen and from WP-CLI (`wp plugin uninstall`), so not only in the admin.
Spargo_Consent_Former_Plugin::init();
// Elementor Pro forms: the «Spargo» action after submit (only Elementor Pro fires the hook).
Spargo_Consent_Elementor::init();

if ( is_admin() ) {
	require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-admin.php';
	require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-connect.php';
	require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-summary.php';
	Spargo_Consent_Admin::init();
	Spargo_Consent_Summary::init();
	Spargo_Consent_Connect::init();
}
