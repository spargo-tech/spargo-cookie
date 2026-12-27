<?php
/**
 * Banner appearance, edited from WordPress.
 *
 * Logo, colours, font, position and corners of the banner can be changed from
 * the Spargo Cookie page, without opening the Spargo app. WordPress does not
 * keep a copy of the theme: it reads it from Spargo, shows it, and sends the
 * changes back with the site's *management key* — a secret generated on the
 * site card in Spargo, distinct from the public site key. Only the theme goes
 * through this door; texts, categories and blocking rules stay in the app,
 * where a person reviews them.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to `GET/PUT /public/consent/sites/{site_key}/theme` on the Spargo API.
 */
final class Spargo_Consent_Appearance {

	/** Cached theme (5 minutes), invalidated on every save. */
	const TRANSIENT = 'spargo_consent_theme';

	/** Management keys look like this; anything else is never sent anywhere. */
	const MANAGE_KEY_PATTERN = '/^sck_[A-Za-z0-9_-]{20,120}$/';

	const POSITIONS = array( 'bottom', 'center', 'bottom-left', 'bottom-right' );
	const RADII     = array( 'square', 'soft', 'round' );
	const FONTS     = array( 'system', 'inherit', 'serif' );

	/**
	 * Origin of the Spargo API (where the management calls go), without trailing slash.
	 *
	 * @return string
	 */
	public static function api_url() {
		$base = defined( 'SPARGO_CONSENT_API_URL' ) ? SPARGO_CONSENT_API_URL : SPARGO_CONSENT_DEFAULT_API_URL;
		/**
		 * Filters the origin of the Spargo API (staging/dev).
		 *
		 * @param string $base Origin, e.g. https://api.spargosuite.com
		 */
		$base = apply_filters( 'spargo_consent_api_url', $base );
		$base = esc_url_raw( (string) $base, array( 'https', 'http' ) );
		return untrailingslashit( $base );
	}

	/**
	 * Whether a string is a well-formed management key.
	 *
	 * @param mixed $key Candidate.
	 * @return bool
	 */
	public static function is_valid_manage_key( $key ) {
		return is_string( $key ) && 1 === preg_match( self::MANAGE_KEY_PATTERN, $key );
	}

