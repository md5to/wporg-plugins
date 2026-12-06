<?php
/**
 * Visitor identity helpers (privacy friendly: IPs are stored hashed + masked).
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visitor helpers.
 */
final class Visitor {

	/**
	 * Client IP from the configured source, validated.
	 *
	 * @return string
	 */
	public static function ip() {
		$source = (string) Options::get( 'ip_source' );
		$raw    = isset( $_SERVER[ $source ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $source ] ) ) : '';
		if ( 'HTTP_X_FORWARDED_FOR' === $source && false !== strpos( $raw, ',' ) ) {
			$parts = explode( ',', $raw );
			$raw   = trim( $parts[0] );
		}
		if ( ! filter_var( $raw, FILTER_VALIDATE_IP ) ) {
			$raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		}
		return filter_var( $raw, FILTER_VALIDATE_IP ) ? $raw : '0.0.0.0';
	}

	/**
	 * Keyed hash of the IP (never reversible without the site salt).
	 *
	 * @param string|null $ip IP.
	 * @return string
	 */
	public static function ip_hash( $ip = null ) {
		return hash_hmac( 'sha256', null === $ip ? self::ip() : $ip, wp_salt( 'auth' ) );
	}

	/**
	 * Masked IP for display: 203.0.113.x or 2001:db8:85a3::x.
	 *
	 * @param string|null $ip IP.
	 * @return string
	 */
	public static function ip_masked( $ip = null ) {
		$ip = null === $ip ? self::ip() : $ip;
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$p = explode( '.', $ip );
			return $p[0] . '.' . $p[1] . '.' . $p[2] . '.x';
		}
		$p = explode( ':', $ip );
		return implode( ':', array_slice( $p, 0, 3 ) ) . '::x';
	}

	/**
	 * Short user agent.
	 *
	 * @return string
	 */
	public static function agent() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return mb_substr( $ua, 0, 190 );
	}
}
