<?php
/**
 * Settings section under WooCommerce > Settings > Products > TierCart.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings registration and access.
 */
class TierCart_Settings {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'settings' ), 10, 2 );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'show_table'       => 'yes',
			'table_title'      => __( 'Buy more, save more', 'tiercart-quantity-discounts' ),
			'show_nudge'       => 'yes',
			/* translators: Do not translate the placeholders in curly braces. */
			'nudge_text'       => __( 'Add {qty} more to save {discount} on {product}.', 'tiercart-quantity-discounts' ),
			'show_savings'     => 'yes',
			'count_variations' => 'yes',
			'delete_data'      => 'no',
		);
	}

	/**
	 * Read one setting.
	 *
	 * @param string $key Setting key without prefix.
	 * @return string
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		$value    = get_option( 'tiercart_' . $key, $default );
		if ( '' === $value && in_array( $key, array( 'table_title', 'nudge_text' ), true ) ) {
			$value = $default;
		}
		return (string) $value;
	}

	/**
	 * Read a yes/no setting.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function enabled( $key ) {
		return 'yes' === self::get( $key );
	}

	/**
	 * Register the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function add_section( $sections ) {
		$sections['tiercart'] = __( 'Volume discounts (TierCart)', 'tiercart-quantity-discounts' );
		return $sections;
	}

	/**
	 * Settings fields.
	 *
	 * @param array  $settings Settings.
	 * @param string $section  Current section.
	 * @return array
	 */
	public static function settings( $settings, $section ) {
		if ( 'tiercart' !== $section ) {
			return $settings;
		}
		$d = self::defaults();

		$intro = __( 'Set tiers on each product (Product data > Volume discounts). TierCart changes the unit price in the cart, so it works with the classic cart and the Cart and Checkout blocks.', 'tiercart-quantity-discounts' );

		return array(
			array(
				'title' => __( 'TierCart volume discounts', 'tiercart-quantity-discounts' ),
				'type'  => 'title',
				'desc'  => $intro,
				'id'    => 'tiercart_options',
			),
			array(
				'title'   => __( 'Tier table', 'tiercart-quantity-discounts' ),
				'desc'    => __( 'Show the tier table on product pages', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_show_table',
				'type'    => 'checkbox',
				'default' => $d['show_table'],
			),
			array(
				'title'   => __( 'Table title', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_table_title',
				'type'    => 'text',
				'default' => $d['table_title'],
			),
			array(
				'title'   => __( 'Cart nudge', 'tiercart-quantity-discounts' ),
				'desc'    => __( 'Tell shoppers how many more units unlock the next tier', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_show_nudge',
				'type'    => 'checkbox',
				'default' => $d['show_nudge'],
			),
			array(
				'title'    => __( 'Nudge text', 'tiercart-quantity-discounts' ),
				'desc'     => __( 'Placeholders: {qty}, {product}, {discount}.', 'tiercart-quantity-discounts' ),
				'id'       => 'tiercart_nudge_text',
				'type'     => 'text',
				'default'  => $d['nudge_text'],
				'css'      => 'min-width:420px;',
				'desc_tip' => false,
			),
			array(
				'title'   => __( 'Show savings', 'tiercart-quantity-discounts' ),
				'desc'    => __( 'Show the original price crossed out next to the discounted price in the classic cart', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_show_savings',
				'type'    => 'checkbox',
				'default' => $d['show_savings'],
			),
			array(
				'title'   => __( 'Variations', 'tiercart-quantity-discounts' ),
				'desc'    => __( 'Count all variations of the same product together (for example 2 red + 1 blue = 3)', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_count_variations',
				'type'    => 'checkbox',
				'default' => $d['count_variations'],
			),
			array(
				'title'   => __( 'Uninstall', 'tiercart-quantity-discounts' ),
				'desc'    => __( 'Delete all TierCart data (product tiers) when the plugin is deleted', 'tiercart-quantity-discounts' ),
				'id'      => 'tiercart_delete_data',
				'type'    => 'checkbox',
				'default' => $d['delete_data'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'tiercart_options',
			),
		);
	}
}
