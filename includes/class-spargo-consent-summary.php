<?php
/**
 * The «Summary» tab and the dashboard box: visits, choices and tools, read from Spargo.
 *
 * @package SpargoConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The figures are the ones of the statistics page in Spargo, asked with the management
 * key of the site (`GET /public/consent/sites/<key>/riepilogo`). Totals only: no receipt
 * codes, no visitors, no pages.
 *
 * Asked only when an administrator opens the tab or the dashboard, never while a page of
 * the site is being built. A copy is kept for 15 minutes; when Spargo does not answer the
 * last copy stays on screen with its age, and the plugin waits 5 minutes before asking again.
 */
final class Spargo_Consent_Summary {

	/** One transient per period: `spargo_consent_summary_30`. */
	const TRANSIENT = 'spargo_consent_summary_';

	/** The periods Spargo accepts. */
	const PERIODS = array( 7, 30, 90 );

	const DEFAULT_PERIOD = 30;

	const FRESH_FOR   = 900;
	const RETRY_AFTER = 300;

	/** Seconds the dashboard waits for Spargo: other boxes are waiting behind this one. */
	const DASHBOARD_TIMEOUT = 3;

	const REFRESH_ACTION = 'spargo_consent_refresh_summary';

	const WIDGET = 'spargo_consent_summary';

	/** The plans with banner and policies together: anything else never becomes a link. */
	const SKU_PATTERN = '/^mod_privacy_[a-z_]{1,40}$/';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_' . self::REFRESH_ACTION, array( __CLASS__, 'handle_refresh' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_widget' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * The style of the tab and of the dashboard box.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( Spargo_Consent_Admin::HOOK !== $hook && 'index.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'spargo-consent-admin', plugins_url( 'assets/admin.css', SPARGO_CONSENT_FILE ), array(), SPARGO_CONSENT_VERSION );
	}

	/**
	 * The period asked for in the address, or 30 days.
	 *
	 * @return int
	 */
	public static function period() {
		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return in_array( $days, self::PERIODS, true ) ? $days : self::DEFAULT_PERIOD;
	}

