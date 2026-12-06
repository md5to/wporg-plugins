<?php
/**
 * Store API (Cart and Checkout blocks) extension data.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exposes nudges and savings under cart.extensions.tiercart.
 */
class TierCart_Store_Api {

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			self::register();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'register' ) );
		}
	}

	/**
	 * Register endpoint data.
	 */
	public static function register() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! class_exists( '\Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'tiercart',
				'data_callback'   => array( __CLASS__, 'data' ),
				'schema_callback' => array( __CLASS__, 'schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Data for the cart response.
	 *
	 * @return array
	 */
	public static function data() {
		$cart    = function_exists( 'WC' ) ? WC()->cart : null;
		$nudges  = array();
		$savings = '';
		if ( $cart ) {
			foreach ( TierCart_Engine::nudges( $cart ) as $nudge ) {
				$nudges[] = array(
					'message' => (string) $nudge['message'],
					'missing' => (int) $nudge['missing'],
				);
			}
			$saved = TierCart_Engine::savings( $cart );
			if ( $saved > 0 ) {
				$price = html_entity_decode( wp_strip_all_tags( wc_price( $saved ) ), ENT_QUOTES, 'UTF-8' );
				/* translators: %s: amount saved. */
				$savings = sprintf( __( 'You are saving %s with volume discounts.', 'tiercart-quantity-discounts' ), $price );
			}
		}
		return array(
			'nudges'  => $nudges,
			'savings' => $savings,
		);
	}

	/**
	 * Schema.
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'nudges'  => array(
				'description' => __( 'Messages telling the shopper how to reach the next tier.', 'tiercart-quantity-discounts' ),
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
				'items'       => array(
					'type'       => 'object',
					'properties' => array(
						'message' => array( 'type' => 'string' ),
						'missing' => array( 'type' => 'integer' ),
					),
				),
			),
			'savings' => array(
				'description' => __( 'Savings summary text.', 'tiercart-quantity-discounts' ),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}
}
