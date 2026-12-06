<?php
/**
 * Privacy policy text.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * TierCart stores no personal data; it only suggests policy text.
 */
class TierCart_Privacy {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/**
	 * Suggested privacy policy content.
	 */
	public static function policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'TierCart Quantity Discounts for WooCommerce calculates quantity discounts from the contents of the shopping cart. It does not store personal data, does not set its own cookies and does not send data to external services.', 'tiercart-quantity-discounts' ) . '</p>';
		wp_add_privacy_policy_content( 'TierCart Quantity Discounts for WooCommerce', wp_kses_post( $text ) );
	}
}
