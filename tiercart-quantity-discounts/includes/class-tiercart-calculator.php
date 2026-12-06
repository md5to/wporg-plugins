<?php
/**
 * Pure tier math. No WordPress dependencies so it can be unit tested.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tier calculations for quantity discounts.
 *
 * A tier is an array: array( 'min' => int, 'type' => 'percent'|'fixed_price'|'amount_off', 'value' => float ).
 */
class TierCart_Calculator {

	/**
	 * Supported tier types.
	 *
	 * @var string[]
	 */
	const TYPES = array( 'percent', 'fixed_price', 'amount_off' );

	/**
	 * Clean a raw list of tiers coming from a form or the database.
	 *
	 * Rows with a minimum below 2, an empty value or an unknown type are dropped.
	 * Duplicated minimums keep the last row. Output is sorted by minimum quantity.
	 *
	 * @param mixed $raw Raw tiers.
	 * @return array
	 */
	public static function sanitize_tiers( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$by_min = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$min   = isset( $row['min'] ) ? (int) $row['min'] : 0;
			$type  = isset( $row['type'] ) ? (string) $row['type'] : 'percent';
			$value = isset( $row['value'] ) ? self::to_float( $row['value'] ) : 0.0;
			if ( $min < 2 || ! in_array( $type, self::TYPES, true ) || $value <= 0 ) {
				continue;
			}
			if ( 'percent' === $type && $value > 100 ) {
				$value = 100.0;
			}
			$by_min[ $min ] = array(
				'min'   => $min,
				'type'  => $type,
				'value' => $value,
			);
		}
		ksort( $by_min, SORT_NUMERIC );
		return array_values( $by_min );
	}

	/**
	 * Convert a user supplied number (accepts comma decimals) to float.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	public static function to_float( $value ) {
		if ( is_float( $value ) || is_int( $value ) ) {
			return (float) $value;
		}
		$value = trim( str_replace( ',', '.', (string) $value ) );
		return is_numeric( $value ) ? (float) $value : 0.0;
	}

	/**
	 * Tier reached for a quantity, or null.
	 *
	 * @param array $tiers Sanitized tiers.
	 * @param int   $qty   Quantity.
	 * @return array|null
	 */
	public static function find_tier( array $tiers, $qty ) {
		$found = null;
		foreach ( $tiers as $tier ) {
			if ( (int) $qty >= (int) $tier['min'] ) {
				$found = $tier;
			}
		}
		return $found;
	}

	/**
	 * Next tier not reached yet, or null.
	 *
	 * @param array $tiers Sanitized tiers.
	 * @param int   $qty   Quantity.
	 * @return array|null
	 */
	public static function next_tier( array $tiers, $qty ) {
		foreach ( $tiers as $tier ) {
			if ( (int) $tier['min'] > (int) $qty ) {
				return $tier;
			}
		}
		return null;
	}

	/**
	 * Discounted unit price. Never above the base price and never negative.
	 *
	 * @param float      $base Base unit price.
	 * @param array|null $tier Tier.
	 * @return float
	 */
	public static function unit_price( $base, $tier ) {
		$base = max( 0.0, (float) $base );
		if ( empty( $tier ) ) {
			return $base;
		}
		$value = (float) $tier['value'];
		switch ( $tier['type'] ) {
			case 'percent':
				$price = $base * ( 1 - min( 100.0, $value ) / 100 );
				break;
			case 'fixed_price':
				$price = min( $base, $value );
				break;
			case 'amount_off':
				$price = $base - $value;
				break;
			default:
				$price = $base;
		}
		return round( max( 0.0, $price ), 6 );
	}

	/**
	 * Savings in percent (0-100) for a tier against a base price.
	 *
	 * @param float $base Base unit price.
	 * @param array $tier Tier.
	 * @return float
	 */
	public static function savings_percent( $base, $tier ) {
		$base = (float) $base;
		if ( $base <= 0 || empty( $tier ) ) {
			return 0.0;
		}
		return round( ( $base - self::unit_price( $base, $tier ) ) / $base * 100, 2 );
	}

	/**
	 * Units still missing to reach the next tier.
	 *
	 * @param array $tiers Sanitized tiers.
	 * @param int   $qty   Quantity.
	 * @return int 0 when there is no next tier.
	 */
	public static function units_to_next( array $tiers, $qty ) {
		$next = self::next_tier( $tiers, $qty );
		return $next ? (int) $next['min'] - (int) $qty : 0;
	}
}