	/**
	 * The figures: from the copy when it is fresh, from Spargo otherwise.
	 *
	 * @param int  $days    One of PERIODS.
	 * @param bool $force   Skip the copy.
	 * @param int  $timeout Seconds to wait for Spargo.
	 * @return array{state: string, at: int, data: array<string, mixed>|null}
	 */
	public static function get( $days, $force = false, $timeout = 10 ) {
		$site   = Spargo_Consent_Settings::site_key();
		$manage = Spargo_Consent_Appearance::manage_key();
		if ( '' === $site || '' === $manage ) {
			return array(
				'state' => 'missing',
				'at'    => 0,
				'data'  => null,
			);
		}
		// The copy belongs to these two keys: after a change it is not ours any more.
		$mark = md5( $site . '|' . $manage );
		$copy = get_transient( self::TRANSIENT . $days );
		if ( ! is_array( $copy ) || ! isset( $copy['mark'], $copy['next'], $copy['state'], $copy['at'] ) || $copy['mark'] !== $mark ) {
			$copy = null;
		}
		if ( ! $force && null !== $copy && time() < (int) $copy['next'] ) {
			return self::out( $copy );
		}

		$response = wp_remote_get(
			add_query_arg( 'days', $days, Spargo_Consent_Appearance::api_url() . '/public/consent/sites/' . rawurlencode( $site ) . '/riepilogo' ),
			array(
				'timeout'    => $timeout,
				'headers'    => array(
					'Authorization' => 'Bearer ' . $manage,
					'Accept'        => 'application/json',
				),
				'user-agent' => 'SpargoConsent-WP/' . SPARGO_CONSENT_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$data = 200 === $code ? self::clean( json_decode( (string) wp_remote_retrieve_body( $response ), true ) ) : null;

		if ( null !== $data ) {
			$copy = array(
				'state' => 'ok',
				'at'    => time(),
				'data'  => $data,
				'next'  => time() + self::FRESH_FOR,
			);
		} elseif ( 401 === $code ) {
			// The key was revoked: the old figures are not shown to someone who lost it.
			$copy = array(
				'state' => 'unauthorized',
				'at'    => 0,
				'data'  => null,
				'next'  => time() + self::RETRY_AFTER,
			);
		} else {
			$copy = array(
				'state' => 'error',
				'at'    => null !== $copy ? (int) $copy['at'] : 0,
				'data'  => null !== $copy && isset( $copy['data'] ) ? $copy['data'] : null,
				'next'  => time() + self::RETRY_AFTER,
			);
		}
		$copy['mark'] = $mark;
		set_transient( self::TRANSIENT . $days, $copy, DAY_IN_SECONDS );
		return self::out( $copy );
	}

	/**
	 * What the caller needs of a copy.
	 *
	 * @param array<string, mixed> $copy The stored copy.
	 * @return array{state: string, at: int, data: array<string, mixed>|null}
	 */
	private static function out( array $copy ) {
		return array(
			'state' => (string) $copy['state'],
			'at'    => (int) $copy['at'],
			'data'  => isset( $copy['data'] ) && is_array( $copy['data'] ) ? $copy['data'] : null,
		);
	}

	/**
	 * A figure, or null when Spargo did not say it (never a made-up zero).
	 *
	 * @param mixed $v Value from the answer.
	 * @return int|null
	 */
	private static function int_or_null( $v ) {
		return is_numeric( $v ) ? max( 0, (int) round( (float) $v ) ) : null;
	}

	/**
	 * Keeps only what the page shows, each value with its type.
	 *
	 * @param mixed $body Decoded answer.
	 * @return array<string, mixed>|null Null when it is not the answer we know.
	 */
	public static function clean( $body ) {
		if ( ! is_array( $body ) || ! isset( $body['visits'], $body['choices'] ) || ! is_array( $body['visits'] ) || ! is_array( $body['choices'] ) ) {
			return null;
		}
		$date = '/^\d{4}-\d{2}-\d{2}$/';
		$v    = $body['visits'];
		$c    = $body['choices'];
		$k    = isset( $body['categories'] ) && is_array( $body['categories'] ) ? $body['categories'] : array();
		$out  = array(
			'visits'     => array(
				'used'   => (int) self::int_or_null( isset( $v['used'] ) ? $v['used'] : 0 ),
				'max'    => self::int_or_null( isset( $v['max'] ) ? $v['max'] : null ),
				'state'  => isset( $v['state'] ) ? sanitize_key( (string) $v['state'] ) : 'ok',
				'resets' => isset( $v['resetsOn'] ) && 1 === preg_match( $date, (string) $v['resetsOn'] ) ? (string) $v['resetsOn'] : '',
				// Only the free plan stops at its visits: a paid one goes on (since 1.8.0 the page tells them apart).
				'free'   => ! empty( $v['blocksAtCap'] ),
			),
			'choices'    => array(),
			'categories' => array(),
			'daily'      => array(),
			'tools'      => null,
			'included'   => ! isset( $body['policies']['included'] ) || (bool) $body['policies']['included'],
			'buy'        => null,
		);
		foreach ( array( 'total', 'accept', 'reject', 'custom' ) as $name ) {
			$out['choices'][ $name ] = (int) self::int_or_null( isset( $c[ $name ] ) ? $c[ $name ] : 0 );
		}
		foreach ( array( 'statistics', 'marketing', 'preferences' ) as $name ) {
			$value                      = self::int_or_null( isset( $k[ $name ] ) ? $k[ $name ] : null );
			$out['categories'][ $name ] = null === $value ? null : min( 100, $value );
		}
		$daily = isset( $body['daily'] ) && is_array( $body['daily'] ) ? array_slice( $body['daily'], -100 ) : array();
		foreach ( $daily as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['day'] ) || 1 !== preg_match( $date, (string) $row['day'] ) ) {
				continue;
			}
			$out['daily'][] = array(
				'day'    => (string) $row['day'],
				'accept' => (int) self::int_or_null( isset( $row['accept'] ) ? $row['accept'] : 0 ),
				'reject' => (int) self::int_or_null( isset( $row['reject'] ) ? $row['reject'] : 0 ),
				'custom' => (int) self::int_or_null( isset( $row['custom'] ) ? $row['custom'] : 0 ),
			);
		}
		if ( isset( $body['tools'] ) && is_array( $body['tools'] ) ) {
			$out['tools'] = array(
				'found'   => (int) self::int_or_null( isset( $body['tools']['found'] ) ? $body['tools']['found'] : 0 ),
				'review'  => (int) self::int_or_null( isset( $body['tools']['toReview'] ) ? $body['tools']['toReview'] : 0 ),
				'scanned' => isset( $body['tools']['scannedAt'] ) ? (int) strtotime( (string) $body['tools']['scannedAt'] ) : 0,
			);
		}
		$buy = isset( $body['policies']['buy'] ) && is_array( $body['policies']['buy'] ) ? $body['policies']['buy'] : array();
		if ( isset( $buy['sku'], $buy['priceCents'] ) && 1 === preg_match( self::SKU_PATTERN, (string) $buy['sku'] ) && (int) $buy['priceCents'] > 0 ) {
			$out['buy'] = array(
				'sku'    => (string) $buy['sku'],
				'cents'  => (int) $buy['priceCents'],
				'visits' => (int) self::int_or_null( isset( $buy['visitsMonth'] ) ? $buy['visitsMonth'] : 0 ),
			);
		}
		return $out;
	}

