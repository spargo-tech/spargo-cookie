<?php
/**
 * Privacy policy, cookie policy and terms from Spargo LexAI, on WordPress pages (1.4.0).
 *
 * In Spargo, LexAI writes the privacy policy, the cookie policy and the terms of the
 * site from the same scan that drives the banner. When the owner presses «Publish on
 * the site» there, Spargo records which versions were approved. This class shows
 * exactly those versions — never the latest generated one, which may still be a draft
 * to review — through three shortcodes:
 *
 *   [spargo_privacy_policy]  [spargo_cookie_policy]  [spargo_terms]
 *
 * (attribute `lang`, e.g. `lang="en"`; by default the language of the site), and a
 * button on the settings page that creates the three pages and sets the WordPress
 * privacy policy page.
 *
 * The texts come from `GET /public/consent/sites/{site_key}/policies` on the Spargo
 * API, with the site's management key, and are refreshed by WP-Cron about once an
 * hour, never while a page is being built: a page never waits for Spargo. The last
 * copy that arrived is kept in an option (not a transient: an object cache may drop
 * transients, and a legal page must not go blank), so if Spargo cannot be reached
 * the pages keep the text they had.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The policies published in Spargo LexAI.
 */
final class Spargo_Consent_Policies {

	/**
	 * Same values as the CAPABILITY and PAGE of the admin class, which is loaded only in
	 * the admin: the shortcodes run on the front end too.
	 */
	const CAPABILITY    = 'manage_options';
	const SETTINGS_PAGE = 'spargo-cookie';

	/** Last copy received: key, docs, publishedAt, at, next, state. Not autoloaded. */
	const OPTION = 'spargo_consent_policies';

	/** The pages created by «Create the pages»: docType → page ID. */
	const PAGES_OPTION = 'spargo_consent_policy_pages';

	/** WP-Cron event that refreshes the copy. */
	const CRON_HOOK = 'spargo_consent_refresh_policies';

	/** After this the copy is refreshed in the background (it is shown meanwhile). */
	const FRESH_FOR = HOUR_IN_SECONDS;

	/** How long a failed refresh waits before the next attempt. */
	const RETRY_AFTER = 15 * MINUTE_IN_SECONDS;

	/** Shortcode → document. */
	const SHORTCODES = array(
		'spargo_privacy_policy' => 'privacy',
		'spargo_cookie_policy'  => 'cookie_policy',
		'spargo_terms'          => 'terms',
	);

