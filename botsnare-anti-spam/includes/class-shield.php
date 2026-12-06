<?php
/**
 * Shield: renders the invisible protection fields and verifies submissions.
 *
 * Layers (each can be switched off):
 * 1. Honeypot  – an off-screen field humans never fill.
 * 2. Time trap – a signed timestamp; submissions faster than N seconds are bots.
 * 3. JS token  – the browser must compute a value with JavaScript on interaction.
 * 4. Rate limit – max N submissions per IP per form type in M minutes.
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core protection.
 */
final class Shield {

	const FIELD_TOKEN = 'botsnare_t';
	const FIELD_JS    = 'botsnare_js';

	/**
	 * Whether the script was enqueued.
	 *
	 * @var bool
	 */
	private static $script_added = false;

	/**
	 * Last blocking reason (used by integrations after the fact).
	 *
	 * @var string
	 */
	public static $last_reason = '';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register (not enqueue) assets; enqueued only when a protected form renders.
	 */
	public static function register_assets() {
		wp_register_script( 'botsnare-guard', url() . 'assets/js/guard.js', array(), VERSION, true );
		wp_register_style( 'botsnare-guard', url() . 'assets/css/guard.css', array(), VERSION );
	}

	/**
	 * Secret key for signing (derived from the site salts, never leaves the server).
	 *
	 * @return string
	 */
	private static function key() {
		return hash( 'sha256', wp_salt( 'nonce' ) . '|botsnare-anti-spam' );
	}

	/**
	 * Stable, site-specific honeypot field name so bots cannot hard-code it.
	 *
	 * @return string
	 */
	public static function honeypot_name() {
		$words = array( 'website', 'company', 'fax', 'address2', 'nickname', 'homepage' );
		$hash  = hash( 'crc32b', self::key() );
		return 'botsnare_' . $words[ hexdec( substr( $hash, 0, 2 ) ) % count( $words ) ] . '_' . substr( $hash, 2, 4 );
	}

	/**
	 * Issue a signed time token.
	 *
	 * @return string
	 */
	public static function issue_token() {
		$ts   = time();
		$rand = wp_generate_password( 10, false, false );
		$sig  = substr( hash_hmac( 'sha256', $ts . '|' . $rand, self::key() ), 0, 24 );
		return $ts . '.' . $rand . '.' . $sig;
	}

