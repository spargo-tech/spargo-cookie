<?php
/**
 * "Create your free account" and "I already have an account": the site gets connected
 * to Spargo without copying a key by hand.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The button opens Spargo's account page with this site's address, its title and the
 * administrator's email already filled in. They travel after the `#` of the address,
 * a part that browsers never send to any server: Spargo's page reads it in the browser.
 * There the person chooses a password (or signs in) and accepts the terms; Spargo
 * creates the account, turns the free plan on, creates the site and sends the browser
 * back here with the site key, which is saved at once.
 *
 * Nothing is sent before the click, and the account is never created from this server:
 * the proof of consent (date, IP address, browser) has to be the person's, not the
 * hosting's — and on shared hosting hundreds of sites leave from one IP address.
 *
 * The way back is protected twice: a one-time token tied to the user who clicked
 * (30 minutes, deleted the first time it is read) and a WordPress nonce in the return
 * address. Without them anybody could make this site save a key of their choosing.
 * The site key itself is public — every visitor's browser loads `cmp.js?site=<key>` —
 * so no secret travels in the return address.
 *
 * The management key (1.3.3). When the site has none yet, Spargo also generates one
 * and sends it after the `#` of the return address: browsers keep that part through
 * the redirect to the settings page and never send it to any server, so the secret
 * stays out of every access log. The settings page reads it, removes it from the
 * address at once and hands it to WordPress, which saves it only within ten minutes
 * of a connection that went through, and only after Spargo has accepted it for this
 * site. Without it the plugin works as before; the appearance section stays closed.
 *
 * The paid plan (1.8.0). The same way out, with the plan (`compra`) and the site key
 * (`chiave`): Spargo checks that the site belongs to the account that signs in BEFORE the
 * payment, and afterwards brings the browser back to the Summary tab. Nothing about the
 * payment travels through this site.
 *
 * The parameter names are a contract with Spargo's page (`apps/web/src/lib/collega-wordpress.ts`
 * in the Spargo repository): a test there reads both files and fails if they drift apart.
 */
final class Spargo_Consent_Connect {

	const ACTION       = 'spargo_consent_connect';
	const RETURN_NONCE = 'spargo_consent_connect_return';
	const STATE_PREFIX = 'spargo_consent_connect_';
	/** Same lifetime as on Spargo's side (`DURATA_PASSAGGIO_MS`): 30 minutes. */
	const STATE_TTL    = 1800;
	const RETURN_STATE = 'spargo_stato';
	const RETURN_KEY   = 'spargo_chiave';
	/** After the `#` of the return address: the management key (1.3.3). */
	const RETURN_MANAGE = 'spargo_gestione';
	/** AJAX action and nonce that save it. */
	const MANAGE_ACTION = 'spargo_consent_gestione';
	/** Per-user flag: a connection just went through, a management key may follow. */
	const MANAGE_WAIT_PREFIX = 'spargo_consent_gestione_attesa_';
	/** Query argument of the settings page that says how the connection went. */
	const RESULT_PARAM = 'spargo_collegato';

	/**
	 * Hooks (admin only).
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_start' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_return' ) );
		add_action( 'wp_ajax_' . self::MANAGE_ACTION, array( __CLASS__, 'handle_manage_key' ) );
		add_action( 'admin_footer-' . Spargo_Consent_Admin::HOOK, array( __CLASS__, 'print_manage_key_js' ) );
	}

	/**
	 * Origin of the Spargo app, without trailing slash.
	 *
	 * @return string
	 */
	public static function app_url() {
		$base = defined( 'SPARGO_CONSENT_APP_URL' ) ? SPARGO_CONSENT_APP_URL : SPARGO_CONSENT_DEFAULT_APP_URL;
		/**
		 * Filters the origin of the Spargo app (staging/dev).
		 *
		 * @param string $base Origin, e.g. https://app.spargosuite.com
		 */
		$base = apply_filters( 'spargo_consent_app_url', $base );
		$base = esc_url_raw( (string) $base, array( 'https', 'http' ) );
		return untrailingslashit( $base );
	}

