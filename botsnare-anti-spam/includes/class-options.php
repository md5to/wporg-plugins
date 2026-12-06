<?php
/**
 * Options.
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Typed option access.
 */
final class Options {

	const KEY = 'botsnare_options';

	/**
	 * Request cache.
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'protect_comments'     => 1,
			'protect_cf7'          => 1,
			'protect_wpforms'      => 1,
			'protect_woo_register' => 1,
			'protect_wp_register'  => 1,
			'check_honeypot'       => 1,
			'check_time'           => 1,
			'check_js'             => 1,
			'check_rate'           => 1,
			'min_seconds'          => 3,
			'max_age_hours'        => 48,
			'rate_count'           => 5,
			'rate_minutes'         => 10,
			'comment_action'       => 'spam',
			'skip_logged_in'       => 1,
			'ip_source'            => 'REMOTE_ADDR',
			'log_days'             => 30,
			'block_message'        => '',
		);
	}

	/**
	 * All options.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$values ) {
			$raw          = get_option( self::KEY, array() );
			self::$values = array_merge( self::defaults(), is_array( $raw ) ? $raw : array() );
		}
		return self::$values;
	}

	/**
	 * One option.
	 *
	 * @param string $name Name.
	 * @return mixed
	 */
	public static function get( $name ) {
		$all = self::all();
		return array_key_exists( $name, $all ) ? $all[ $name ] : null;
	}

	/**
	 * Message shown to blocked visitors.
	 *
	 * @return string
	 */
	public static function message() {
		$m = (string) self::get( 'block_message' );
		return '' !== $m ? $m : __( 'Your submission looks automated and was not sent. Please wait a few seconds, make sure JavaScript is enabled and try again.', 'botsnare-anti-spam' );
	}

	/**
	 * Allowed IP header sources.
	 *
	 * @return array
	 */
	public static function ip_sources() {
		return array(
			'REMOTE_ADDR'           => __( 'Direct connection (REMOTE_ADDR) — recommended', 'botsnare-anti-spam' ),
			'HTTP_CF_CONNECTING_IP' => __( 'Cloudflare (CF-Connecting-IP)', 'botsnare-anti-spam' ),
			'HTTP_X_FORWARDED_FOR'  => __( 'Proxy / load balancer (X-Forwarded-For)', 'botsnare-anti-spam' ),
			'HTTP_X_REAL_IP'        => __( 'Nginx proxy (X-Real-IP)', 'botsnare-anti-spam' ),
		);
	}

	/**
	 * Sanitize callback.
	 *
	 * @param mixed $in Input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = self::defaults();
		$out = array();
		foreach ( array( 'protect_comments', 'protect_cf7', 'protect_wpforms', 'protect_woo_register', 'protect_wp_register', 'check_honeypot', 'check_time', 'check_js', 'check_rate', 'skip_logged_in' ) as $flag ) {
			$out[ $flag ] = empty( $in[ $flag ] ) ? 0 : 1;
		}
		$ranges = array(
			'min_seconds'   => array( 0, 60 ),
			'max_age_hours' => array( 0, 720 ),
			'rate_count'    => array( 1, 100 ),
			'rate_minutes'  => array( 1, 1440 ),
			'log_days'      => array( 1, 365 ),
		);
		foreach ( $ranges as $key => $range ) {
			$val         = isset( $in[ $key ] ) ? absint( $in[ $key ] ) : $def[ $key ];
			$out[ $key ] = min( $range[1], max( $range[0], $val ) );
		}
		$out['comment_action'] = ( isset( $in['comment_action'] ) && 'block' === $in['comment_action'] ) ? 'block' : 'spam';
		$out['ip_source']      = ( isset( $in['ip_source'] ) && array_key_exists( $in['ip_source'], self::ip_sources() ) ) ? $in['ip_source'] : 'REMOTE_ADDR';
		$out['block_message']  = isset( $in['block_message'] ) ? sanitize_text_field( (string) $in['block_message'] ) : ''; // options.php already unslashes.
		self::$values          = null;
		return $out;
	}
}
