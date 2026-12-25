<?php
/**
 * The "Spargo Cookie" entry of the main admin menu (Settings → Spargo Consent until
 * 1.4.x, when the plugin was called Spargo Consent).
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One settings page: the site key, the connection status, PixelYourSite, and how to
 * put a "Cookie preferences" link in a menu.
 */
final class Spargo_Consent_Admin {

	const PAGE       = 'spargo-cookie';
	const CAPABILITY = 'manage_options';

	/**
	 * The page until 1.4.x: Settings → Spargo Consent (`page=spargo-consent` under Settings).
	 */
	const OLD_PAGE = 'spargo-consent';

	/**
	 * Hook suffix of the page: a top-level menu entry since 1.5.0 (it was
	 * `settings_page_spargo-consent` under Settings).
	 */
	const HOOK = 'toplevel_page_spargo-cookie';

	/**
	 * Position in the main menu: after Comments (25), before Appearance (60).
	 */
	const MENU_POSITION = 30;

	/**
	 * The Spargo "S" for the menu: an SVG that wraps a 40×40 PNG, so WordPress
	 * sizes it like its own icons (20 px) and it stays sharp on dense screens.
	 * It has no `fill` attributes, so the admin colour scheme leaves it orange.
	 */
	const MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHhtbG5zOnhsaW5rPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5L3hsaW5rIiB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyMCAyMCI+PGltYWdlIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgeGxpbms6aHJlZj0iZGF0YTppbWFnZS9wbmc7YmFzZTY0LGlWQk9SdzBLR2dvQUFBQU5TVWhFVWdBQUFDZ0FBQUFvQ0FZQUFBQ00vcmh0QUFBTTlFbEVRVlI0MnExWmFaQmMxWFgrenJuMzlldnVXYlFoRnRsb005anNUcEJBQmxzYUNKUXhrS0pJY0EvbEtsTXNvaVF3R0lRaGh0aVFuc1lFV1hiQUFsSTJraGNxZGlsRnVyMlV6QklCcWNCZ2tCRzdRUnFESllFUUV1Q1J4cHF0bC9mZXZlZmt4K3NlalJZa1krZFZ2ZXFlMi9lZDk1M3R1OSs5UXpqQXBlV0NBU3FnYm5qOFAxeXFJQ0xTa2VXZlc5M08wUVVnWU1lby90dWgvL3pDUDJtNVlGQ29DQkYwMDdJRlIxdXB6WXVWKyszK0RCV0w0QjRBMUYzeEFMRHV6ck9tVERQMWszS0JUSS9xOVF4VTFCaXo1ME1lZ05uOTZUMEFVc3BtT3didmZlNkkxYVZLSlFhbFUwTWZmUUp4M1V2R3dqby9iY3hHVDVjQmV0MGtpcStkM09tdlM2SkE5Z0ZZTGhSTWQ2bmlTd0FHN2pyOXZKd21DMWtHdWtLTEtRZ1lzQXdRQXlDQUFDZ3c5cVgxTnhHZ210NlpCbTZhKzlZdmprZmhZaHhYVVpSSVFacEgzaG9PR0tocUNBRFlOWW1CZnFQRkxnd1k1MEFXNGlteWU2ZVV1aXYrN2FYbnpEek1ESHd2UjdVTHdRS0lRR0tvUmhBaWFzMU9nYlRDc2xjdWtlSldyaVdVTjhGRnAzMjJOcHVXWUNPZ0dGWHpRNHIxZEVvWVNTYi9FQURRNHBVSmdBUUErdTQ4Njg1cWR1cGpOUis5Yi9jR3Q3MTArdnhEZ3Y1eXhzcmhxRHN2YWFSWVFTQk9ZNlJwTWFYQkc0c2NqUVVPUkNEVlZuZ1Y2ZHdRQUxTNHdOS052VXYzOXVtZDIrZk55WWJ4MlVKaGJTQS8rWUVaMTFRZUJ3Q2JQZ1NtN29wLy83dWZtM2NJalQ1aXhYWDRtanBtVG45WDlZWmhFRERCTkZOSys0bGNhNnlWWGdVUU1xSWhlYk4vaE41U2dLalU2d3BsTmVVQ2xGTHdDZ0NIZC9MQ1RKNnZobE8wbzdGQnk0VmU3SnJFVm92Z1psaW5USktkLzJXTmRIaW4zakJaYWViSzVLMXhrU0tKMGVmSmJMWWtpWklTRVNzZ1lBQWlBTGlaV2tuVEN3TEUyMTNWYk9kMzV0N3ljRTBCMnJuMDFIL3AzSDdhbDVLN0tXNWtqS25kZWNyU3lkOTRZWlZYT0FnQlRxQndFWFZYdkpZTHNPZ3JFRlVxZm1qWjBOSXdpeG0rS282WnJDaVVEUkVNWXlUbW4rN1M3SDNyWmk5NXBidTcyLy9sRkFNZEluOVJFTGhqVVBWQTNxSk9janFBVmRzSEcvY2E3WGhHUFZlM2p0WmVRcE5GTEZVcS9zM2I1eDJiNDhabDBoQWhaaU1LTlFicXlNUzdrdkN5UTI5WjkyRDZtclhRTWd4UStQT1JiZWdub0ZkYUJRbm9vTVErVVpHWUVtVFVtQkVBT0xyMHlpWUFtL1orM0FMQVlSbTNNTWdna0RvY2lDeEJSYTNsd1NTMzhOQmIxajZvSytZRWVPOGxqeElVS0RSZmVwRHIrRU1WaFlwUWQ3TlRldEoySjlCRXp0a0E0Z0tFZ0E0MjJnOWt4cTVZdENnSXNlNWNKS0txeWxCNGsyTXpHdHRmVHIxNTdTcGRNU2VneFM4bHU5TlUrVWdwMWlJWXh4Y0lQUlVGb0ZYWUgvdXEvenpGSnNLUXR4RUZEd1BBMW04dk9IRnlUbnA4NU45OGJPWU50eFVLM1VJRXRlZk9lUDFUUnVVb0pFb0FZRWpnRTlZQnROMnRDa0psdGdBdmpkWFFlMHZuTHhDcXplVTRWbEVscEMweXJqbVliRFljRG14MjZ5YnArQjE5L2RFUGdBcFVRUW93M2JMdVhnRDM3dU9KYnl4b200eC9UTGJIMGRUcWh0dUowRkNBYk9Lam1ZRkZScDBDVEFvbWpoTzgvZGlXVHo2L21KNVNvQ0phTGhpaWloLzR6bWNXVHdwRzd5Y1NJQnhQMkdZM3ZZZ0NGQUVTNDI5a2VGZHQyY2xQTnpqM1k2Sm5Id0tnWStVQ0FEMEFlcnFZU3IwdUluMjV2c005NGIxc1BLT3RMMmt1QTByOWQ1eHk1ZFF3K3FFa1hoUlFreUZUamV6L3RuL3oxYk5VUVVoanBQZXZXQkZjTW5qL0d6bkVzOFJKb2dwRENvQ2JRSWtCVmFncXhrWUlqQXdEU3FnN2VtUjdsRjl5ZE9tNVRWcnNzbFRxZFg5T2lYQzFFWTNDQzZBZ2lMYjRWcHNlVWpOR1dOOW9NQ3RDZUM4UVNTZVRLbFRTVzd4Q1ZZbFVWWlZVbGJ5bytycjNVazk4enJyenArZEgxL2FYNXA1THBWNzNaTEhMN2sxRFdnUzNlSGtNb01tR3UwQUVpQkFJQkM5Z3BvOFhDbVZESlFnQjBBTE1mZGRmSHpXU1pDVnkxbkJJR2M3QWNnYVdnK1puUmkxbnhISWcxbGhsQXlHSUY0SXlFWXpVbmN1NFpPcWtvTHA2NTdmbWZQN01VcS9UQXN5NFJVaXBCS0ZTcTZDYjQyOThhLzZzV2RqNVdvYTAzUXZVRUpBWTl1L3A1RTgvRUQvelJnOEFLa0ZhV201ZzJid3JKNWo0SENRdFdrdWJDOHlBZUFCZVk0OFpScEtUTWxrT0VYbUlRZ2hnVlhnT3lNVEtnMXVUQ2FjY1ZYcHVNNHFndlVIdEFSQUFxbmVjK0d6ZUpLZEpKQUtDY3M3YWtUaThwL1BXVjVib29qa0JyVXhwaG5hejdjRXFCMXZ2bW4vVWhIamtzcnl2MzJSSlE0bWNFQk9ycU9NczIyckRQTlZlNnZzNzdhR0RBOXhaUEhISmxIenlQVjkxbnBpWlNkVVo2OTcxVXhiTUxqNnpibjN4dU16eHBiNkVBRzJwN0FQQzY0WnZPYkwxMi9OUFBjd05sRE9TekpCWVVwQ3FublBXN0V6Q0M2WVdYM3VvcGFUMlM5UUswTytqNUdmdGhHK0dWaWY3UkNBQUxKTE1OT3o4K2ViaXZQTS9VVnIzV2lySllMQ2hRa0RYQVFHSzloSjZRSmcyeDlEaTN6ei9SdkcwTDh5bWdkOEdrRTd4bExhNWQ1cnp1QkhRaDdHQlBqUXhwR1VZNm9iZmNkdXhWeDJTVFg0Z05aOFFjYUNxd2dFNFVUTlUwK0MydFRUOVA4NHJyUm4rcU9KZ2ZmRzR6QW1sdnJqL3RwT3VteHBVNzVHNjh3QXpRK0NzZGUvcXBCTm4zL0hpbTFvRTd5L1ZCSUMwQUtZSy9OQTNqdjVWWjg1ZEtEVkppQ2hRaFRBcnd4SWFFYjNyYmZoMFZlblZPSEZEeGpCRGpXS2NUVTlNMlpCSDErakhIN3FrdEdhNHhhTW9ndTd1TElSZjJmbks3N01tbVNFSkJGRGxrTXhBRkN3OFpObW1uM3dZTjFMTFcvU0FWdWN2YUR1NzlzWmpiUnlmSmxVUllyQXFGQ3JDQVJsWUhoUEpUWjRmSjFLYUZrT0RXa1N2YkhhNWMwOWN1cjQvM2VpQXFSdCs2TlpqN3U4MDljVlNFd2NvT0VkMlZ6MnpmUEozTjkrZ1JWZ3F3ZTNiYmkxaTdvRmVlUE92UjE3QUVlZU54dmFYRkNpVGlnQktCQmhKVktUcUhHck9TZDE3WDNYZTEySXZOZWVsbG5pcHUvUWVyRWY1MFAvdDlBd3RKRUJSN0RMWTBFVUtrSFAwS3B4QVZVaFZDVjRRaU13Q0FQVHRueUI0ZkN5MURITm1xWGV3NDEvZnVtZ25UL2dCREpGNkw2S2k2Z1dBa2tCSlJVQXE2VUtpMHBUM2d0UWZBQTBuTm9rbXA0Wjc4VlRUL0VnU1ZPRUZKQjRrQWppUGpNVkVBTUJ4K3dkb3h4YzB1c24vOGRhVHY5aUprYS9aYU9oWUVlOE54SUJBQ0lqQTFOVDJMWSt3THpNU2pNU0tJUTFYajBYbXVMU1VyRG9EbGFhTmRJZmx2RFFPcUFkVlFVelFKLy85SyswbnYvdjR5azd0L3hLOFM2TVNNalFtSk1MdnhXSzJTVndmQnFYYnUxUzU3RzRRQlFNTUdHdVNxcmF0K05qZHIvK20yWmxlaTcxV0FScENmUnJVQTZLcXBBUUZHbzFvVzlNUjJuOEV1OEdyRi8xOU9IZnJta2ZiTTQzNU11b2NHYlVPclBVRy8yalE1bis2THZ2cFY3dEx2eGpGaHhQK3ZqU0RQWll3SVVDSEpEb0ZYcUNxQkJHRk1nS1RmYXVaNHYwRHBBcjhuMjVhZjN0N3BqRmZSbHpFaGpJSjdLNzN0ZTNpR1hkdmVpS2Q5b2N4Ym11cG5OYkx4OVJIS2QxR2Foa0dGWUFxNlhtT0ZzSG9nZjQybm5kWXR2cldHWEF4b01Ta3FrZ1V3NGwvL2tCTll0Kytkc1l4YmNuSXRlSWhJRmhSNEkvU2ZzbU01UnVmMEJVSThEOFFxc0EvK3RVdmRGTFBmNCtpUkFKQTc3cWhrRHQyNXVGQzE5OFhOZEh6ejY3N2NnZDFyOXFiekprSWJ1RHFiZGRrc3RGRVNjUURZR0p3Rk5FSDIwYnlLY0RLL3RQRGJSSjlNV00xaFBPZXlabXFzNDhmdVh6VEk3b0lBZDZEcHdyOGp1S2NZODdPLys2ZGtjRnBQd0tBRjI4K2U4SlYrc3pyWjJ4K2NHMjVVTWdBaE9GckR2blBpM25ObGkwM25qcXJGZTBYRnlHZ0V0eW1xNDQ1b1VPR3ZpYlZXS0RDcE9LSkhDTFE2cytzMmpTc1hiRDBJVHFFYyt4UGdmZXEzaW1nVUE3V0tKUnd4TzRIMUZnUG53dzU1MFlBb0UzeVF1cUh4Q2QvMnRDc09ISEpzSG8zTEVpa21LWTFtTHNTeWN1WEh6WDFTTmxlRGhDM3FWZW84MkJ4NUJ3bFZacHdEd0RnakFNVWQzTHRsR2YxbXJ6NnEvS3hYdGV1L2RmT1dxaGRzRzlmaXF3V1lMU1lVbEd4cXlzTFZkS3VWR0IwRll1MlVDNGJMY0JvRnl4VTZZSGlwZG54dHJkZU1mdUUydVg1MTNVaHE3dlVlcmtpVUg5RmtPalZnZTY2dk9OZU5NWHdnWnFOR2xmbW53MnRuQzVPRTdZY2JNek9QdWVUeXpjOC9wY2ZVeEplWEhMeUVUT0gzMTdZNGF0Zno1aWt3eWNrVEdBRkhJZXdkUW43MW9VejU1MnhvNitPU3RyaEg4cURDU2dYZWc5NFpVRFJPYnp0L0MxZnpoOXBXSzNJYmhuRUFDQWVBdE5zV3crd2FUS1BWN0toblpLMTAxMFNIeDhNYnZoc0dMako4QjQrSVNFb0M4Z1pLemJ5WWYrMllGcmh6Ty8zaldvUlRBZlJ3SmFjTjJBUE5KZmV3OHpvZGNnUmRtK1hkaE5iQ2lacEhsSUNvUEhmbStUT0FKeENHdVNWbUNsZEQ3M0p3RWFhMi9JT2Zld2ZQclZpWTErNUFFT2xneDh0V3dGUGdWY29sT0JJeE1FM2plNTFOdG4wVmNmcElHM3VoV2xzVEhlZnpTa1pWWUtGQVFlb1N2anpMZGtqdjNyQzkvcyswQUpNaXljUENwRFVNd1JDVUhDZ0RONVRRSXpyNVQzQmpUOUpCZTA1aHdoZ2d5UXhtbERteVJvbUxwLzZrKzBQQVgwb2Z3UndBR0RiZ3VBSStBak1BUnJldnRsd3NuRy9aU0Y3YUo5eDQra1BSRkFTQ2dTY1pNS3d2OGJoeS9Yc3hLZW4zLytIOWNESTJJcEM5QkgvWTlCWU5LRi9kUEhFWCsyNDZzZ0xmbDFjbEc4VzFGOXg4ejVyOHNHbzVFRFgvd0diT2tNU0ZiWVJOQUFBQUFCSlJVNUVya0pnZ2c9PSIvPjwvc3ZnPg==';