	/**
	 * A share of the choices as «57%», or a dash when nobody has chosen yet.
	 *
	 * @param int $part  Part.
	 * @param int $total Total.
	 * @return string
	 */
	private static function share( $part, $total ) {
		return $total > 0 ? number_format_i18n( round( 100 * $part / $total ) ) . '%' : '–';
	}

	/**
	 * A day (`2026-12-25`) written the way the site writes dates.
	 *
	 * @param string $day    Day.
	 * @param string $format PHP date format.
	 * @return string
	 */
	private static function day( $day, $format ) {
		$time = strtotime( $day . 'T12:00:00Z' );
		return false === $time ? $day : (string) wp_date( $format, $time, new DateTimeZone( 'UTC' ) );
	}

	/**
	 * The offer of the policies: only when the plan of the site does not include them and
	 * Spargo sells them right now. On this plugin's page only.
	 *
	 * @param array<string, mixed>|null $data Figures.
	 * @return bool Whether something was printed.
	 */
	public static function render_offer( $data ) {
		if ( null === $data || $data['included'] || null === $data['buy'] ) {
			return false;
		}
		$cents  = $data['buy']['cents'];
		$visits = isset( $data['buy']['visits'] ) ? (int) $data['buy']['visits'] : 0;
		echo '<section class="spargo-cookie-box spargo-cookie-offer"><div><h2>' . esc_html__( 'Privacy policy and cookie policy', 'spargo-cookie' ) . '</h2>';
		echo '<p>' . esc_html__( 'The plan of this site covers the banner. With the plan that adds the policies, Spargo writes the privacy policy, the cookie policy and the terms starting from the tools found on your site, and you publish them here. They are drafts to have reviewed by a lawyer.', 'spargo-cookie' ) . '</p>';
		echo '<p>';
		if ( self::is_free( $data ) && $visits > 0 ) {
			/* translators: %s: visits a month, e.g. 20,000 */
			echo esc_html( sprintf( __( 'The visits become %s a month.', 'spargo-cookie' ), number_format_i18n( $visits ) ) ) . ' ';
		}
		echo esc_html__( 'You sign in with the Spargo account of this site, pay there and come back here. The banner stays on, with the same settings.', 'spargo-cookie' ) . '</p></div>';
		printf(
			'<p class="spargo-cookie-price"><strong>%s</strong> <a class="button button-primary" href="%s">%s</a></p></section>',
			esc_html(
				sprintf(
					/* translators: %s: price in euros, e.g. 5 */
					__( '€%s a month + VAT, banner included', 'spargo-cookie' ),
					number_format_i18n( $cents / 100, 0 === $cents % 100 ? 0 : 2 )
				)
			),
			esc_url( Spargo_Consent_Connect::upgrade_url( $data['buy']['sku'] ) ),
			self::is_free( $data ) ? esc_html__( 'Move to the paid plan', 'spargo-cookie' ) : esc_html__( 'Add the policies', 'spargo-cookie' )
		);
		return true;
	}

	/**
	 * Whether the site is on the free plan. A copy kept by an older version does not say it.
	 *
	 * @param array<string, mixed> $data Figures.
	 * @return bool
	 */
	private static function is_free( array $data ) {
		return ! empty( $data['visits']['free'] );
	}