	/**
	 * Whether Spargo accepts this management key for this site (1.3.3): the theme of
	 * the site answers 200 only to the right key.
	 *
	 * @param string $key Candidate management key.
	 * @return bool
	 */
	public static function key_works( $key ) {
		$site = Spargo_Consent_Settings::site_key();
		if ( '' === $site || '' === self::api_url() || ! self::is_valid_manage_key( $key ) ) {
			return false;
		}
		$response = wp_remote_get(
			self::api_url() . '/public/consent/sites/' . rawurlencode( $site ) . '/theme',
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Bearer ' . $key,
					'Accept'        => 'application/json',
				),
			)
		);
		return ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
	}

	/**
	 * The configured management key, or '' when missing/invalid.
	 *
	 * @return string
	 */
	public static function manage_key() {
		$key = Spargo_Consent_Settings::get()['manage_key'];
		return self::is_valid_manage_key( $key ) ? $key : '';
	}

	/**
	 * The endpoint for this site, or '' when site key or management key are missing.
	 *
	 * @return string
	 */
	private static function endpoint() {
		$site = Spargo_Consent_Settings::site_key();
		if ( '' === $site || '' === self::manage_key() || '' === self::api_url() ) {
			return '';
		}
		return self::api_url() . '/public/consent/sites/' . rawurlencode( $site ) . '/theme';
	}

	/**
	 * Request headers: the management key as Bearer, and who we are.
	 *
	 * @return array<string, string>
	 */
	private static function headers() {
		return array(
			'Authorization' => 'Bearer ' . self::manage_key(),
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		);
	}

	/**
	 * Turns an HTTP answer into a verdict.
	 *
	 * @param array|WP_Error $response From wp_remote_*.
	 * @return array{state: string, theme: array<string, mixed>|null, message: string, version: int}
	 */
	private static function verdict( $response ) {
		if ( is_wp_error( $response ) ) {
			return array( 'state' => 'error', 'theme' => null, 'message' => $response->get_error_message(), 'version' => 0 );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 401 === $code ) {
			return array( 'state' => 'unauthorized', 'theme' => null, 'message' => '', 'version' => 0 );
		}
		if ( 200 !== $code || ! is_array( $body ) || ! isset( $body['theme'] ) || ! is_array( $body['theme'] ) ) {
			$detail = is_array( $body ) && isset( $body['error'] ) ? (string) $body['error'] : '';
			return array(
				'state'   => 'error',
				'theme'   => null,
				/* translators: 1: HTTP status code, 2: error code from the API (may be empty) */
				'message' => trim( sprintf( __( 'The Spargo server answered HTTP %1$d %2$s', 'spargo-cookie' ), $code, $detail ) ),
				'version' => 0,
			);
		}
		return array(
			'state'   => 'ok',
			'theme'   => $body['theme'],
			'message' => '',
			'version' => isset( $body['configVersion'] ) ? (int) $body['configVersion'] : 0,
		);
	}

	/**
	 * The theme in force on Spargo (cached 5 minutes).
	 *
	 * @param bool $force Ignore the cache.
	 * @return array{state: string, theme: array<string, mixed>|null, message: string, version: int}
	 */
	public static function get( $force = false ) {
		$endpoint = self::endpoint();
		if ( '' === $endpoint ) {
			return array( 'state' => 'missing', 'theme' => null, 'message' => '', 'version' => 0 );
		}
		$cached = get_transient( self::TRANSIENT );
		if ( ! $force && is_array( $cached ) && isset( $cached['endpoint'] ) && $cached['endpoint'] === $endpoint ) {
			unset( $cached['endpoint'] );
			return $cached;
		}
		$out = self::verdict(
			wp_remote_get(
				$endpoint,
				array(
					'timeout'    => 10,
					'headers'    => self::headers(),
					'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
				)
			)
		);
		if ( 'ok' === $out['state'] ) {
			set_transient( self::TRANSIENT, $out + array( 'endpoint' => $endpoint ), 5 * MINUTE_IN_SECONDS );
		}
		return $out;
	}

	/**
	 * Sends a theme patch to Spargo.
	 *
	 * @param array<string, mixed> $patch Already sanitized (see sanitize_patch).
	 * @return array{state: string, theme: array<string, mixed>|null, message: string, version: int}
	 */
	public static function save( array $patch ) {
		$endpoint = self::endpoint();
		if ( '' === $endpoint ) {
			return array( 'state' => 'missing', 'theme' => null, 'message' => '', 'version' => 0 );
		}
		$out = self::verdict(
			wp_remote_request(
				$endpoint,
				array(
					'method'     => 'PUT',
					'timeout'    => 15,
					'headers'    => self::headers(),
					'body'       => wp_json_encode( $patch ),
					'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
				)
			)
		);
		if ( 'ok' === $out['state'] ) {
			set_transient( self::TRANSIENT, $out + array( 'endpoint' => $endpoint ), 5 * MINUTE_IN_SECONDS );
		} else {
			delete_transient( self::TRANSIENT );
		}
		return $out;
	}

	/**
	 * Form values → the patch the API accepts. Anything not understood is dropped,
	 * so a wrong value never reaches Spargo (the API would reject the whole request).
	 *
	 * @param array<string, mixed> $in Raw POST values.
	 * @return array<string, mixed>
	 */
	public static function sanitize_patch( array $in ) {
		$patch = array();
		// Only scalars: a nested array in POST is not a value, it is noise.
		foreach ( $in as $k => $v ) {
			if ( ! is_scalar( $v ) ) {
				unset( $in[ $k ] );
			}
		}

		$accent = self::hex( isset( $in['accent'] ) ? $in['accent'] : '' );
		if ( '' !== $accent ) {
			$patch['accentColor'] = $accent;
		}

		$bg_mode = isset( $in['bg_mode'] ) ? sanitize_key( (string) $in['bg_mode'] ) : 'light';
		if ( 'custom' === $bg_mode ) {
			$bg = self::hex( isset( $in['bg_color'] ) ? $in['bg_color'] : '' );
			if ( '' !== $bg ) {
				$patch['background'] = $bg;
			}
		} elseif ( in_array( $bg_mode, array( 'light', 'dark' ), true ) ) {
			$patch['background'] = $bg_mode;
		}

		$text_mode = isset( $in['text_mode'] ) ? sanitize_key( (string) $in['text_mode'] ) : 'auto';
		if ( 'custom' === $text_mode ) {
			$tc = self::hex( isset( $in['text_color'] ) ? $in['text_color'] : '' );
			if ( '' !== $tc ) {
				$patch['textColor'] = $tc;
			}
		} else {
			$patch['textColor'] = null;
		}

		$position = isset( $in['position'] ) ? sanitize_key( (string) $in['position'] ) : '';
		if ( in_array( $position, self::POSITIONS, true ) ) {
			$patch['position'] = $position;
		}
		$radius = isset( $in['radius'] ) ? sanitize_key( (string) $in['radius'] ) : '';
		if ( in_array( $radius, self::RADII, true ) ) {
			$patch['radius'] = $radius;
		}
		$font = isset( $in['font'] ) ? sanitize_key( (string) $in['font'] ) : '';
		if ( in_array( $font, self::FONTS, true ) ) {
			$patch['font'] = $font;
		}

		$logo = isset( $in['logo'] ) ? esc_url_raw( trim( (string) $in['logo'] ), array( 'https', 'http' ) ) : '';
		$patch['logoUrl'] = '' === $logo ? '' : $logo;

		return $patch;
	}

	/**
	 * A #rrggbb colour, or ''.
	 *
	 * @param mixed $v Candidate.
	 * @return string
	 */
	private static function hex( $v ) {
		$v = strtolower( trim( (string) $v ) );
		return 1 === preg_match( '/^#[0-9a-f]{6}$/', $v ) ? $v : '';
	}

	// ─── Admin ───────────────────────────────────────────────────────────────

	/**
	 * Colour picker and media library, only on our settings page.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( Spargo_Consent_Admin::HOOK !== $hook || '' === self::manage_key() ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_media();
		$js = <<<'JS'
jQuery(function ($) {
	$('.spargo-consent-color').wpColorPicker();
	function toggle(radioName, targetSel) {
		var mode = $('input[name="' + radioName + '"]:checked').val();
		$(targetSel).toggle(mode === 'custom');
	}
	$('input[name="bg_mode"]').on('change', function () { toggle('bg_mode', '#spargo-consent-bg-custom'); });
	$('input[name="text_mode"]').on('change', function () { toggle('text_mode', '#spargo-consent-text-custom'); });
	toggle('bg_mode', '#spargo-consent-bg-custom');
	toggle('text_mode', '#spargo-consent-text-custom');
	var frame;
	$('#spargo-consent-logo-pick').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: $(this).data('title'), library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				$('#spargo-consent-logo').val(att.url).trigger('change');
			});
		}
		frame.open();
	});
	$('#spargo-consent-logo-clear').on('click', function (e) {
		e.preventDefault();
		$('#spargo-consent-logo').val('').trigger('change');
	});
	$('#spargo-consent-logo').on('change keyup', function () {
		var url = $(this).val();
		var img = $('#spargo-consent-logo-preview');
		if (url) { img.attr('src', url).show(); } else { img.hide(); }
	});
});
JS;
		wp_add_inline_script( 'wp-color-picker', $js );
	}

	/**
	 * The "Banner appearance" block on the settings page.
	 */
	public static function render_section() {
		if ( '' === Spargo_Consent_Settings::site_key() ) {
			return;
		}
		echo '<h2>' . esc_html__( 'Banner appearance', 'spargo-cookie' ) . '</h2>';
		if ( '' === self::manage_key() ) {
			echo '<p>' . esc_html__( 'Logo, colours, font and position can be changed from here. To do so, paste the management key of this site in the Settings tab. You generate it in Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Settings» → «WordPress key»).', 'spargo-cookie' ) . '</p>';
			return;
		}
		$saved = isset( $_GET['theme'] ) ? sanitize_key( (string) $_GET['theme'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( 'saved' === $saved ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved: the banner on your site uses the new appearance from now on.', 'spargo-cookie' ) . '</p></div>';
		}
		$state = self::get();
		if ( 'unauthorized' === $state['state'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Spargo does not accept this management key: it may have been regenerated or revoked in Spargo. Generate a new one in Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Settings» → «WordPress key») and paste it in the Settings tab.', 'spargo-cookie' ) . '</p></div>';
			return;
		}
		if ( 'ok' !== $state['state'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html(
				sprintf(
					/* translators: %s: error message */
					__( 'Could not read the banner appearance from Spargo (%s). Try again in a minute.', 'spargo-cookie' ),
					$state['message']
				)
			) . '</p></div>';
			return;
		}
		$theme = $state['theme'];
		$bg    = isset( $theme['background'] ) ? (string) $theme['background'] : 'light';
		$bg_m  = in_array( $bg, array( 'light', 'dark' ), true ) ? $bg : 'custom';
		$tc    = isset( $theme['textColor'] ) && is_string( $theme['textColor'] ) ? $theme['textColor'] : '';
		$logo  = isset( $theme['logoUrl'] ) && is_string( $theme['logoUrl'] ) ? $theme['logoUrl'] : '';
		?>
		<p><?php esc_html_e( 'What you set here is saved on Spargo and applies to the banner right away, on every page. Texts, categories and blocking rules are edited in Spargo, at step 4 «Cookies and banner» of your site.', 'spargo-cookie' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="spargo_consent_save_theme">
			<?php wp_nonce_field( 'spargo_consent_save_theme' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="spargo-consent-logo"><?php esc_html_e( 'Logo', 'spargo-cookie' ); ?></label></th>
					<td>
						<img id="spargo-consent-logo-preview" src="<?php echo esc_url( $logo ); ?>" alt="" style="max-height:40px;max-width:160px;display:<?php echo '' === $logo ? 'none' : 'inline-block'; ?>;vertical-align:middle;margin-right:8px;border:1px solid #dcdcde;padding:2px;background:#fff">
						<input type="url" id="spargo-consent-logo" name="logo" value="<?php echo esc_attr( $logo ); ?>" class="regular-text code" placeholder="https://">
						<button type="button" class="button" id="spargo-consent-logo-pick" data-title="<?php esc_attr_e( 'Choose the banner logo', 'spargo-cookie' ); ?>"><?php esc_html_e( 'Choose from the media library', 'spargo-cookie' ); ?></button>
						<button type="button" class="button-link" id="spargo-consent-logo-clear"><?php esc_html_e( 'Remove', 'spargo-cookie' ); ?></button>
						<p class="description"><?php esc_html_e( 'Optional. A small image (PNG, JPG, WebP or SVG) already in your media library, or any image URL.', 'spargo-cookie' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spargo-consent-accent"><?php esc_html_e( 'Button colour', 'spargo-cookie' ); ?></label></th>
					<td><input type="text" id="spargo-consent-accent" name="accent" value="<?php echo esc_attr( isset( $theme['accentColor'] ) ? $theme['accentColor'] : '#ff6b2b' ); ?>" class="spargo-consent-color" data-default-color="#ff6b2b"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Background', 'spargo-cookie' ); ?></th>
					<td>
						<fieldset>
							<label><input type="radio" name="bg_mode" value="light" <?php checked( 'light', $bg_m ); ?>> <?php esc_html_e( 'Light', 'spargo-cookie' ); ?></label><br>
							<label><input type="radio" name="bg_mode" value="dark" <?php checked( 'dark', $bg_m ); ?>> <?php esc_html_e( 'Dark', 'spargo-cookie' ); ?></label><br>
							<label><input type="radio" name="bg_mode" value="custom" <?php checked( 'custom', $bg_m ); ?>> <?php esc_html_e( 'Your colour', 'spargo-cookie' ); ?></label>
							<div id="spargo-consent-bg-custom" style="margin-top:6px"><input type="text" name="bg_color" value="<?php echo esc_attr( 'custom' === $bg_m ? $bg : '#111827' ); ?>" class="spargo-consent-color" data-default-color="#111827"></div>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Text colour', 'spargo-cookie' ); ?></th>
					<td>
						<fieldset>
							<label><input type="radio" name="text_mode" value="auto" <?php checked( '', $tc ); ?>> <?php esc_html_e( 'Automatic (the colour that reads best on the background)', 'spargo-cookie' ); ?></label><br>
							<label><input type="radio" name="text_mode" value="custom" <?php checked( true, '' !== $tc ); ?>> <?php esc_html_e( 'Your colour', 'spargo-cookie' ); ?></label>
							<div id="spargo-consent-text-custom" style="margin-top:6px"><input type="text" name="text_color" value="<?php echo esc_attr( '' !== $tc ? $tc : '#111827' ); ?>" class="spargo-consent-color" data-default-color="#111827"></div>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spargo-consent-position"><?php esc_html_e( 'Position', 'spargo-cookie' ); ?></label></th>
					<td>
						<select id="spargo-consent-position" name="position">
							<?php
							$labels = array(
								'bottom'       => __( 'Bottom', 'spargo-cookie' ),
								'center'       => __( 'Centre', 'spargo-cookie' ),
								'bottom-left'  => __( 'Bottom left', 'spargo-cookie' ),
								'bottom-right' => __( 'Bottom right', 'spargo-cookie' ),
							);
							foreach ( $labels as $value => $label ) {
								printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $value, isset( $theme['position'] ) ? $theme['position'] : 'bottom', false ), esc_html( $label ) );
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spargo-consent-radius"><?php esc_html_e( 'Corners', 'spargo-cookie' ); ?></label></th>
					<td>
						<select id="spargo-consent-radius" name="radius">
							<?php
							$labels = array(
								'square' => __( 'Square', 'spargo-cookie' ),
								'soft'   => __( 'Soft', 'spargo-cookie' ),
								'round'  => __( 'Round', 'spargo-cookie' ),
							);
							foreach ( $labels as $value => $label ) {
								printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $value, isset( $theme['radius'] ) ? $theme['radius'] : 'soft', false ), esc_html( $label ) );
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spargo-consent-font"><?php esc_html_e( 'Font', 'spargo-cookie' ); ?></label></th>
					<td>
						<select id="spargo-consent-font" name="font">
							<?php
							$labels = array(
								'system'  => __( 'System', 'spargo-cookie' ),
								'inherit' => __( 'Same as the site', 'spargo-cookie' ),
								'serif'   => __( 'Serif', 'spargo-cookie' ),
							);
							foreach ( $labels as $value => $label ) {
								printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $value, isset( $theme['font'] ) ? $theme['font'] : 'system', false ), esc_html( $label ) );
							}
							?>
						</select>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save appearance', 'spargo-cookie' ) ); ?>
		</form>
		<?php
	}

	/**
	 * "Save appearance" → PUT to Spargo → back to the page with the verdict.
	 */
	public static function handle_save() {
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( 'spargo_consent_save_theme' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified just above; values sanitized in sanitize_patch().
		$patch = self::sanitize_patch( wp_unslash( $_POST ) );
		$out   = self::save( $patch );
		$args  = array(
			'page' => Spargo_Consent_Admin::PAGE,
			'tab'  => 'appearance',
		);
		if ( 'ok' === $out['state'] ) {
			$args['theme'] = 'saved';
		} else {
			set_transient( 'spargo_consent_theme_error', $out, MINUTE_IN_SECONDS );
			$args['theme'] = 'error';
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * The error of the last failed save, shown once.
	 */
	public static function error_notice() {
		if ( ! isset( $_GET['page'], $_GET['theme'] ) || Spargo_Consent_Admin::PAGE !== $_GET['page'] || 'error' !== $_GET['theme'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			return;
		}
		$out = get_transient( 'spargo_consent_theme_error' );
		delete_transient( 'spargo_consent_theme_error' );
		if ( ! is_array( $out ) ) {
			return;
		}
		if ( 'unauthorized' === $out['state'] ) {
			$text = __( 'Not saved: Spargo does not accept this management key. Generate a new one in Spargo (your site, step 4 «Cookies and banner», «Settings» → «WordPress key») and paste it in the settings.', 'spargo-cookie' );
		} else {
			/* translators: %s: error message */
			$text = sprintf( __( 'Not saved: %s', 'spargo-cookie' ), $out['message'] );
		}
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
	}
}