	/**
	 * Where the two buttons point: this site first (admin-post.php), which creates the
	 * one-time token and then sends the browser to Spargo.
	 *
	 * @param string $mode 'create' (no account yet) or 'signin' (an account exists).
	 * @return string URL, escaped for HTML by wp_nonce_url().
	 */
	public static function start_url( $mode = 'create' ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'mode'   => 'signin' === $mode ? 'signin' : 'create',
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * The address behind the buttons that open the paid plan for this site.
	 *
	 * @param string $sku Plan, as Spargo names it.
	 * @return string URL, escaped for HTML by wp_nonce_url().
	 */
	public static function upgrade_url( $sku ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'mode'   => 'signin',
					'plan'   => $sku,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * The button was clicked: token, then off to Spargo.
	 */
	public static function handle_start() {
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( self::ACTION );

		$state = wp_generate_password( 32, false );
		set_transient( self::STATE_PREFIX . get_current_user_id(), $state, self::STATE_TTL );

		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'create';
		$user = wp_get_current_user();
		// Not wp_nonce_url(): it escapes the ampersands for HTML, and this address is data.
		$return = add_query_arg(
			array(
				'page'     => Spargo_Consent_Admin::PAGE,
				'_wpnonce' => wp_create_nonce( self::RETURN_NONCE ),
			),
			admin_url( 'admin.php' )
		);
		$plan = isset( $_GET['plan'] ) ? sanitize_key( wp_unslash( $_GET['plan'] ) ) : '';
		if ( 1 !== preg_match( Spargo_Consent_Summary::SKU_PATTERN, $plan ) ) {
			$plan = '';
		} else {
			// After the payment: ask Spargo again, so the page shows the new plan at once.
			$return = add_query_arg(
				array(
					'action'   => Spargo_Consent_Summary::REFRESH_ACTION,
					'_wpnonce' => wp_create_nonce( Spargo_Consent_Summary::REFRESH_ACTION ),
				),
				admin_url( 'admin-post.php' )
			);
		}
		$data = array(
			'da'      => 'wordpress',
			'sito'    => home_url( '/' ),
			'nome'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'email'   => $user->user_email,
			'ritorno' => $return,
			'stato'   => $state,
			'modo'    => 'signin' === $mode ? 'accedi' : 'crea',
			'compra'  => $plan,
			'chiave'  => '' === $plan ? '' : Spargo_Consent_Settings::site_key(),
		);

		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_app_host' ) );
		wp_safe_redirect( self::app_url() . '/attiva-gratis#' . http_build_query( $data, '', '&', PHP_QUERY_RFC3986 ) );
		exit;
	}

	/**
	 * Lets wp_safe_redirect() leave for the Spargo app, and only for it.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allow_app_host( $hosts ) {
		$host = wp_parse_url( self::app_url(), PHP_URL_HOST );
		if ( is_string( $host ) && '' !== $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * Back from Spargo with the site key: check, save, and clean the address.
	 */
	public static function handle_return() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce is verified in accept().
		if ( ! isset( $_GET['page'], $_GET[ self::RETURN_STATE ] ) || Spargo_Consent_Admin::PAGE !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) ) {
			return;
		}
		$result = self::accept(
			isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '',
			sanitize_text_field( wp_unslash( $_GET[ self::RETURN_STATE ] ) ),
			isset( $_GET[ self::RETURN_KEY ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::RETURN_KEY ] ) ) : ''
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => Spargo_Consent_Admin::PAGE,
					self::RESULT_PARAM => $result,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * The checks of the way back, apart from the request so they can be tested.
	 *
	 * @param string $nonce WordPress nonce of the return address.
	 * @param string $state One-time token sent back by Spargo.
	 * @param string $key   Site key sent back by Spargo.
	 * @return string 'ok', 'expired' (token or nonce missing, used or wrong) or 'invalid_key'.
	 */
	public static function accept( $nonce, $state, $key ) {
		$transient = self::STATE_PREFIX . get_current_user_id();
		$expected  = get_transient( $transient );
		// Spent the first time it is read, whatever happens next.
		delete_transient( $transient );
		if ( ! wp_verify_nonce( $nonce, self::RETURN_NONCE ) ) {
			return 'expired';
		}
		if ( ! is_string( $expected ) || '' === $expected || ! hash_equals( $expected, (string) $state ) ) {
			return 'expired';
		}
		$key = strtolower( trim( (string) $key ) );
		if ( ! Spargo_Consent_Settings::is_valid_site_key( $key ) ) {
			return 'invalid_key';
		}
		Spargo_Consent_Settings::save_site_key( $key );
		set_transient( self::MANAGE_WAIT_PREFIX . get_current_user_id(), 1, 10 * MINUTE_IN_SECONDS );
		return 'ok';
	}

	/**
	 * The lines that pick the management key from after the `#` of the address.
	 *
	 * @return string
	 */
	public static function manage_key_js() {
		return '(function(){var h=String(location.hash||"").replace(/^#/,"");if(!h){return;}'
			. 'var m=/(?:^|&)' . self::RETURN_MANAGE . '=([^&]+)/.exec(h);if(!m){return;}'
			// Out of the address (and of the history) before anything else.
			. 'try{history.replaceState(null,"",location.pathname+location.search);}catch(e){}'
			. 'var b=new URLSearchParams();b.set("action",' . wp_json_encode( self::MANAGE_ACTION ) . ');'
			. 'b.set("_ajax_nonce",' . wp_json_encode( wp_create_nonce( self::MANAGE_ACTION ) ) . ');'
			. 'b.set("key",decodeURIComponent(m[1]));'
			. 'fetch(window.ajaxurl,{method:"POST",credentials:"same-origin",body:b})'
			. '.then(function(r){return r.json();}).then(function(j){if(j&&j.success){location.reload();}})["catch"](function(){});'
			. '})();';
	}

	/**
	 * Prints them on the settings page, only right after a connection.
	 */
	public static function print_manage_key_js() {
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) || ! get_transient( self::MANAGE_WAIT_PREFIX . get_current_user_id() ) ) {
			return;
		}
		wp_print_inline_script_tag( self::manage_key_js(), array( 'id' => 'spargo-consent-gestione' ) );
	}

	/**
	 * AJAX: saves the management key that came back with the connection.
	 */
	public static function handle_manage_key() {
		check_ajax_referer( self::MANAGE_ACTION );
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$wait = self::MANAGE_WAIT_PREFIX . get_current_user_id();
		if ( ! get_transient( $wait ) ) {
			wp_send_json_error( 'expired', 400 );
		}
		delete_transient( $wait );
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		if ( ! Spargo_Consent_Appearance::is_valid_manage_key( $key ) || ! Spargo_Consent_Appearance::key_works( $key ) ) {
			wp_send_json_error( 'invalid', 400 );
		}
		Spargo_Consent_Settings::save_manage_key( $key );
		wp_send_json_success();
	}

	/**
	 * The message at the top of the settings page after the way back.
	 */
	public static function result_notice() {
		$result = isset( $_GET[ self::RESULT_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::RESULT_PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		switch ( $result ) {
			case 'ok':
				$class = 'notice-success';
				$text  = __( 'Done: your site is connected to Spargo and its key is saved.', 'spargo-cookie' );
				break;
			case 'expired':
				$class = 'notice-error';
				$text  = __( 'The connection with Spargo did not complete: the link lasts 30 minutes and works once. Click the button again.', 'spargo-cookie' );
				break;
			case 'invalid_key':
				$class = 'notice-error';
				$text  = __( 'Spargo sent back a site key that is not valid. Click the button again, or paste the key below.', 'spargo-cookie' );
				break;
			default:
				return;
		}
		echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
	}
}
