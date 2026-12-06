<?php
/**
 * Finds which tiers apply to a product.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tier resolution.
 */
class TierCart_Rules {

	/**
	 * Product meta key holding the tiers.
	 */
	const META = '_tiercart_tiers';

	/**
	 * Tiers saved on a product (parent product for variations).
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function product_tiers( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}
		return TierCart_Calculator::sanitize_tiers( $product->get_meta( self::META, true ) );
	}

	/**
	 * Parent ID for variations, own ID otherwise.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function base_id( $product ) {
		$parent = (int) $product->get_parent_id();
		return $parent > 0 ? $parent : (int) $product->get_id();
	}

	/**
	 * Resolve the tiers for a product.
	 *
	 * Returns array( 'tiers' => array, 'group' => string|null, 'label' => string|null, 'source' => string ).
	 * A null group means quantities are counted per product (core behaviour).
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array
	 */
	public static function resolve( $product ) {
		$result = array(
			'tiers'  => self::product_tiers( self::base_id( $product ) ),
			'group'  => null,
			'label'  => null,
			'source' => 'product',
		);

		/**
		 * Filter the tiers resolved for a product. Add-ons can use this to supply other rules (for example store-wide or category rules).
		 *
		 * @param array      $result  Resolution.
		 * @param WC_Product $product Product.
		 */
		$result = apply_filters( 'tiercart_resolve_tiers', $result, $product );

		$result['tiers'] = TierCart_Calculator::sanitize_tiers( isset( $result['tiers'] ) ? $result['tiers'] : array() );
		return $result;
	}
}
