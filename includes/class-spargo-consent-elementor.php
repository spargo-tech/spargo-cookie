<?php
/**
 * Elementor Pro forms: the «Spargo» action after submit (1.6.0).
 *
 * Spargo already records the consents given in the forms of a site from the
 * visitor's browser (the banner's `moduli.js`). With Elementor Pro the same proof
 * can leave from the server, after Elementor has accepted the submission: no
 * adblock and no JavaScript in between. The site owner adds «Spargo» to the
 * form's «Actions After Submit»; at every successful submission this class sends
 * Spargo who (the email, or the phone when there is no email), the exact text of
 * each acceptance checkbox and whether it was ticked, the page and the form, and,
 * if the owner wants it, the contact for the Spargo CRM.
 *
 * The visitor's form never fails because of Spargo: nothing here adds an error to
 * Elementor's answer, and nothing is thrown out of the action.
 *
 * This file is always loaded and holds the rules (form key, texts, payload, call).
 * The action class itself extends a class of Elementor Pro, so it lives in
 * `class-spargo-consent-elementor-action.php` and is loaded only from Elementor
 * Pro's own hook, when that class exists.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the action and talks to `POST /public/consent/sites/{site_key}/modulo`.
 */
final class Spargo_Consent_Elementor {

	/** Name of the action in Elementor (the value saved in the form's `submit_actions`). */
	const ACTION = 'spargo';

	/** Seconds the visitor may wait for Spargo, at most, before the form answers. */
	const TIMEOUT = 5;

	/** Same limits as the Spargo register (`MAX_CASELLE`, `MAX_TESTO_CASELLA`). */
	const MAX_BOXES     = 12;
	const MAX_BOX_TEXT  = 1000;
	const MAX_KEY_PIECE = 120;

	/**
	 * Hooks the action into Elementor Pro. The hook exists only when Elementor Pro is
	 * active (3.5 or later): without it nothing else in this file ever runs.
	 */
	public static function init() {
		add_action( 'elementor_pro/forms/actions/register', array( __CLASS__, 'register_action' ) );
	}

	/**
	 * Callback of `elementor_pro/forms/actions/register`.
	 *
	 * @param object $registrar Elementor Pro's form actions registrar.
	 */
	public static function register_action( $registrar ) {
		if ( ! class_exists( '\ElementorPro\Modules\Forms\Classes\Action_Base' ) || ! is_object( $registrar ) || ! method_exists( $registrar, 'register' ) ) {
			return;
		}
		require_once SPARGO_CONSENT_DIR . 'includes/class-spargo-consent-elementor-action.php';
		$registrar->register( new Spargo_Consent_Elementor_Action() );
	}

	/**
	 * Whether this site can send anything: site key and management key are both needed.
	 *
	 * @return bool
	 */
	public static function connected() {
		return '' !== self::endpoint();
	}

	/**
	 * The endpoint for this site, or '' when site key or management key are missing.
	 *
	 * @return string
	 */
	private static function endpoint() {
		$site = Spargo_Consent_Settings::site_key();
		if ( '' === $site || '' === Spargo_Consent_Appearance::manage_key() || '' === Spargo_Consent_Appearance::api_url() ) {
			return '';
		}
		return Spargo_Consent_Appearance::api_url() . '/public/consent/sites/' . rawurlencode( $site ) . '/modulo';
	}

	/**
	 * What the action does at every successful submission. Called by the action's run(),
	 * which also catches anything thrown from here.
	 *
	 * @param object $record Elementor Pro's form record.
	 * @return bool Whether Spargo answered 2xx.
	 */
	public static function handle( $record ) {
		if ( ! self::connected() || ! is_object( $record ) || ! method_exists( $record, 'get' ) ) {
			return false;
		}
		$fields   = $record->get( 'fields' );
		$settings = $record->get( 'form_settings' );
		$settings = is_array( $settings ) ? $settings : array();
		$payload  = self::payload( is_array( $fields ) ? $fields : array(), $settings, self::request_context( $settings ) );
		return null === $payload ? false : self::send( $payload );
	}