	/**
	 * The way to get a management key. Spargo makes one while connecting only when the site has
	 * none: a key already in use is not replaced behind anybody's back, so the page says it.
	 *
	 * @param string $class Classes of the button.
	 */
	private static function render_connect( $class ) {
		echo '<p><a class="' . esc_attr( $class ) . '" href="' . esc_url( Spargo_Consent_Connect::start_url( 'signin' ) ) . '">' . esc_html__( 'Connect with Spargo', 'spargo-cookie' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'If you come back and the figures are still missing, Spargo already has a key for this site and does not send it again. Generate a new one there (your site, step 4 «Cookies and banner», «Settings» → «WordPress key») and paste it in the Settings tab.', 'spargo-cookie' ) . '</p>';
	}

	/**
	 * The «Summary» tab.
	 */
	public static function render_tab() {
		$days = self::period();
		$sum  = self::get( $days );
		if ( 'missing' === $sum['state'] ) {
			echo '<div class="spargo-cookie-box"><h2>' . esc_html__( 'Your figures, here', 'spargo-cookie' ) . '</h2>';
			echo '<p>' . esc_html__( 'Visits, choices made in the banner and tools found on the site can be read on this page, without opening Spargo. This needs the management key of the site: connecting brings it here by itself.', 'spargo-cookie' ) . '</p>';
			self::render_connect( 'button button-primary' );
			echo '</div>';
			return;
		}
		if ( 'unauthorized' === $sum['state'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Spargo does not accept the management key of this site any more, so the figures cannot be read. The banner is not affected.', 'spargo-cookie' ) . '</p>';
			self::render_connect( 'button' );
			echo '</div>';
			return;
		}

		echo '<div class="spargo-cookie-period"><ul class="subsubsub">';
		foreach ( self::PERIODS as $i => $n ) {
			printf(
				'<li><a href="%s"%s>%s</a>%s</li>',
				esc_url(
					Spargo_Consent_Admin::page_url(
						array(
							'tab'  => 'summary',
							'days' => (string) $n,
						)
					)
				),
				$n === $days ? ' class="current" aria-current="page"' : '',
				/* translators: %d: number of days (7, 30 or 90) */
				esc_html( sprintf( __( 'Last %d days', 'spargo-cookie' ), $n ) ),
				$i < count( self::PERIODS ) - 1 ? ' |' : ''
			);
		}
		echo '</ul><p>';
		if ( $sum['at'] > 0 ) {
			/* translators: %s: human time difference, e.g. "3 mins" */
			echo esc_html( sprintf( __( 'Updated %s ago.', 'spargo-cookie' ), human_time_diff( $sum['at'] ) ) ) . ' ';
		}
		$refresh = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::REFRESH_ACTION . '&days=' . $days ), self::REFRESH_ACTION );
		echo '<a href="' . esc_url( $refresh ) . '">' . esc_html__( 'Update', 'spargo-cookie' ) . '</a></p></div>';

		if ( 'error' === $sum['state'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html(
				null === $sum['data']
					? __( 'Could not read the figures from Spargo. The banner is not affected: try again in a few minutes.', 'spargo-cookie' )
					: __( 'Could not read the figures from Spargo now: these are the last ones received.', 'spargo-cookie' )
			) . '</p></div>';
		}
		if ( null === $sum['data'] ) {
			return;
		}
		$d = $sum['data'];
		self::render_figures( $d );
		self::render_offer( $d );
		self::render_days( $d['daily'] );
		echo '<div class="spargo-cookie-two">';
		self::render_categories( $d['categories'], $d['choices']['total'] );
		self::render_tools( $d['tools'] );
		echo '</div>';
	}

	/**
	 * What the visits of the month mean for the banner.
	 *
	 * @param array<string, mixed> $v Visits.
	 * @return string
	 */
	private static function visits_note( array $v ) {
		if ( null === $v['max'] ) {
			return __( 'No monthly limit.', 'spargo-cookie' );
		}
		/* translators: %s: visits included in the plan */
		$text = sprintf( __( 'of %s included in the plan.', 'spargo-cookie' ), number_format_i18n( $v['max'] ) );
		if ( '' !== $v['resets'] ) {
			/* translators: %s: date */
			$text .= ' ' . sprintf( __( 'The count starts again on %s.', 'spargo-cookie' ), self::day( $v['resets'], (string) get_option( 'date_format' ) ) );
		}
		return $text;
	}

