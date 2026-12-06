<?php
/**
 * Applies tier prices to the cart.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart engine. Hooked to woocommerce_before_calculate_totals, which runs for the classic cart,
 * the Cart and Checkout blocks (Store API) and the mini-cart.
 */
class TierCart_Engine {

	/**
	 * Original unit prices for the product objects seen in this request, keyed by object id.
	 *
	 * @var array
	 */
	private static $base = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply' ), 20 );
	}

	/**
	 * Base (undiscounted) price of a cart product object.
	 *
	 * @param WC_Product $product Product object in the cart.
	 * @return float
	 */
	public static function base_price( $product ) {
		$id = spl_object_id( $product );
		if ( ! isset( self::$base[ $id ] ) ) {
			self::$base[ $id ] = (float) $product->get_price( 'edit' );
		}
		return self::$base[ $id ];
	}

	/**
	 * Analyze a cart: groups, reached tiers and per item prices.
	 *
	 * @param WC_Cart $cart Cart.
	 * @return array array( 'items' => array, 'groups' => array ).
	 */
	public static function analyze( $cart ) {
		$items  = array();
		$groups = array();
		if ( ! $cart || ! is_callable( array( $cart, 'get_cart' ) ) ) {
			return compact( 'items', 'groups' );
		}
		$together = TierCart_Settings::enabled( 'count_variations' );

		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
				continue;
			}
			/**
			 * Skip a cart item (for example items priced by another plugin).
			 *
			 * @param bool  $skip Skip.
			 * @param array $item Cart item.
			 */
			if ( apply_filters( 'tiercart_skip_item', false, $item ) ) {
				continue;
			}
			$product  = $item['data'];
			$resolved = TierCart_Rules::resolve( $product );
			if ( empty( $resolved['tiers'] ) ) {
				continue;
			}
			$group = $resolved['group'];
			if ( null === $group || '' === $group ) {
				$group = $together ? 'p_' . (int) $item['product_id'] : 'i_' . $key;
			}
			if ( ! isset( $groups[ $group ] ) ) {
				$groups[ $group ] = array(
					'qty'   => 0,
					'tiers' => $resolved['tiers'],
					'label' => $resolved['label'] ? $resolved['label'] : $product->get_title(),
					'base'  => self::base_price( $product ),
				);
			}
			$groups[ $group ]['qty'] += (int) $item['quantity'];
			$items[ $key ]            = array(
				'group' => $group,
				'base'  => self::base_price( $product ),
			);
		}

		foreach ( $groups as $g => $group ) {
			$groups[ $g ]['tier'] = TierCart_Calculator::find_tier( $group['tiers'], $group['qty'] );
			$groups[ $g ]['next'] = TierCart_Calculator::next_tier( $group['tiers'], $group['qty'] );
		}
		foreach ( $items as $key => $row ) {
			$tier                   = $groups[ $row['group'] ]['tier'];
			$items[ $key ]['tier']  = $tier;
			$items[ $key ]['price'] = TierCart_Calculator::unit_price( $row['base'], $tier );
		}
		return compact( 'items', 'groups' );
	}

	/**
	 * Set discounted prices on the cart items.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function apply( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$analysis = self::analyze( $cart );
		$contents = $cart->get_cart();
		foreach ( $analysis['items'] as $key => $row ) {
			if ( isset( $contents[ $key ]['data'] ) ) {
				$contents[ $key ]['data']->set_price( $row['price'] );
			}
		}
	}

	/**
	 * Human savings label for a tier, always as a percentage of the base price.
	 *
	 * @param float $base Base price.
	 * @param array $tier Tier.
	 * @return string
	 */
	public static function discount_label( $base, $tier ) {
		$pct      = TierCart_Calculator::savings_percent( $base, $tier );
		$decimals = ( floor( $pct ) === $pct ) ? 0 : 1;
		return number_format_i18n( $pct, $decimals ) . '%';
	}

	/**
	 * Nudge messages for the current cart.
	 *
	 * @param WC_Cart|null $cart Cart.
	 * @return array List of array( 'message' => string, 'missing' => int ).
	 */
	public static function nudges( $cart = null ) {
		if ( null === $cart && function_exists( 'WC' ) && WC()->cart ) {
			$cart = WC()->cart;
		}
		$nudges = array();
		if ( ! $cart || ! TierCart_Settings::enabled( 'show_nudge' ) ) {
			return $nudges;
		}
		$analysis = self::analyze( $cart );
		$template = TierCart_Settings::get( 'nudge_text' );
		foreach ( $analysis['groups'] as $group ) {
			if ( empty( $group['next'] ) ) {
				continue;
			}
			$missing  = (int) $group['next']['min'] - (int) $group['qty'];
			$nudges[] = array(
				'message' => strtr(
					$template,
					array(
						'{qty}'      => (string) $missing,
						'{product}'  => wp_strip_all_tags( $group['label'] ),
						'{discount}' => self::discount_label( $group['base'], $group['next'] ),
					)
				),
				'missing' => $missing,
			);
		}

		/**
		 * Filter the nudges shown in the cart.
		 *
		 * @param array   $nudges Nudges.
		 * @param WC_Cart $cart   Cart.
		 */
		return apply_filters( 'tiercart_nudges', $nudges, $cart );
	}

	/**
	 * Total saved through tiers in the current cart (in store prices, before tax display).
	 *
	 * @param WC_Cart|null $cart Cart.
	 * @return float
	 */
	public static function savings( $cart = null ) {
		if ( null === $cart && function_exists( 'WC' ) && WC()->cart ) {
			$cart = WC()->cart;
		}
		if ( ! $cart ) {
			return 0.0;
		}
		$total    = 0.0;
		$analysis = self::analyze( $cart );
		$contents = $cart->get_cart();
		foreach ( $analysis['items'] as $key => $row ) {
			$qty    = isset( $contents[ $key ]['quantity'] ) ? (int) $contents[ $key ]['quantity'] : 0;
			$total += max( 0, $row['base'] - $row['price'] ) * $qty;
		}
		return $total;
	}
}