	/**
	 * Expected JS answer for a token.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private static function js_answer( $token ) {
		return substr( hash_hmac( 'sha256', 'js|' . $token, self::key() ), 0, 18 );
	}

	/**
	 * Hidden fields HTML for a form.
	 *
	 * @param string $context Form context.
	 * @return string
	 */
	public static function fields( $context ) {
		$o = Options::all();
		if ( ! self::$script_added ) {
			if ( ! wp_script_is( 'botsnare-guard', 'registered' ) ) {
				self::register_assets();
			}
			if ( $o['check_js'] ) {
				wp_enqueue_script( 'botsnare-guard' );
			}
			wp_enqueue_style( 'botsnare-guard' );
			self::$script_added = true;
		}

		$token = self::issue_token();
		$id    = 'botsnare-' . substr( md5( $token ), 0, 8 );
		$html  = '<div class="botsnare-fields" data-botsnare-context="' . esc_attr( $context ) . '">';

		if ( $o['check_honeypot'] ) {
			$name  = self::honeypot_name();
			$html .= '<div class="botsnare-hp" aria-hidden="true">';
			$html .= '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Leave this field empty', 'botsnare-anti-spam' ) . '</label>';
			$html .= '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" tabindex="-1" autocomplete="off" />';
			$html .= '</div>';
		}
		$html .= '<input type="hidden" name="' . esc_attr( self::FIELD_TOKEN ) . '" value="' . esc_attr( $token ) . '" />';
		if ( $o['check_js'] ) {
			// The answer is shipped reversed + base64 encoded; only a real browser running guard.js restores it.
			$hint  = strrev( base64_encode( self::js_answer( $token ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- not obfuscating code, just encoding a value for JS.
			$html .= '<input type="hidden" name="' . esc_attr( self::FIELD_JS ) . '" value="" data-botsnare="' . esc_attr( $hint ) . '" />';
			$html .= '<noscript><p class="botsnare-noscript">' . esc_html__( 'Please enable JavaScript to submit this form.', 'botsnare-anti-spam' ) . '</p></noscript>';
		}
		$html .= '</div>';

		/**
		 * Filter the protection fields HTML.
		 *
		 * @param string $html    HTML.
		 * @param string $context Context.
		 */
		return (string) apply_filters( 'botsnare_fields_html', $html, $context );
	}

	/**
	 * Print fields.
	 *
	 * @param string $context Context.
	 */
	public static function print_fields( $context ) {
		echo self::fields( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
	}

	/**
	 * Read a scalar POST value.
	 *
	 * @param array  $data Source.
	 * @param string $key  Key.
	 * @return string
	 */
	private static function posted( $data, $key ) {
		return ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) ? sanitize_text_field( wp_unslash( (string) $data[ $key ] ) ) : '';
	}

	/**
	 * Verify a submission.
	 *
	 * Nonce verification is not applicable: these are public, anonymous forms;
	 * the signed token plays that role.
	 *
	 * @param string     $context Context key.
	 * @param array|null $data    Submitted data (defaults to $_POST).
	 * @param string     $sample  Text sample for the log.
	 * @return string Reason code, or '' when the submission looks human.
	 */
	public static function verify( $context, $data = null, $sample = '' ) {
		$data = null === $data ? $_POST : $data; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$o    = Options::all();

		/**
		 * Short-circuit before checks. Return 'allow' to accept, a reason code to block, '' to continue.
		 *
		 * @param string $verdict Verdict.
		 * @param string $context Context.
		 * @param array  $data    Data.
		 */
		$pre = (string) apply_filters( 'botsnare_pre_verify', '', $context, $data );
		if ( 'allow' === $pre ) {
			return '';
		}
		$reason = $pre;

		if ( '' === $reason && $o['check_honeypot'] && '' !== self::posted( $data, self::honeypot_name() ) ) {
			$reason = 'honeypot';
		}

		$token = self::posted( $data, self::FIELD_TOKEN );
		if ( '' === $reason && ( $o['check_time'] || $o['check_js'] ) ) {
			$parts = explode( '.', $token );
			if ( 3 !== count( $parts ) || ! ctype_digit( $parts[0] ) || ! hash_equals( substr( hash_hmac( 'sha256', $parts[0] . '|' . $parts[1], self::key() ), 0, 24 ), $parts[2] ) ) {
				$reason = 'bad_token';
			} elseif ( $o['check_time'] ) {
				$age = time() - (int) $parts[0];
				if ( $age < (int) $o['min_seconds'] ) {
					$reason = 'too_fast';
				} elseif ( (int) $o['max_age_hours'] > 0 && $age > (int) $o['max_age_hours'] * HOUR_IN_SECONDS ) {
					$reason = 'expired';
				}
			}
		}

		if ( '' === $reason && $o['check_js'] && ! hash_equals( self::js_answer( $token ), self::posted( $data, self::FIELD_JS ) ) ) {
			$reason = 'no_js';
		}

		if ( '' === $reason && $o['check_rate'] && self::rate_exceeded( $context ) ) {
			$reason = 'rate_limit';
		}

		/**
		 * Extra checks (content rules etc.). Return a reason code to block.
		 *
		 * @param string $reason  Current reason ('' = passing).
		 * @param string $context Context.
		 * @param array  $data    Data.
		 */
		$reason = (string) apply_filters( 'botsnare_verify', $reason, $context, $data );

		self::$last_reason = $reason;
		if ( '' !== $reason ) {
			Journal::record( $context, $reason, '' !== $sample ? $sample : self::sample( $data ) );
		} else {
			Journal::bump_passed( $context );
		}
		return $reason;
	}

	/**
	 * Sliding-window rate limiter per IP + context.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	private static function rate_exceeded( $context ) {
		$window = (int) Options::get( 'rate_minutes' ) * MINUTE_IN_SECONDS;
		$limit  = (int) Options::get( 'rate_count' );
		$key    = 'botsnare_rl_' . substr( Visitor::ip_hash(), 0, 24 ) . '_' . substr( sanitize_key( $context ), 0, 12 );
		$hits   = get_transient( $key );
		$hits   = is_array( $hits ) ? $hits : array();
		$now    = time();
		$hits   = array_values(
			array_filter(
				$hits,
				static function ( $t ) use ( $now, $window ) {
					return ( $now - (int) $t ) < $window;
				}
			)
		);
		$over   = count( $hits ) >= $limit;
		$hits[] = $now;
		set_transient( $key, array_slice( $hits, -100 ), $window );
		return $over;
	}

	/**
	 * Longest text value in submission, for the log.
	 *
	 * @param array $data Data.
	 * @return string
	 */
	public static function sample( $data ) {
		$best = '';
		foreach ( (array) $data as $key => $value ) {
			if ( ! is_scalar( $value ) || 0 === strpos( (string) $key, 'botsnare_' ) || 0 === strpos( (string) $key, '_' ) ) {
				continue;
			}
			$value = sanitize_textarea_field( wp_unslash( (string) $value ) );
			if ( strlen( $value ) > strlen( $best ) ) {
				$best = $value;
			}
		}
		return $best;
	}

	/**
	 * Human label for a reason code.
	 *
	 * @param string $reason Code.
	 * @return string
	 */
	public static function reason_label( $reason ) {
		$labels = apply_filters(
			'botsnare_reason_labels',
			array(
				'honeypot'         => __( 'Honeypot filled', 'botsnare-anti-spam' ),
				'bad_token'        => __( 'Missing or forged token', 'botsnare-anti-spam' ),
				'too_fast'         => __( 'Submitted too fast', 'botsnare-anti-spam' ),
				'expired'          => __( 'Form expired', 'botsnare-anti-spam' ),
				'no_js'            => __( 'No JavaScript', 'botsnare-anti-spam' ),
				'rate_limit'       => __( 'Rate limit', 'botsnare-anti-spam' ),
				'too_many_links'   => __( 'Too many links', 'botsnare-anti-spam' ),
				'blocked_word'     => __( 'Blocked keyword', 'botsnare-anti-spam' ),
				'foreign_script'   => __( 'Blocked alphabet', 'botsnare-anti-spam' ),
				'disposable_email' => __( 'Disposable e-mail', 'botsnare-anti-spam' ),
				'ip_denied'        => __( 'IP on deny list', 'botsnare-anti-spam' ),
			)
		);
		return isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
	}
}