	/**
	 * The notice when the visits of the free plan are finishing or finished, or ''.
	 *
	 * @param array<string, mixed> $v Visits.
	 * @return string
	 */
	private static function visits_warning( array $v ) {
		if ( empty( $v['free'] ) ) {
			return '';
		}
		if ( 'warn80' === $v['state'] ) {
			return __( 'More than 80% of the visits of the free plan are used. When they are finished, the banner works as usual for 48 hours, then it allows technical cookies only until the count starts again.', 'spargo-cookie' );
		}
		if ( 'grace' === $v['state'] ) {
			return __( 'The visits of the free plan are finished. The banner works as usual for 48 hours from when they ran out, then it allows technical cookies only until the count starts again.', 'spargo-cookie' );
		}
		if ( 'suspended' === $v['state'] ) {
			return __( 'The visits of the free plan are finished: the banner allows technical cookies only, statistics and advertising stay off. A paid plan brings back the full banner within a minute.', 'spargo-cookie' );
		}
		return '';
	}

	/**
	 * The four figures.
	 *
	 * @param array<string, mixed> $d Figures.
	 */
	private static function render_figures( array $d ) {
		$v       = $d['visits'];
		$c       = $d['choices'];
		$warning = self::visits_warning( $v );
		if ( '' !== $warning ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . ' ';
			if ( null !== $d['buy'] ) {
				echo '<a href="' . esc_url( Spargo_Consent_Connect::upgrade_url( $d['buy']['sku'] ) ) . '">' . esc_html__( 'Move to the paid plan', 'spargo-cookie' ) . '</a>';
			} else {
				echo '<a href="' . esc_url( Spargo_Consent_Connect::app_url() . '/lexai' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open Spargo', 'spargo-cookie' ) . '</a>';
			}
			echo '</p></div>';
		}
		echo '<div class="spargo-cookie-figures">';
		echo '<div><span>' . esc_html__( 'Visits this month', 'spargo-cookie' ) . '</span><strong>' . esc_html( number_format_i18n( $v['used'] ) ) . '</strong>';
		if ( null !== $v['max'] && $v['max'] > 0 ) {
			echo '<div class="spargo-cookie-bar" aria-hidden="true"><i style="width:' . esc_attr( (string) min( 100, round( 100 * $v['used'] / $v['max'] ) ) ) . '%"></i></div>';
		}
		echo '<small>' . esc_html( self::visits_note( $v ) ) . '</small></div>';
		echo '<div><span>' . esc_html__( 'Choices in the banner', 'spargo-cookie' ) . '</span><strong>' . esc_html( number_format_i18n( $c['total'] ) ) . '</strong>';
		echo '<small>' . esc_html( 0 === $c['total'] ? __( 'Nobody has chosen yet in this period.', 'spargo-cookie' ) : __( 'made by people, robots excluded', 'spargo-cookie' ) ) . '</small></div>';
		$parts = array(
			'accept' => __( 'Accept all', 'spargo-cookie' ),
			'reject' => __( 'Reject all', 'spargo-cookie' ),
		);
		foreach ( $parts as $name => $label ) {
			echo '<div><span>' . esc_html( $label ) . '</span><strong>' . esc_html( self::share( $c[ $name ], $c['total'] ) ) . '</strong><small>';
			if ( $c['total'] > 0 ) {
				/* translators: %s: number of choices */
				echo esc_html( sprintf( _n( '%s choice', '%s choices', $c[ $name ], 'spargo-cookie' ), number_format_i18n( $c[ $name ] ) ) );
				// What is left of the other two, so the three always make 100.
				$rest = 100 - (int) round( 100 * $c['accept'] / $c['total'] ) - (int) round( 100 * $c['reject'] / $c['total'] );
				if ( 'reject' === $name && $c['custom'] > 0 && $rest > 0 ) {
					/* translators: %s: percentage, e.g. 18% */
					echo '. ' . esc_html( sprintf( __( 'Another %s picks the categories.', 'spargo-cookie' ), number_format_i18n( $rest ) . '%' ) );
				}
			}
			echo '</small></div>';
		}
		echo '</div>';
	}

	/**
	 * The chart of the days, with the same figures in a table.
	 *
	 * @param array<int, array<string, mixed>> $daily Days.
	 */
	private static function render_days( array $daily ) {
		$max = 0;
		foreach ( $daily as $r ) {
			$max = max( $max, $r['accept'] + $r['reject'] + $r['custom'] );
		}
		if ( 0 === $max ) {
			return;
		}
		$names = array(
			'accept' => __( 'Accept all', 'spargo-cookie' ),
			'reject' => __( 'Reject all', 'spargo-cookie' ),
			'custom' => __( 'Pick the categories', 'spargo-cookie' ),
		);
		echo '<section class="spargo-cookie-box"><div class="spargo-cookie-head"><h2>' . esc_html__( 'Choices day by day', 'spargo-cookie' ) . '</h2><p class="spargo-cookie-legend">';
		foreach ( $names as $name => $label ) {
			echo '<span><i class="is-' . esc_attr( $name ) . '"></i>' . esc_html( $label ) . '</span>';
		}
		echo '</p></div><ol class="spargo-cookie-days" aria-hidden="true">';
		foreach ( $daily as $r ) {
			echo '<li>';
			foreach ( array( 'custom', 'reject', 'accept' ) as $name ) {
				if ( $r[ $name ] > 0 ) {
					echo '<i class="is-' . esc_attr( $name ) . '" style="height:' . esc_attr( number_format( 100 * $r[ $name ] / $max, 1, '.', '' ) ) . '%"></i>';
				}
			}
			echo '<b>' . esc_html( self::day( $r['day'], 'j M' ) );
			foreach ( $names as $name => $label ) {
				echo '<br>' . esc_html( $label . ': ' . number_format_i18n( $r[ $name ] ) );
			}
			echo '</b></li>';
		}
		$first = $daily[0]['day'];
		$last  = $daily[ count( $daily ) - 1 ]['day'];
		echo '</ol><p class="spargo-cookie-axis" aria-hidden="true"><span>' . esc_html( self::day( $first, 'j F' ) ) . '</span><span>' . esc_html( self::day( $last, 'j F' ) ) . '</span></p>';
		echo '<details><summary>' . esc_html__( 'The same figures in a table', 'spargo-cookie' ) . '</summary><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Day', 'spargo-cookie' ) . '</th>';
		foreach ( $names as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( array_reverse( $daily ) as $r ) {
			echo '<tr><th scope="row">' . esc_html( self::day( $r['day'], (string) get_option( 'date_format' ) ) ) . '</th>';
			foreach ( array_keys( $names ) as $name ) {
				echo '<td>' . esc_html( number_format_i18n( $r[ $name ] ) ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></details></section>';
	}

	/**
	 * What the visitors allow.
	 *
	 * @param array<string, int|null> $rates Percentages.
	 * @param int                     $total Choices in the period.
	 */
	private static function render_categories( array $rates, $total ) {
		$labels = array(
			'statistics'  => __( 'Statistics', 'spargo-cookie' ),
			'marketing'   => __( 'Marketing', 'spargo-cookie' ),
			'preferences' => __( 'Functional', 'spargo-cookie' ),
		);
		echo '<section class="spargo-cookie-box"><h2>' . esc_html__( 'What visitors allow', 'spargo-cookie' ) . '</h2>';
		if ( 0 === $total ) {
			echo '<p>' . esc_html__( 'It fills in with the first choices.', 'spargo-cookie' ) . '</p></section>';
			return;
		}
		echo '<dl class="spargo-cookie-rates">';
		foreach ( $labels as $name => $label ) {
			$rate = $rates[ $name ];
			echo '<div><dt>' . esc_html( $label ) . '</dt><dd class="spargo-cookie-bar" aria-hidden="true"><i style="width:' . esc_attr( (string) (int) $rate ) . '%"></i></dd><dd>' . esc_html( null === $rate ? '–' : number_format_i18n( $rate ) . '%' ) . '</dd></div>';
		}
		echo '</dl></section>';
	}

	/**
	 * The last scan.
	 *
	 * @param array<string, int>|null $tools Tools.
	 */
	private static function render_tools( $tools ) {
		$link = '<a href="' . esc_url( Spargo_Consent_Connect::app_url() . '/lexai' ) . '" target="_blank" rel="noopener">';
		echo '<section class="spargo-cookie-box"><h2>' . esc_html__( 'Tools found on the site', 'spargo-cookie' ) . '</h2>';
		if ( null === $tools ) {
			echo '<p>' . esc_html__( 'Spargo has not scanned this site yet.', 'spargo-cookie' ) . '</p></section>';
			return;
		}
		echo '<p class="spargo-cookie-tools"><strong>' . esc_html( number_format_i18n( $tools['found'] ) ) . '</strong> ' . esc_html( _n( 'tool found by the last scan', 'tools found by the last scan', $tools['found'], 'spargo-cookie' ) ) . '</p>';
		if ( $tools['review'] > 0 ) {
			/* translators: %s: number of tools */
			echo '<p>' . esc_html( sprintf( _n( '%s is still to be classified: it stays on hold until the visitor chooses.', '%s are still to be classified: they stay on hold until the visitor chooses.', $tools['review'], 'spargo-cookie' ), number_format_i18n( $tools['review'] ) ) );
			echo ' ' . wp_kses_post( $link . esc_html__( 'Decide in Spargo', 'spargo-cookie' ) . '</a>' ) . '</p>';
		}
		if ( $tools['scanned'] > 0 ) {
			/* translators: %s: date */
			echo '<p class="description">' . esc_html( sprintf( __( 'Last scan: %s.', 'spargo-cookie' ), (string) wp_date( (string) get_option( 'date_format' ), $tools['scanned'] ) ) ) . '</p>';
		}
		echo '</section>';
	}

	/**
	 * «Update».
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'spargo-cookie' ) );
		}
		check_admin_referer( self::REFRESH_ACTION );
		$days = self::period();
		self::get( $days, true );
		wp_safe_redirect(
			Spargo_Consent_Admin::page_url(
				array(
					'tab'  => 'summary',
					'days' => (string) $days,
				)
			)
		);
		exit;
	}

	/**
	 * The dashboard box: only for whoever manages the plugin, only once the site is connected.
	 */
	public static function add_widget() {
		if ( ! current_user_can( Spargo_Consent_Admin::CAPABILITY ) || '' === Spargo_Consent_Settings::site_key() || '' === Spargo_Consent_Appearance::manage_key() ) {
			return;
		}
		wp_add_dashboard_widget( self::WIDGET, esc_html__( 'Spargo Cookie', 'spargo-cookie' ), array( __CLASS__, 'render_widget' ) );
	}

	/**
	 * Three figures and the way to the rest.
	 */
	public static function render_widget() {
		$sum = self::get( self::DEFAULT_PERIOD, false, self::DASHBOARD_TIMEOUT );
		if ( null === $sum['data'] ) {
			echo '<p>' . esc_html(
				'unauthorized' === $sum['state']
					? __( 'Spargo does not accept the management key of this site any more, so the figures cannot be read. The banner is not affected.', 'spargo-cookie' )
					: __( 'Could not read the figures from Spargo. The banner is not affected: try again in a few minutes.', 'spargo-cookie' )
			) . '</p>';
		} else {
			$v       = $sum['data']['visits'];
			$c       = $sum['data']['choices'];
			$warning = self::visits_warning( $v );
			if ( '' !== $warning ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . '</p></div>';
			}
			echo '<div class="spargo-cookie-mini"><div>' . esc_html__( 'Visits this month', 'spargo-cookie' ) . '<strong>' . esc_html( number_format_i18n( $v['used'] ) ) . '</strong>';
			if ( null !== $v['max'] ) {
				/* translators: %s: visits included in the plan */
				echo '<small>' . esc_html( sprintf( __( 'of %s included in the plan.', 'spargo-cookie' ), number_format_i18n( $v['max'] ) ) ) . '</small>';
			}
			echo '</div><div>' . esc_html__( 'Choices, 30 days', 'spargo-cookie' ) . '<strong>' . esc_html( number_format_i18n( $c['total'] ) ) . '</strong></div>';
			echo '<div>' . esc_html__( 'Accept all', 'spargo-cookie' ) . '<strong>' . esc_html( self::share( $c['accept'], $c['total'] ) ) . '</strong></div></div>';
		}
		echo '<p><a href="' . esc_url( Spargo_Consent_Admin::page_url( array( 'tab' => 'summary' ) ) ) . '">' . esc_html__( 'See everything', 'spargo-cookie' ) . '</a></p>';
	}
}