	/**
	 * Address of the page, with optional extra query arguments.
	 *
	 * @param array<string, string> $args Extra query arguments.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Spargo → Cookies and privacy, the list of the sites of an account (behind the
	 * sign-in). Since 1.6.1 `/lexai`: the old `/consensi` redirects there.
	 *
	 * Somebody WITHOUT an account does not start here: its "Sign up" opens Spargo's
	 * general registration, which does not include Consent. They start from
	 * signup_link(), which since 1.3.0 also brings the key back by itself.
	 *
	 * @return string
	 */
	private static function app_link() {
		return Spargo_Consent_Connect::app_url() . '/lexai';
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'redirect_old_address' ), 0 );
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'load-' . self::HOOK, array( 'Spargo_Consent_Script_Hold', 'refresh_if_stale' ) );
		add_action( 'admin_notices', array( __CLASS__, 'configure_notice' ) );
		add_action( 'admin_post_spargo_consent_recheck', array( __CLASS__, 'handle_recheck' ) );
		add_action( 'admin_post_spargo_consent_save_theme', array( 'Spargo_Consent_Appearance', 'handle_save' ) );
		add_action( 'admin_notices', array( 'Spargo_Consent_Appearance', 'error_notice' ) );
		add_action( 'admin_enqueue_scripts', array( 'Spargo_Consent_Appearance', 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SPARGO_CONSENT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * "Spargo Cookie" in the main menu, with the S (1.5.0: it was under Settings).
	 * One entry per plugin while there is only one: when another Spargo plugin
	 * comes, this becomes a "Spargo" menu with one item per plugin.
	 */
	public static function add_page() {
		add_menu_page(
			__( 'Spargo Cookie', 'spargo-cookie' ),
			__( 'Spargo Cookie', 'spargo-cookie' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			self::MENU_ICON,
			self::MENU_POSITION
		);
	}

	/**
	 * The address under Settings (1.4.x and earlier) still works: Spargo's app,
	 * the guides and the bookmarks point there. It sends the browser to the new
	 * page with the same query arguments; the browser keeps what follows the `#`
	 * (the management key of the connection), because the new address has none.
	 *
	 * It runs on `admin_menu` because WordPress refuses an unknown page right
	 * after that action, before `admin_init`.
	 */
	public static function redirect_old_address() {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads the address asked for, to send the browser to the new one with the same arguments; the page verifies its own nonces.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'options-general.php' !== $pagenow || self::OLD_PAGE !== $page || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$args = array();
		foreach ( array_keys( $_GET ) as $key ) {
			$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
			if ( '' !== $value ) {
				$args[ sanitize_key( $key ) ] = rawurlencode( $value );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$args['page'] = self::PAGE;
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Settings API registration.
	 */
	public static function register() {
		register_setting(
			'spargo_consent',
			SPARGO_CONSENT_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Spargo_Consent_Settings', 'sanitize' ),
				'default'           => Spargo_Consent_Settings::defaults(),
			)
		);

		add_settings_section( 'spargo_consent_main', '', '__return_false', self::PAGE );
		add_settings_field(
			'site_key',
			__( 'Site key', 'spargo-cookie' ),
			array( __CLASS__, 'field_site_key' ),
			self::PAGE,
			'spargo_consent_main',
			array( 'label_for' => 'spargo_consent_site_key' )
		);
		add_settings_field(
			'manage_key',
			__( 'Management key', 'spargo-cookie' ),
			array( __CLASS__, 'field_manage_key' ),
			self::PAGE,
			'spargo_consent_main',
			array( 'label_for' => 'spargo_consent_manage_key' )
		);
		add_settings_field(
			'head_first',
			// Escaped: WordPress prints a field title as it is, and a bare <head> inside the
			// page is dropped by the browser (the label read "Position in").
			esc_html__( 'Position in <head>', 'spargo-cookie' ),
			array( __CLASS__, 'field_head_first' ),
			self::PAGE,
			'spargo_consent_main',
			array( 'label_for' => 'spargo_consent_head_first' )
		);
		add_settings_field(
			'google_fonts',
			__( 'Google Fonts', 'spargo-cookie' ),
			array( __CLASS__, 'field_google_fonts' ),
			self::PAGE,
			'spargo_consent_main',
			array( 'label_for' => 'spargo_consent_google_fonts' )
		);
		add_settings_field(
			'hold_scripts',
			__( 'Tracking scripts', 'spargo-cookie' ),
			array( __CLASS__, 'field_hold_scripts' ),
			self::PAGE,
			'spargo_consent_main',
			array( 'label_for' => 'spargo_consent_hold_scripts' )
		);

		if ( Spargo_Consent_PYS::is_active() ) {
			add_settings_section(
				'spargo_consent_pys',
				__( 'PixelYourSite', 'spargo-cookie' ),
				array( __CLASS__, 'section_pys' ),
				self::PAGE
			);
			add_settings_field(
				'pys_mode',
				__( 'Consent for PixelYourSite', 'spargo-cookie' ),
				array( __CLASS__, 'field_pys_mode' ),
				self::PAGE,
				'spargo_consent_pys'
			);
		}
	}

	/**
	 * Site key input.
	 */
	public static function field_site_key() {
		$settings = Spargo_Consent_Settings::get();
		printf(
			'<input type="text" id="spargo_consent_site_key" name="%s[site_key]" value="%s" class="regular-text code" autocomplete="off" spellcheck="false" pattern="[a-z0-9-]{6,40}" placeholder="my-site">',
			esc_attr( SPARGO_CONSENT_OPTION ),
			esc_attr( $settings['site_key'] )
		);
		echo '<p class="description">';
		printf(
			/* translators: %s: link to the Spargo app */
			esc_html__( 'You find it in %s: open your site, step 4 «Cookies and banner», then «Installation on the site». It is the value after ?site= in the line of code Spargo gives you.', 'spargo-cookie' ),
			'<a href="' . esc_url( self::app_link() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Spargo → Cookies and privacy', 'spargo-cookie' ) . '</a>'
		);
		echo '</p>';
		echo '<p class="description">';
		printf(
			/* translators: %s: link that creates the free Spargo account */
			esc_html__( 'No Spargo account yet? %s.', 'spargo-cookie' ),
			self::signup_link() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in signup_link().
		);
		echo ' ' . esc_html( self::free_plan_line() );
		echo '</p>';
	}

	/**
	 * What the free plan gives, in one sentence used wherever the account is offered.
	 *
	 * The figures are Spargo's price list (one site, 3,000 visits a month): a test in
	 * the Spargo repository compares this sentence and the readme with the list, so a
	 * change there cannot leave this plugin promising something else.
	 *
	 * @return string
	 */
	public static function free_plan_line() {
		return __( 'The free plan covers one site, up to 3,000 visits a month: no card, no expiry.', 'spargo-cookie' );
	}

	/**
	 * The link that creates the free account — and, since 1.3.0, connects the site.
	 *
	 * It opens Spargo's account page (`/attiva-gratis`) in the same tab, through
	 * Spargo_Consent_Connect: Spargo creates account, free plan and site, then sends the
	 * browser back here with the key, saved without copying anything.
	 *
	 * @param string $class Optional CSS class (e.g. a button).
	 * @return string
	 */
	private static function signup_link( $class = '' ) {
		return sprintf(
			'<a href="%1$s"%2$s>%3$s</a>',
			esc_url( Spargo_Consent_Connect::start_url( 'create' ) ),
			'' === $class ? '' : ' class="' . esc_attr( $class ) . '"',
			esc_html__( 'Create your free account', 'spargo-cookie' )
		);
	}

	/**
	 * Management key input (optional: it unlocks "Banner appearance" below).
	 */
	public static function field_manage_key() {
		$settings = Spargo_Consent_Settings::get();
		printf(
			'<input type="password" id="spargo_consent_manage_key" name="%s[manage_key]" value="%s" class="regular-text code" autocomplete="off" spellcheck="false" placeholder="sck_…">',
			esc_attr( SPARGO_CONSENT_OPTION ),
			esc_attr( $settings['manage_key'] )
		);
		echo '<p class="description">';
		printf(
			/* translators: %s: link to the Spargo app */
			esc_html__( 'Optional. With it the visits and the choices of the site can be read here, and you can change logo, colours, font and position of the banner. Generate it in %s: open your site, step 4 «Cookies and banner», then «Settings» → «WordPress key». Spargo shows it once. Leave empty if you prefer to do it all in Spargo.', 'spargo-cookie' ),
			'<a href="' . esc_url( self::app_link() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Spargo → Cookies and privacy', 'spargo-cookie' ) . '</a>'
		);
		echo '</p>';
	}

	/**
	 * "Google Fonts from Spargo" checkbox (1.3.1).
	 */
	public static function field_google_fonts() {
		$settings = Spargo_Consent_Settings::get();
		printf(
			'<label><input type="checkbox" id="spargo_consent_google_fonts" name="%s[google_fonts]" value="1" %s> %s</label>',
			esc_attr( SPARGO_CONSENT_OPTION ),
			checked( 1, (int) $settings['google_fonts'], false ),
			esc_html__( 'Serve Google Fonts from Spargo instead of Google (recommended)', 'spargo-cookie' )
		);
		echo '<p class="description">' . esc_html__( 'A font loaded from Google sends every visitor\'s IP address to Google before the banner can stop it. With this on, the fonts your theme or page builder loads arrive from Spargo, the same server as the banner, with the same names and weights: the site looks the same and Google receives nothing. Fonts written by hand into a theme file are not changed.', 'spargo-cookie' ) . '</p>';
	}

	/**
	 * "Hold tracking scripts on the server" checkbox (1.3.3).
	 */
	public static function field_hold_scripts() {
		$settings = Spargo_Consent_Settings::get();
		printf(
			'<label><input type="checkbox" id="spargo_consent_hold_scripts" name="%s[hold_scripts]" value="1" %s> %s</label>',
			esc_attr( SPARGO_CONSENT_OPTION ),
			checked( 1, (int) $settings['hold_scripts'], false ),
			esc_html__( 'Hold tracking scripts on the server (recommended)', 'spargo-cookie' )
		);
		$status = Spargo_Consent_Script_Hold::status();
		if ( ! empty( $settings['hold_scripts'] ) && '' !== Spargo_Consent_Settings::site_key() ) {
			if ( $status['loaded'] ) {
				$text = sprintf(
					/* translators: 1: number of signatures, 2: how long ago, e.g. "5 mins" */
					__( 'Signatures of your site from Spargo: %1$d, read %2$s ago.', 'spargo-cookie' ),
					(int) $status['patterns'],
					human_time_diff( $status['at'] ? $status['at'] : time() )
				);
			} else {
				$text = __( 'The signatures of your site have not arrived from Spargo yet: until they do, nothing is held on the server and the banner holds everything in the browser, as before. They are read by WP-Cron; on a site where WP-Cron does not run, opening this page reads them.', 'spargo-cookie' );
			}
			echo '<p class="description"><strong>' . esc_html( $text ) . '</strong></p>';
		}
		echo '<p class="description">' . esc_html__( 'Scripts written by hand into the theme (not added the WordPress way) are not changed here: the banner still holds them in the browser.', 'spargo-cookie' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'A tracking script written into the page is downloaded by the browser before the banner can stop it, so its server receives the visitor\'s IP address even when the script never runs. With this on, the scripts your theme and plugins add, whose service needs consent, leave the server already held: the banner loads them only after the visitor accepts their category. The decision is the one the banner makes, with the rules and signatures of your site in Spargo.', 'spargo-cookie' ) . '</p>';
	}

	/**
	 * "Force first position" checkbox.
	 */
	public static function field_head_first() {
		$settings = Spargo_Consent_Settings::get();
		printf(
			'<label><input type="checkbox" id="spargo_consent_head_first" name="%s[head_first]" value="1" %s> %s</label>',
			esc_attr( SPARGO_CONSENT_OPTION ),
			checked( 1, (int) $settings['head_first'], false ),
			esc_html__( 'Move the banner script to the very top of <head> (recommended)', 'spargo-cookie' )
		);
		echo '<p class="description">' . esc_html__( 'Blocking works only for what has not run yet. Themes often print a tag manager above wp_head(): with this on, the script is placed right after <head> on every public page (through the template output buffer of WordPress, touching nothing else). Turn it off only if it conflicts with another plugin.', 'spargo-cookie' ) . '</p>';
		if ( ! Spargo_Consent_Head_First::available() ) {
			echo '<p class="description"><strong>' . esc_html__( 'This needs WordPress 6.9 or later: on this site the script stays where wp_head() prints it.', 'spargo-cookie' ) . '</strong></p>';
		}
	}

	/**
	 * Intro of the PixelYourSite section.
	 */
	public static function section_pys() {
		echo '<p>' . esc_html__( 'PixelYourSite is installed. With the integration on, the pixels wait for the choice made in the Spargo banner, a refused category switches its pixels off (browser and server-side events), and PixelYourSite writes no cookie of its own until marketing has been consented.', 'spargo-cookie' ) . '</p>';
		if ( false === Spargo_Consent_PYS::ajax_option_enabled() ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'In PixelYourSite → Consent, the option "Enable AJAX filter values update" is off. If your site uses a page cache, turn it on: otherwise a refusal saved by a visitor may not reach PixelYourSite on cached pages (the banner keeps blocking the trackers anyway).', 'spargo-cookie' );
			echo '</p></div>';
		}
	}

	/**
	 * PixelYourSite mode radios.
	 */
	public static function field_pys_mode() {
		$mode = Spargo_Consent_Settings::get()['pys_mode'];
		$name = esc_attr( SPARGO_CONSENT_OPTION ) . '[pys_mode]';
		echo '<fieldset>';
		printf(
			'<label><input type="radio" name="%1$s" value="auto" %2$s> %3$s</label><br>',
			$name, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			checked( 'auto', $mode, false ),
			esc_html__( 'On — follow the choice made in the Spargo banner (recommended)', 'spargo-cookie' )
		);
		printf(
			'<label><input type="radio" name="%1$s" value="off" %2$s> %3$s</label>',
			$name, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			checked( 'off', $mode, false ),
			esc_html__( 'Off — leave PixelYourSite to its own consent settings', 'spargo-cookie' )
		);
		echo '</fieldset>';
	}

	/**
	 * The tabs of the page. Without a site key there are none: the only thing to do is connect.
	 *
	 * @return array<string, string>
	 */
	private static function tabs() {
		return array(
			'summary'    => __( 'Summary', 'spargo-cookie' ),
			'settings'   => __( 'Settings', 'spargo-cookie' ),
			'appearance' => __( 'Banner appearance', 'spargo-cookie' ),
			'policies'   => __( 'Policies', 'spargo-cookie' ),
		);
	}

	/**
	 * The open tab: the one in the address, or the summary.
	 *
	 * @return string
	 */
	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'summary';
	}

	/**
	 * The row of tabs.
	 *
	 * @param string $current Open tab.
	 */
	private static function render_tabs( $current ) {
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Spargo Cookie sections', 'spargo-cookie' ) . '">';
		foreach ( self::tabs() as $tab => $label ) {
			printf(
				'<a class="nav-tab%s" href="%s"%s>%s</a>',
				$tab === $current ? ' nav-tab-active' : '',
				esc_url( self::page_url( array( 'tab' => $tab ) ) ),
				$tab === $current ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	/**
	 * The page.
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$rechecked = isset( $_GET['rechecked'] ) && '1' === $_GET['rechecked']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Spargo Cookie', 'spargo-cookie' ); ?></h1>
			<?php
			Spargo_Consent_Connect::result_notice();
			if ( $rechecked ) {
				echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Checked again.', 'spargo-cookie' ) . '</p></div>';
			}
			$tab = 'settings';
			if ( '' !== Spargo_Consent_Settings::site_key() ) {
				$tab = self::current_tab();
				self::render_tabs( $tab );
			}
			self::render_status( 'settings' !== $tab );
			switch ( $tab ) {
				case 'summary':
					Spargo_Consent_Summary::render_tab();
					break;
				case 'appearance':
					Spargo_Consent_Appearance::render_section();
					break;
				case 'policies':
					Spargo_Consent_Policies::render_section();
					break;
				default:
					self::render_settings();
			}
			?>
		</div>
		<?php
	}

	/**
	 * The «Settings» tab: the options, the preferences link and the other plugins.
	 */
	private static function render_settings() {
		?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'spargo_consent' );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<hr>
			<h2><?php esc_html_e( 'A "Cookie preferences" link in your menu or footer', 'spargo-cookie' ); ?></h2>
			<p><?php esc_html_e( 'The banner already shows its own 🍪 tab to reopen the preferences. If you also want a link of your own, either:', 'spargo-cookie' ); ?></p>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'add a custom link to a menu (Appearance → Menus) with the URL', 'spargo-cookie' ); ?> <code>#spargo-consent</code>;</li>
				<li><?php esc_html_e( 'or put the shortcode', 'spargo-cookie' ); ?> <code>[spargo_consent_preferences]</code> <?php esc_html_e( 'in a page, a widget or the footer (attributes: text, class).', 'spargo-cookie' ); ?></li>
			</ul>
			<h2><?php esc_html_e( 'Other plugins', 'spargo-cookie' ); ?></h2>
			<p>
				<?php
				if ( Spargo_Consent_WP_Consent_API::is_available() ) {
					esc_html_e( 'WP Consent API detected: every choice made in the banner is passed to the plugins that support it (WooCommerce, Site Kit, Burst, PixelYourSite…).', 'spargo-cookie' );
				} else {
					printf(
						/* translators: %s: link to the WP Consent API plugin */
						esc_html__( 'If you install the free %s, every choice made in the banner is passed to the plugins that support it (WooCommerce, Site Kit, Burst, PixelYourSite…).', 'spargo-cookie' ),
						'<a href="https://wordpress.org/plugins/wp-consent-api/" target="_blank" rel="noopener">WP Consent API</a>'
					);
				}
				?>
			</p>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<p><?php esc_html_e( 'WooCommerce is active: its order-attribution cookies (sbjs_*) wait for marketing consent too, with no other plugin needed.', 'spargo-cookie' ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Whatever the plugin, the banner blocks the known trackers by itself: scripts, iframes (YouTube, maps), pixels and cookies wait for the choice, on every page, with no configuration.', 'spargo-cookie' ); ?></p>
		<?php
	}

	/**
	 * The status box.
	 *
	 * @param bool $short One line while everything works: the full box is in the settings tab.
	 */
	private static function render_status( $short = false ) {
		$status = Spargo_Consent_Status::get();
		if ( $short && 'ok' === $status['state'] ) {
			echo '<p class="spargo-cookie-status"><i aria-hidden="true"></i>' . esc_html__( 'Connected: the banner is on every public page of the site.', 'spargo-cookie' ) . '</p>';
			return;
		}
		$key     = esc_html( $status['key'] );
		$app     = '<a href="' . esc_url( self::app_link() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Spargo → Cookies and privacy', 'spargo-cookie' ) . '</a>';
		$buttons = '';
		switch ( $status['state'] ) {
			case 'ok':
				$class = 'notice-success';
				// Escaped before the key goes in: the sentence names <head>, and as a bare
				// tag it was stripped on the way out ("as the first tag of .").
				$text = sprintf(
					/* translators: %s: site key */
					esc_html__( 'Connected: Spargo knows this site (key %s). The banner is served on every public page, as the first tag of <head>.', 'spargo-cookie' ),
					'<code>' . $key . '</code>'
				);
				break;
			case 'suspended':
				// The key is right and the banner is OFF: red, never the green of "Connected".
				$class = 'notice-error';
				if ( isset( $status['used'], $status['max'], $status['resets'] ) ) {
					$restart = strtotime( $status['resets'] . 'T00:00:00Z' );
					$text    = sprintf(
						/* translators: 1: visits used, 2: visits included, 3: date the count starts again, 4: link to the Spargo app */
						esc_html__( 'Free plan used up: %1$s of %2$s visits this month. On your pages NO banner is shown and NOTHING is blocked. The count starts again on %3$s; to turn the banner back on now, move to a paid plan in %4$s.', 'spargo-cookie' ),
						esc_html( number_format_i18n( (int) $status['used'] ) ),
						esc_html( number_format_i18n( (int) $status['max'] ) ),
						esc_html( false === $restart ? $status['resets'] : wp_date( get_option( 'date_format' ), $restart, new DateTimeZone( 'UTC' ) ) ),
						$app
					);
				} else {
					$text = sprintf(
						/* translators: %s: link to the Spargo app */
						esc_html__( 'Free plan used up for this month: on your pages NO banner is shown and NOTHING is blocked. The count starts again on the 1st of next month; to turn the banner back on now, move to a paid plan in %s.', 'spargo-cookie' ),
						$app
					);
				}
				break;
			case 'unknown':
				$class = 'notice-error';
				$text  = sprintf(
					/* translators: 1: site key, 2: link to the Spargo app */
					__( 'Spargo does not know the key %1$s: on your pages NO banner is shown and NOTHING is blocked. Create the site in %2$s, or fix the key in the Settings tab.', 'spargo-cookie' ),
					'<code>' . $key . '</code>',
					$app
				);
				break;
			case 'error':
				$class = 'notice-warning';
				$text  = sprintf(
					/* translators: %s: error message */
					__( 'Could not reach Spargo from this server (%s). This check runs from your hosting; the visitors\' browsers load the banner directly from Spargo, so it may well be working — check again in a minute.', 'spargo-cookie' ),
					esc_html( $status['message'] )
				);
				break;
			default:
				// No key yet: the first thing a new user needs is the account, so it comes
				// first and as a button — the key is what the account gives them. Both
				// buttons go through Spargo_Consent_Connect and come back with the key.
				$class   = 'notice-info';
				$text    = esc_html__( 'Not configured yet. Spargo Cookie works through a Spargo account: that is where your site gets its key, its consent register and its cookie scan.', 'spargo-cookie' )
					. ' ' . esc_html( self::free_plan_line() );
				$buttons = self::signup_link( 'button button-primary' )
					. ' <a class="button button-secondary" href="' . esc_url( Spargo_Consent_Connect::start_url( 'signin' ) ) . '">' . esc_html__( 'I already have an account', 'spargo-cookie' ) . '</a>'
					. ' <span class="description">' . esc_html__( 'Spargo creates your site and brings you back here with the key already saved.', 'spargo-cookie' ) . '</span>';
		}
		echo '<div class="notice ' . esc_attr( $class ) . ' inline"><p>' . wp_kses_post( $text ) . '</p>';
		if ( '' !== $buttons ) {
			echo '<p>' . wp_kses_post( $buttons ) . '</p>';
		}
		if ( 'missing' !== $status['state'] ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=spargo_consent_recheck' ), 'spargo_consent_recheck' );
			echo '<p>';
			if ( $status['checked'] > 0 ) {
				printf(
					/* translators: %s: human time difference, e.g. "3 mins" */
					esc_html__( 'Checked %s ago.', 'spargo-cookie' ),
					esc_html( human_time_diff( $status['checked'] ) )
				);
				echo ' ';
			}
			echo '<a class="button button-secondary" href="' . esc_url( $url ) . '">' . esc_html__( 'Check again', 'spargo-cookie' ) . '</a>';
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * "Check again".
	 */
	public static function handle_recheck() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( 'spargo_consent_recheck' );
		Spargo_Consent_Status::get( true );
		wp_safe_redirect( self::page_url( array( 'tab' => 'settings', 'rechecked' => '1' ) ) );
		exit;
	}

	/**
	 * Until a site key is saved: one notice, on the Plugins screen only (Guideline 11).
	 * It goes away by itself as soon as the key is saved.
	 */
	public static function configure_notice() {
		if ( ! current_user_can( self::CAPABILITY ) || '' !== Spargo_Consent_Settings::site_key() ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a> · %s</p></div>',
			esc_html__( 'Spargo Cookie is installed but has no site key yet: the banner is not shown.', 'spargo-cookie' ),
			esc_url( self::page_url() ),
			esc_html__( 'Enter the site key', 'spargo-cookie' ),
			self::signup_link() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in signup_link().
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$settings = '<a href="' . esc_url( self::page_url( array( 'tab' => 'settings' ) ) ) . '">' . esc_html__( 'Settings', 'spargo-cookie' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}
}