	/**
	 * Hooks. Shortcodes and the refresh are needed everywhere (front end, WP-Cron);
	 * the two buttons only in admin-post.php.
	 */
	public static function init() {
		foreach ( array_keys( self::SHORTCODES ) as $tag ) {
			add_shortcode( $tag, array( __CLASS__, 'shortcode' ) );
		}
		add_action( self::CRON_HOOK, array( __CLASS__, 'refresh' ) );
		add_action( 'admin_post_spargo_consent_policies_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_action( 'admin_post_spargo_consent_policies_pages', array( __CLASS__, 'handle_pages' ) );
	}

	/**
	 * The page title of a document, in the language of the administrator.
	 *
	 * @param string $doc privacy | cookie_policy | terms.
	 * @return string
	 */
	public static function title( $doc ) {
		switch ( $doc ) {
			case 'privacy':
				return __( 'Privacy Policy', 'spargo-cookie' );
			case 'cookie_policy':
				return __( 'Cookie Policy', 'spargo-cookie' );
			default:
				return __( 'Terms and Conditions', 'spargo-cookie' );
		}
	}

	/**
	 * The endpoint for this site, or '' without site key or management key.
	 *
	 * @return string
	 */
	private static function endpoint() {
		$site = Spargo_Consent_Settings::site_key();
		$api  = Spargo_Consent_Appearance::api_url();
		if ( '' === $site || '' === $api || '' === Spargo_Consent_Appearance::manage_key() ) {
			return '';
		}
		return $api . '/public/consent/sites/' . rawurlencode( $site ) . '/policies';
	}

	/**
	 * The stored copy, if it belongs to the site key in use.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function stored() {
		$copy = get_option( self::OPTION );
		if ( ! is_array( $copy ) || ! isset( $copy['key'] ) || Spargo_Consent_Settings::site_key() !== $copy['key'] ) {
			return null;
		}
		return $copy;
	}

	/**
	 * Keeps only well-formed documents from the API answer.
	 *
	 * @param mixed $docs The `docs` array of the answer.
	 * @return array<int, array{docType: string, locale: string, version: int, html: string}>
	 */
	private static function clean_docs( $docs ) {
		$out = array();
		if ( ! is_array( $docs ) ) {
			return $out;
		}
		foreach ( $docs as $d ) {
			if ( ! is_array( $d ) || ! isset( $d['docType'], $d['locale'], $d['html'] ) ) {
				continue;
			}
			$type   = (string) $d['docType'];
			$locale = (string) $d['locale'];
			$html   = (string) $d['html'];
			if ( ! in_array( $type, self::SHORTCODES, true ) || 1 !== preg_match( '/^[a-z]{2}$/', $locale ) || '' === trim( $html ) ) {
				continue;
			}
			$out[] = array(
				'docType' => $type,
				'locale'  => $locale,
				'version' => isset( $d['version'] ) ? (int) $d['version'] : 0,
				'html'    => $html,
			);
		}
		return $out;
	}

	/**
	 * WP-Cron (and the two buttons): reads the published policies from Spargo. A
	 * failure keeps the copy already there and tries again later.
	 */
	public static function refresh() {
		$endpoint = self::endpoint();
		if ( '' === $endpoint ) {
			return;
		}
		$old  = self::stored();
		$copy = array(
			'key'         => Spargo_Consent_Settings::site_key(),
			'docs'        => null !== $old && isset( $old['docs'] ) && is_array( $old['docs'] ) ? $old['docs'] : array(),
			'publishedAt' => null !== $old && isset( $old['publishedAt'] ) ? (string) $old['publishedAt'] : '',
			'at'          => null !== $old && isset( $old['at'] ) ? (int) $old['at'] : 0,
			'next'        => time() + self::RETRY_AFTER,
			'state'       => 'error',
		);

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout'    => 10,
				'headers'    => array(
					'Authorization' => 'Bearer ' . Spargo_Consent_Appearance::manage_key(),
					'Accept'        => 'application/json',
				),
				'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && isset( $body['docs'] ) && is_array( $body['docs'] ) ) {
				$fresh        = self::clean_docs( $body['docs'] );
				$copy['at']   = time();
				$copy['next'] = time() + self::FRESH_FOR;
				if ( empty( $fresh ) && ! empty( $copy['docs'] ) ) {
					// Spargo has nothing published for this site any more (project deleted, address
					// changed). A legal page must not go blank: keep the last text, say so in the admin.
					$copy['state'] = 'empty';
				} else {
					$copy['docs']        = $fresh;
					$copy['publishedAt'] = isset( $body['publishedAt'] ) && is_string( $body['publishedAt'] ) ? $body['publishedAt'] : '';
					$copy['state']       = 'ok';
				}
			}
		} elseif ( 401 === $code ) {
			// The management key was regenerated or revoked: keep the texts, say so on the settings page.
			$copy['state'] = 'unauthorized';
			$copy['next']  = time() + self::FRESH_FOR;
		}
		update_option( self::OPTION, $copy, false );
	}

	/**
	 * Asks WP-Cron for a refresh, once.
	 */
	private static function schedule_refresh() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time(), self::CRON_HOOK );
		}
	}

	/**
	 * The documents to show. Never calls Spargo: a missing or old copy schedules a
	 * refresh and the page goes on with what it has.
	 *
	 * @return array<int, array{docType: string, locale: string, version: int, html: string}>
	 */
	public static function docs() {
		if ( '' === self::endpoint() ) {
			return array();
		}
		$copy = self::stored();
		if ( null === $copy || ! isset( $copy['next'] ) || time() >= (int) $copy['next'] ) {
			self::schedule_refresh();
		}
		return null !== $copy && isset( $copy['docs'] ) && is_array( $copy['docs'] ) ? $copy['docs'] : array();
	}

	/**
	 * One document in the best language: the one asked for, then the site's, then
	 * Italian, then whatever was published.
	 *
	 * @param string $doc  privacy | cookie_policy | terms.
	 * @param string $lang Two letters, or ''.
	 * @return array{docType: string, locale: string, version: int, html: string}|null
	 */
	public static function find( $doc, $lang = '' ) {
		$mine = array();
		foreach ( self::docs() as $d ) {
			if ( $d['docType'] === $doc ) {
				$mine[ $d['locale'] ] = $d;
			}
		}
		if ( empty( $mine ) ) {
			return null;
		}
		$site = strtolower( substr( (string) determine_locale(), 0, 2 ) );
		foreach ( array( strtolower( (string) $lang ), $site, 'it' ) as $want ) {
			if ( '' !== $want && isset( $mine[ $want ] ) ) {
				return $mine[ $want ];
			}
		}
		return reset( $mine );
	}

	/**
	 * The three shortcodes.
	 *
	 * @param array<string, string>|string $atts    Attributes (lang).
	 * @param string|null                  $content Unused.
	 * @param string                       $tag     Which shortcode.
	 * @return string
	 */
	public static function shortcode( $atts, $content = null, $tag = '' ) {
		$atts = shortcode_atts( array( 'lang' => '' ), is_array( $atts ) ? $atts : array(), $tag );
		$doc  = isset( self::SHORTCODES[ $tag ] ) ? self::SHORTCODES[ $tag ] : '';
		$item = '' === $doc ? null : self::find( $doc, sanitize_key( $atts['lang'] ) );
		if ( null === $item ) {
			// Visitors see nothing; whoever can fix it is told how.
			if ( current_user_can( self::CAPABILITY ) ) {
				return '<p class="spargo-policy-missing"><em>' . esc_html(
					sprintf(
						/* translators: %s: document name, e.g. "Cookie Policy" */
						__( '%s: not published yet. In Spargo → Cookies and privacy open your site and press «Publish on the site»: at step 3 «Your additions» for the privacy and cookie policy, at step 5 «Terms» for the terms. It appears here within an hour, or at once with «Update now» on the Spargo Cookie page. Only administrators see this line.', 'spargo-cookie' ),
						self::title( $doc )
					)
				) . '</em></p>';
			}
			return '';
		}
		return '<div class="spargo-policy spargo-policy-' . esc_attr( str_replace( '_', '-', $item['docType'] ) ) . '" lang="' . esc_attr( $item['locale'] ) . '">'
			. wp_kses_post( $item['html'] )
			. '</div>';
	}

	/**
	 * The pages created by the button that still exist (not in the trash).
	 *
	 * @return array<string, int>
	 */
	public static function pages() {
		$saved = get_option( self::PAGES_OPTION );
		$out   = array();
		if ( ! is_array( $saved ) ) {
			return $out;
		}
		foreach ( self::SHORTCODES as $doc ) {
			$id = isset( $saved[ $doc ] ) ? (int) $saved[ $doc ] : 0;
			if ( $id > 0 && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
				$out[ $doc ] = $id;
			}
		}
		return $out;
	}

	/**
	 * «Update now».
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( 'spargo_consent_policies_refresh' );
		self::refresh();
		self::back( 'updated' );
	}

	/**
	 * «Create the pages»: one published page per published document that has no page
	 * yet, with its shortcode inside; the privacy page also becomes the WordPress
	 * privacy policy page (Settings → Privacy).
	 */
	public static function handle_pages() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( 'spargo_consent_policies_pages' );
		self::refresh();
		$pages = self::pages();
		$made  = 0;
		foreach ( self::SHORTCODES as $tag => $doc ) {
			if ( isset( $pages[ $doc ] ) || null === self::find( $doc ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => self::title( $doc ),
					'post_content' => '<!-- wp:shortcode -->[' . $tag . ']<!-- /wp:shortcode -->',
				),
				true
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			$pages[ $doc ] = (int) $id;
			++$made;
		}
		update_option( self::PAGES_OPTION, $pages, false );
		if ( isset( $pages['privacy'] ) ) {
			update_option( 'wp_page_for_privacy_policy', $pages['privacy'] );
		}
		self::back( $made > 0 ? 'pages' : 'nopages' );
	}

	/**
	 * Back to the settings page, with what happened.
	 *
	 * @param string $what updated | pages | nopages.
	 */
	private static function back( $what ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => self::SETTINGS_PAGE,
					'tab'             => 'policies',
					'spargo_policies' => $what,
				),
				admin_url( 'admin.php' )
			) . '#spargo-consent-policies'
		);
		exit;
	}

	/**
	 * The «Privacy and cookie policy» block on the settings page.
	 */
	public static function render_section() {
		if ( '' === Spargo_Consent_Settings::site_key() ) {
			return;
		}
		echo '<h2 id="spargo-consent-policies">' . esc_html__( 'Privacy and cookie policy', 'spargo-cookie' ) . '</h2>';
		if ( '' === Spargo_Consent_Appearance::manage_key() ) {
			echo '<p>' . esc_html__( 'The privacy policy, the cookie policy and the terms you publish in Spargo → Cookies and privacy can appear on this site by themselves. To turn this on, connect the site from the Summary tab, or paste the management key of the site in the Settings tab. You generate it in Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Settings» → «WordPress key»).', 'spargo-cookie' ) . '</p>';
			return;
		}

		$what = isset( $_GET['spargo_policies'] ) ? sanitize_key( (string) $_GET['spargo_policies'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( 'updated' === $what ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Asked Spargo again.', 'spargo-cookie' ) . '</p></div>';
		} elseif ( 'pages' === $what ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Pages created and published. The privacy page is now also the WordPress privacy policy page (Settings → Privacy). Add them to your footer menu so visitors find them.', 'spargo-cookie' ) . '</p></div>';
		} elseif ( 'nopages' === $what ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'No page to create: every published document already has its page.', 'spargo-cookie' ) . '</p></div>';
		}

		// Opening this page refreshes an old copy, also where WP-Cron never runs.
		$copy = self::stored();
		if ( null === $copy || ! isset( $copy['next'] ) || time() >= (int) $copy['next'] ) {
			self::refresh();
			$copy = self::stored();
		}
		$state = null !== $copy && isset( $copy['state'] ) ? (string) $copy['state'] : 'error';
		$docs  = self::docs();

		if ( 'empty' === $state ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Spargo has nothing published for this site any more: the site was deleted in Spargo → Cookies and privacy, or its address no longer matches this site. The pages keep the last text received. Publish again there, or remove the pages if you no longer want them.', 'spargo-cookie' ) . '</p></div>';
		} elseif ( 'unauthorized' === $state ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Spargo does not accept the management key of this site any more, so the policies cannot be updated (the pages keep the last text received). Generate a new key in Spargo → Cookies and privacy (your site, step 4 «Cookies and banner», «Settings» → «WordPress key») and paste it in the Settings tab.', 'spargo-cookie' ) . '</p></div>';
		} elseif ( 'ok' !== $state ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Could not reach Spargo to read the policies. The pages keep the last text received; the plugin tries again by itself.', 'spargo-cookie' ) . '</p></div>';
		}

		if ( empty( $docs ) ) {
			// The plan of the site may cover the banner only: then the first step is not to publish.
			if ( Spargo_Consent_Summary::render_offer( Spargo_Consent_Summary::get( Spargo_Consent_Summary::DEFAULT_PERIOD )['data'] ) ) {
				return;
			}
			printf(
				'<p>%s</p><p><a class="button" href="%s" target="_blank" rel="noopener">%s</a></p>',
				esc_html__( 'Nothing published yet. In Spargo → Cookies and privacy open this site (same address as here): the privacy and cookie policy are written and published at step 3 «Your additions», the terms at step 5 «Terms», with «Publish on the site». They appear here within an hour, or at once with «Update now».', 'spargo-cookie' ),
				esc_url( Spargo_Consent_Connect::app_url() . '/lexai' ),
				esc_html__( 'Open Cookies and privacy in Spargo', 'spargo-cookie' )
			);
			self::render_refresh_button();
			return;
		}

		echo '<p>' . esc_html__( 'These are the versions you approved in Spargo → Cookies and privacy with «Publish on the site». When you publish again there, the pages here follow within an hour.', 'spargo-cookie' ) . '</p>';
		$pages = self::pages();
		echo '<table class="widefat striped" style="max-width:860px"><thead><tr>';
		echo '<th>' . esc_html__( 'Document', 'spargo-cookie' ) . '</th>';
		echo '<th>' . esc_html__( 'Languages and version', 'spargo-cookie' ) . '</th>';
		echo '<th>' . esc_html__( 'Shortcode', 'spargo-cookie' ) . '</th>';
		echo '<th>' . esc_html__( 'Page', 'spargo-cookie' ) . '</th>';
		echo '</tr></thead><tbody>';
		$missing = 0;
		foreach ( self::SHORTCODES as $tag => $doc ) {
			$langs = array();
			foreach ( $docs as $d ) {
				if ( $d['docType'] === $doc ) {
					/* translators: 1: language code (IT, EN), 2: version number */
					$langs[] = sprintf( __( '%1$s v%2$d', 'spargo-cookie' ), strtoupper( $d['locale'] ), $d['version'] );
				}
			}
			if ( empty( $langs ) ) {
				continue;
			}
			echo '<tr><td>' . esc_html( self::title( $doc ) ) . '</td>';
			echo '<td>' . esc_html( implode( ' · ', $langs ) ) . '</td>';
			echo '<td><code>[' . esc_html( $tag ) . ']</code></td><td>';
			if ( isset( $pages[ $doc ] ) ) {
				printf(
					'<a href="%s" target="_blank" rel="noopener">%s</a> · <a href="%s">%s</a>',
					esc_url( (string) get_permalink( $pages[ $doc ] ) ),
					esc_html__( 'View', 'spargo-cookie' ),
					esc_url( (string) get_edit_post_link( $pages[ $doc ] ) ),
					esc_html__( 'Edit', 'spargo-cookie' )
				);
			} else {
				++$missing;
				echo '—';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		if ( null !== $copy && ! empty( $copy['at'] ) ) {
			echo '<p class="description">' . esc_html(
				sprintf(
					/* translators: %s: date and time */
					__( 'Last read from Spargo: %s.', 'spargo-cookie' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $copy['at'] )
				)
			) . '</p>';
		}

		echo '<p>';
		if ( $missing > 0 ) {
			?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" style="display:inline">
				<input type="hidden" name="action" value="spargo_consent_policies_pages">
				<?php wp_nonce_field( 'spargo_consent_policies_pages' ); ?>
				<?php submit_button( __( 'Create the pages', 'spargo-cookie' ), 'primary', 'submit', false ); ?>
			</form>
			<?php
		}
		self::render_refresh_button( true );
		echo '</p>';
		if ( $missing > 0 ) {
			echo '<p class="description">' . esc_html__( '«Create the pages» publishes one page per document with its shortcode inside, and makes the privacy page the WordPress privacy policy page. You can also put the shortcodes in pages of your own; attribute lang="en" for the English version.', 'spargo-cookie' ) . '</p>';
		}
	}

	/**
	 * The «Update now» button.
	 *
	 * @param bool $inline Next to another button.
	 */
	private static function render_refresh_button( $inline = false ) {
		?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" style="display:<?php echo $inline ? 'inline' : 'block'; ?>">
			<input type="hidden" name="action" value="spargo_consent_policies_refresh">
			<?php wp_nonce_field( 'spargo_consent_policies_refresh' ); ?>
			<?php submit_button( __( 'Update now', 'spargo-cookie' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}
}
