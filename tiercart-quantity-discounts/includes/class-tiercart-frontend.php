<?php
/**
 * Storefront output: tier table, classic cart nudge, crossed-out prices, block cart container.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class TierCart_Frontend {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_before_add_to_cart_form', array( __CLASS__, 'product_table' ) );
		add_shortcode( 'tiercart_tiers', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_before_cart_table', array( __CLASS__, 'classic_nudges' ) );
		add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'cart_item_price' ), 20, 3 );
		add_filter( 'render_block', array( __CLASS__, 'render_cart_block' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register assets; they are enqueued only where needed.
	 */
	public static function register_assets() {
		wp_register_style( 'tiercart', TIERCART_URL . 'assets/css/tiercart.css', array(), TIERCART_VERSION );
		wp_register_script( 'tiercart-product', TIERCART_URL . 'assets/js/tiercart-product.js', array(), TIERCART_VERSION, true );
		wp_register_script( 'tiercart-blocks', TIERCART_URL . 'assets/js/tiercart-blocks.js', array( 'wp-data' ), TIERCART_VERSION, true );
	}

	/**
	 * Tier table HTML for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function table_html( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$resolved = TierCart_Rules::resolve( $product );
		$tiers    = $resolved['tiers'];
		if ( empty( $tiers ) ) {
			return '';
		}
		$base = (float) $product->get_price();
		if ( $base <= 0 ) {
			return '';
		}
		$is_variable = $product->is_type( 'variable' );

		wp_enqueue_style( 'tiercart' );
		wp_enqueue_script( 'tiercart-product' );

		$title = TierCart_Settings::get( 'table_title' );
		$html  = '<div class="tiercart-tiers">';
		if ( '' !== $title ) {
			$html .= '<p class="tiercart-tiers__title">' . esc_html( $title ) . '</p>';
		}
		if ( ! empty( $resolved['label'] ) && ! empty( $resolved['group'] ) ) {
			/* translators: %s: rule or category name. */
			$html .= '<p class="tiercart-tiers__note">' . esc_html( sprintf( __( 'Mix and match: every item from "%s" counts toward the tier.', 'tiercart-quantity-discounts' ), $resolved['label'] ) ) . '</p>';
		}
		$html .= '<table class="tiercart-tiers__table"><thead><tr>';
		$html .= '<th scope="col">' . esc_html__( 'Quantity', 'tiercart-quantity-discounts' ) . '</th>';
		$html .= '<th scope="col">' . esc_html( $is_variable ? __( 'Price each (from)', 'tiercart-quantity-discounts' ) : __( 'Price each', 'tiercart-quantity-discounts' ) ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'You save', 'tiercart-quantity-discounts' ) . '</th>';
		$html .= '</tr></thead><tbody>';

		$first = (int) $tiers[0]['min'];
		$html .= '<tr data-min="1" data-max="' . esc_attr( (string) ( $first - 1 ) ) . '">';
		$html .= '<td>' . esc_html( 1 === $first - 1 ? '1' : '1 - ' . ( $first - 1 ) ) . '</td>';
		$html .= '<td>' . wp_kses_post( wc_price( wc_get_price_to_display( $product, array( 'price' => $base ) ) ) ) . '</td>';
		$html .= '<td>&mdash;</td></tr>';

		$count = count( $tiers );
		foreach ( $tiers as $i => $tier ) {
			$max   = ( $i + 1 < $count ) ? (int) $tiers[ $i + 1 ]['min'] - 1 : 0;
			$range = $max > (int) $tier['min'] ? $tier['min'] . ' - ' . $max : ( $max === (int) $tier['min'] ? (string) $tier['min'] : $tier['min'] . '+' );
			$unit  = TierCart_Calculator::unit_price( $base, $tier );
			$html .= '<tr data-min="' . esc_attr( (string) $tier['min'] ) . '" data-max="' . esc_attr( (string) $max ) . '">';
			$html .= '<td>' . esc_html( $range ) . '</td>';
			$html .= '<td>' . wp_kses_post( wc_price( wc_get_price_to_display( $product, array( 'price' => $unit ) ) ) ) . '</td>';
			$html .= '<td>' . esc_html( TierCart_Engine::discount_label( $base, $tier ) ) . '</td>';
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';

		/**
		 * Filter the tier table HTML.
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 * @param array      $tiers   Tiers.
		 */
		return apply_filters( 'tiercart_table_html', $html, $product, $tiers );
	}

	/**
	 * Print the table on single product pages.
	 */
	public static function product_table() {
		global $product;
		if ( ! TierCart_Settings::enabled( 'show_table' ) || ! $product instanceof WC_Product ) {
			return;
		}
		echo self::table_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in table_html().
	}

	/**
	 * Shortcode [tiercart_tiers id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'tiercart_tiers' );
		$id   = absint( $atts['id'] );
		if ( ! $id ) {
			global $product;
			$target = $product instanceof WC_Product ? $product : null;
		} else {
			$target = wc_get_product( $id );
		}
		return $target ? self::table_html( $target ) : '';
	}

	/**
	 * Classic cart nudges, printed inside the cart form so they refresh after quantity updates.
	 */
	public static function classic_nudges() {
		wp_enqueue_style( 'tiercart' );
		foreach ( TierCart_Engine::nudges() as $nudge ) {
			echo '<div class="woocommerce-info tiercart-nudge" role="status">' . esc_html( $nudge['message'] ) . '</div>';
		}
	}

	/**
	 * Crossed out original price in the classic cart.
	 *
	 * @param string $price_html Price HTML.
	 * @param array  $item       Cart item.
	 * @param string $key        Cart item key.
	 * @return string
	 */
	public static function cart_item_price( $price_html, $item, $key ) {
		if ( ! TierCart_Settings::enabled( 'show_savings' ) || empty( $item['data'] ) || ! WC()->cart ) {
			return $price_html;
		}
		$analysis = TierCart_Engine::analyze( WC()->cart );
		if ( empty( $analysis['items'][ $key ] ) ) {
			return $price_html;
		}
		$row = $analysis['items'][ $key ];
		if ( $row['price'] >= $row['base'] ) {
			return $price_html;
		}
		$original = wc_get_price_to_display( $item['data'], array( 'price' => $row['base'] ) );
		$current  = wc_get_price_to_display( $item['data'], array( 'price' => $row['price'] ) );
		return wc_format_sale_price( $original, $current );
	}

	/**
	 * Add a nudge container above the Cart block and load the small renderer.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Block.
	 * @return string
	 */
	public static function render_cart_block( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'woocommerce/cart' !== $block['blockName'] || ! TierCart_Settings::enabled( 'show_nudge' ) ) {
			return $content;
		}
		wp_enqueue_style( 'tiercart' );
		wp_enqueue_script( 'tiercart-blocks' );
		return '<div class="tiercart-blocks-nudge" aria-live="polite"></div>' . $content;
	}
}