	/**
	 * What comes from the request and not from the form's fields: the two hidden fields
	 * that identify the form, the page, the visitor's IP address and user agent.
	 *
	 * @param array<string, mixed> $settings The form's settings, as Elementor resolved them.
	 * @return array{post_id: string, form_id: string, page: string|null, ip: string, ua: string, locale: string|null}
	 */
	private static function request_context( array $settings ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- inside Elementor Pro's form handler, after it accepted the submission; these values only identify the form and its page, and are sanitized here.
		$post_id  = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? sanitize_text_field( wp_unslash( $_POST['post_id'] ) ) : '';
		$form_id  = isset( $_POST['form_id'] ) && is_scalar( $_POST['form_id'] ) ? sanitize_text_field( wp_unslash( $_POST['form_id'] ) ) : '';
		$referrer = isset( $_POST['referrer'] ) && is_scalar( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// The two hidden fields are what the form's HTML carries, and what Spargo's scan reads:
		// Elementor copies them in the settings too, used only if the request lacks them.
		if ( '' === $post_id && isset( $settings['edit_post_id'] ) && is_scalar( $settings['edit_post_id'] ) ) {
			$post_id = (string) $settings['edit_post_id'];
		}
		if ( '' === $form_id && isset( $settings['id'] ) && is_scalar( $settings['id'] ) ) {
			$form_id = (string) $settings['id'];
		}
		if ( '' === $referrer ) {
			$referrer = esc_url_raw( (string) wp_get_raw_referer() );
		}

		$ip = '';
		if ( class_exists( '\ElementorPro\Core\Utils' ) && method_exists( '\ElementorPro\Core\Utils', 'get_client_ip' ) ) {
			// The same address Elementor shows in its own submissions.
			$ip = (string) \ElementorPro\Core\Utils::get_client_ip();
		}
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$locale = strtolower( substr( (string) get_locale(), 0, 2 ) );

		return array(
			'post_id' => $post_id,
			'form_id' => $form_id,
			'page'    => self::page_path( $referrer ),
			'ip'      => filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '',
			'ua'      => mb_substr( $ua, 0, 500 ),
			'locale'  => 1 === preg_match( '/^[a-z]{2}$/', $locale ) ? $locale : null,
		);
	}

	/**
	 * The body of the call, from the record of Elementor and the request. Pure: no
	 * WordPress state read here, so it can be tested on its own.
	 *
	 * @param array<string, array<string, mixed>> $fields   `$record->get( 'fields' )`: id => field.
	 * @param array<string, mixed>                $settings `$record->get( 'form_settings' )`.
	 * @param array<string, mixed>                $request  See request_context().
	 * @return array<string, mixed>|null Null when the form cannot be identified.
	 */
	public static function payload( array $fields, array $settings, array $request ) {
		$key = self::form_key( isset( $request['post_id'] ) ? $request['post_id'] : '', isset( $request['form_id'] ) ? $request['form_id'] : '' );
		if ( '' === $key ) {
			return null;
		}

		$email = self::valid_email( self::field_value( $fields, self::setting( $settings, 'spargo_email_field', 'email' ), 'email' ) );
		$phone = self::valid_phone( self::field_value( $fields, self::setting( $settings, 'spargo_phone_field', '' ), 'tel' ) );
		$name  = self::one_line( self::field_value( $fields, self::setting( $settings, 'spargo_name_field', 'name' ), '' ), 200 );
		// The switch is on by default: a form saved before 1.6.0 has no value, and counts as on.
		$crm = ! isset( $settings['spargo_crm'] ) || 'yes' === $settings['spargo_crm'];

		$texts = array();
		if ( isset( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) ) {
			foreach ( $settings['form_fields'] as $item ) {
				if ( is_array( $item ) && isset( $item['custom_id'], $item['acceptance_text'] ) && is_scalar( $item['custom_id'] ) ) {
					$texts[ (string) $item['custom_id'] ] = self::plain_text( $item['acceptance_text'] );
				}
			}
		}

		$boxes = array();
		foreach ( $fields as $id => $field ) {
			if ( ! is_array( $field ) || ! isset( $field['type'] ) || 'acceptance' !== $field['type'] ) {
				continue;
			}
			$field_id = isset( $field['id'] ) && is_scalar( $field['id'] ) ? (string) $field['id'] : (string) $id;
			$text     = isset( $texts[ $field_id ] ) ? $texts[ $field_id ] : '';
			if ( '' === $text && isset( $field['title'] ) ) {
				// No text next to the box: the field's label is what the visitor reads.
				$text = self::plain_text( $field['title'] );
			}
			if ( '' === $text ) {
				continue;
			}
			$boxes[] = array(
				'testo'    => $text,
				'spuntata' => self::ticked( $field ),
			);
			if ( count( $boxes ) >= self::MAX_BOXES ) {
				break;
			}
		}

		$form_name = isset( $settings['form_name'] ) ? self::one_line( $settings['form_name'], 200 ) : '';

		return array(
			'modulo'   => $key,
			'nome'     => $form_name,
			'pagina'   => isset( $request['page'] ) ? $request['page'] : null,
			'recapito' => '' !== $email ? $email : ( '' !== $phone ? $phone : null ),
			'persona'  => array(
				'nome'     => '' !== $name ? $name : null,
				'email'    => '' !== $email ? $email : null,
				'telefono' => '' !== $phone ? $phone : null,
			),
			'caselle'  => $boxes,
			'crm'      => $crm,
			'locale'   => isset( $request['locale'] ) ? $request['locale'] : null,
			'ip'       => isset( $request['ip'] ) && '' !== $request['ip'] ? $request['ip'] : null,
			'ua'       => isset( $request['ua'] ) && '' !== $request['ua'] ? $request['ua'] : null,
			'v'        => SPARGO_CONSENT_VERSION,
		);
	}

	/**
	 * Sends the proof to Spargo. Blocking, with a short timeout: the answer only matters
	 * for the debug log, never for the visitor.
	 *
	 * @param array<string, mixed> $payload See payload().
	 * @return bool Whether Spargo answered 2xx.
	 */
	public static function send( array $payload ) {
		$endpoint = self::endpoint();
		$body     = wp_json_encode( $payload );
		if ( '' === $endpoint || ! is_string( $body ) ) {
			return false;
		}
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'    => self::TIMEOUT,
				'headers'    => array(
					'Authorization' => 'Bearer ' . Spargo_Consent_Appearance::manage_key(),
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'       => $body,
				'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);
		if ( is_wp_error( $response ) ) {
			self::debug_log( $response->get_error_message() );
			return false;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code > 299 ) {
			self::debug_log( 'HTTP ' . $code );
			return false;
		}
		return true;
	}

	/**
	 * One line in the PHP error log, only with WP_DEBUG on. Never the visitor's data.
	 *
	 * @param string $message What went wrong.
	 */
	public static function debug_log( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG on, and without the visitor's data.
			error_log( 'Spargo Cookie, Elementor action: the consent was not recorded (' . $message . ').' );
		}
	}

	/**
	 * The key of an Elementor form: `elementor:<post_id>:<form_id>`, the same key Spargo's
	 * scan and the banner's script give to that form (`chiaveModulo` in Spargo's core).
	 *
	 * @param mixed $post_id Hidden field `post_id` of the form.
	 * @param mixed $form_id Hidden field `form_id` of the form (the element's id).
	 * @return string '' when there is no form id.
	 */
	public static function form_key( $post_id, $form_id ) {
		if ( ! is_scalar( $form_id ) || '' === trim( (string) $form_id ) ) {
			return '';
		}
		$post = self::key_piece( $post_id );
		return 'elementor:' . ( '' !== $post ? $post : '0' ) . ':' . self::key_piece( $form_id );
	}

	/**
	 * A piece of a form key, exactly like `pezzoChiave` in Spargo's core: lowercase, every
	 * run of characters outside [a-z0-9_-:/.#@] becomes one dash, no dash at the ends, at
	 * most 120 characters. Unicode lowercase like JavaScript's toLowerCase() when mbstring
	 * is there (the Kelvin sign becomes a "k" in both), otherwise ASCII lowercase, never
	 * the server's locale; anything that is not ASCII becomes a dash in any case.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function key_piece( $value ) {
		$s = is_scalar( $value ) ? trim( (string) $value ) : '';
		$s = function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtr( $s, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz' );
		$s = (string) preg_replace( '~[^a-z0-9_\-:/.#@]+~', '-', $s );
		$s = (string) preg_replace( '~-+~', '-', $s );
		$s = (string) preg_replace( '~^-|-$~', '', $s );
		return substr( $s, 0, self::MAX_KEY_PIECE );
	}

	/**
	 * The text a visitor reads: tags removed, entities decoded, spaces collapsed.
	 *
	 * @param mixed $html Text as saved in Elementor (may contain links).
	 * @return string
	 */
	public static function plain_text( $html ) {
		if ( ! is_scalar( $html ) ) {
			return '';
		}
		$text = wp_strip_all_tags( (string) $html );
		// Invalid UTF-8 becomes '' (WordPress's own check): Spargo stores the text as JSON.
		$text = wp_check_invalid_utf8( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$flat = preg_replace( '/[\s\x{00A0}]+/u', ' ', $text );
		return mb_substr( trim( null === $flat ? $text : $flat ), 0, self::MAX_BOX_TEXT );
	}

	/**
	 * Whether an acceptance box was ticked. A ticked box arrives as "on"; a box left
	 * empty does not arrive at all, and Elementor leaves its raw value empty.
	 *
	 * @param array<string, mixed> $field A field of the record.
	 * @return bool
	 */
	public static function ticked( array $field ) {
		$value = array_key_exists( 'raw_value', $field ) ? $field['raw_value'] : ( isset( $field['value'] ) ? $field['value'] : '' );
		if ( is_array( $value ) ) {
			$value = implode( '', array_filter( $value, 'is_scalar' ) );
		}
		$value = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );
		return '' !== $value && ! in_array( $value, array( '0', 'no', 'off', 'false' ), true );
	}

	/**
	 * An email as Spargo keeps it (`emailValida` in Spargo's core), or ''.
	 *
	 * @param string $value Candidate.
	 * @return string
	 */
	public static function valid_email( $value ) {
		$s   = strtolower( trim( (string) $value ) );
		$len = strlen( $s );
		if ( $len < 6 || $len > 254 ) {
			return '';
		}
		return 1 === preg_match( '/^[^\s@<>"]+@[^\s@<>"]+\.[a-z]{2,}$/', $s ) ? $s : '';
	}

	/**
	 * A phone as Spargo keeps it (`telefonoValido` in Spargo's core): the digits, with the
	 * leading + if there was one, 6 to 20 digits; or ''.
	 *
	 * @param string $value Candidate.
	 * @return string
	 */
	public static function valid_phone( $value ) {
		$s      = trim( (string) $value );
		$digits = (string) preg_replace( '/\D/', '', $s );
		$len    = strlen( $digits );
		if ( $len < 6 || $len > 20 ) {
			return '';
		}
		return ( 0 === strpos( $s, '+' ) ? '+' : '' ) . $digits;
	}

	/**
	 * The path of the page the form was sent from (`/contatti/`), or null.
	 *
	 * @param string $url Page address.
	 * @return string|null
	 */
	public static function page_path( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$path = is_string( $path ) && '' !== $path ? $path : '/';
		return substr( '/' === $path[0] ? $path : '/' . $path, 0, 300 );
	}

	/**
	 * A setting of the action, trimmed, or its default when missing.
	 *
	 * @param array<string, mixed> $settings Form settings.
	 * @param string               $name     Control name.
	 * @param string               $fallback Default value.
	 * @return string
	 */
	private static function setting( array $settings, $name, $fallback ) {
		if ( ! isset( $settings[ $name ] ) || ! is_scalar( $settings[ $name ] ) ) {
			return $fallback;
		}
		return trim( (string) $settings[ $name ] );
	}

	/**
	 * The value of the field with this ID; when the ID is empty or not in the form, the
	 * first field of the given type (Email, Tel), if any.
	 *
	 * @param array<string, array<string, mixed>> $fields Record fields.
	 * @param string                              $id     Field ID chosen in the action.
	 * @param string                              $type   Field type to fall back on, or ''.
	 * @return string
	 */
	private static function field_value( array $fields, $id, $type ) {
		$field = null;
		if ( '' !== $id && isset( $fields[ $id ] ) && is_array( $fields[ $id ] ) ) {
			$field = $fields[ $id ];
		} elseif ( '' !== $type ) {
			foreach ( $fields as $candidate ) {
				if ( is_array( $candidate ) && isset( $candidate['type'] ) && $type === $candidate['type'] ) {
					$field = $candidate;
					break;
				}
			}
		}
		if ( null === $field || ! isset( $field['value'] ) ) {
			return '';
		}
		$value = $field['value'];
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_filter( $value, 'is_scalar' ) );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * A short text on one line, at most $max characters.
	 *
	 * @param mixed $value Text.
	 * @param int   $max   Maximum length.
	 * @return string
	 */
	private static function one_line( $value, $max ) {
		return mb_substr( self::plain_text( $value ), 0, $max );
	}
}
