<?php
/**
 * Product editor panel for tiers.
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
class TierCart_Admin {

	/**
	 * User meta key for the dismissed upgrade box.
	 */
	const DISMISS_META = 'tiercart_upsell_dismissed';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_tiercart_dismiss_upsell', array( __CLASS__, 'dismiss_upsell' ) );
	}

	/**
	 * Admin assets on product edit screens.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$screen     = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_product = $screen && 'product' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		$is_own     = $screen && false !== strpos( (string) $screen->id, 'tiercart' );
		if ( ! $is_product && ! $is_own ) {
			return;
		}
		wp_enqueue_style( 'tiercart-admin', TIERCART_URL . 'assets/css/tiercart-admin.css', array(), TIERCART_VERSION );
		wp_enqueue_script( 'tiercart-admin', TIERCART_URL . 'assets/js/tiercart-admin.js', array(), TIERCART_VERSION, true );
	}

	/**
	 * Add the product data tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['tiercart'] = array(
			'label'    => __( 'Volume discounts', 'tiercart-quantity-discounts' ),
			'target'   => 'tiercart_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Labels for tier types.
	 *
	 * @return array
	 */
	public static function type_labels() {
		return array(
			'percent'     => __( 'Percent off', 'tiercart-quantity-discounts' ),
			'amount_off'  => __( 'Amount off each unit', 'tiercart-quantity-discounts' ),
			'fixed_price' => __( 'Fixed price each unit', 'tiercart-quantity-discounts' ),
		);
	}

	/**
	 * One tier row.
	 *
	 * @param string $name  Field name prefix.
	 * @param string $index Row index.
	 * @param array  $tier  Tier values.
	 * @return string
	 */
	public static function tier_row( $name, $index, $tier ) {
		$min   = isset( $tier['min'] ) ? (string) $tier['min'] : '';
		$type  = isset( $tier['type'] ) ? (string) $tier['type'] : 'percent';
		$value = isset( $tier['value'] ) ? wc_format_localized_decimal( $tier['value'] ) : '';
		$base  = $name . '[' . $index . ']';

		$html  = '<tr class="tiercart-tier-row">';
		$html .= '<td><input type="number" min="2" step="1" name="' . esc_attr( $base . '[min]' ) . '" value="' . esc_attr( $min ) . '" aria-label="' . esc_attr__( 'Minimum quantity', 'tiercart-quantity-discounts' ) . '" /></td>';
		$html .= '<td><select name="' . esc_attr( $base . '[type]' ) . '" aria-label="' . esc_attr__( 'Discount type', 'tiercart-quantity-discounts' ) . '">';
		foreach ( self::type_labels() as $key => $label ) {
			$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $type, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></td>';
		$html .= '<td><input type="text" class="wc_input_decimal" name="' . esc_attr( $base . '[value]' ) . '" value="' . esc_attr( $value ) . '" aria-label="' . esc_attr__( 'Value', 'tiercart-quantity-discounts' ) . '" /></td>';
		$html .= '<td><button type="button" class="button-link tiercart-remove-row">' . esc_html__( 'Remove', 'tiercart-quantity-discounts' ) . '</button></td>';
		$html .= '</tr>';
		return $html;
	}

	/**
	 * Tier editor table with add button.
	 *
	 * @param string $name  Field name prefix.
	 * @param array  $tiers Tiers.
	 * @return string
	 */
	public static function tier_editor( $name, $tiers ) {
		$html  = '<div class="tiercart-tier-editor" data-name="' . esc_attr( $name ) . '">';
		$html .= '<table class="widefat striped tiercart-tier-table"><thead><tr>';
		$html .= '<th>' . esc_html__( 'Minimum quantity', 'tiercart-quantity-discounts' ) . '</th>';
		$html .= '<th>' . esc_html__( 'Discount type', 'tiercart-quantity-discounts' ) . '</th>';
		$html .= '<th>' . esc_html__( 'Value', 'tiercart-quantity-discounts' ) . '</th>';
		$html .= '<th><span class="screen-reader-text">' . esc_html__( 'Actions', 'tiercart-quantity-discounts' ) . '</span></th>';
		$html .= '</tr></thead><tbody>';
		$i     = 0;
		foreach ( $tiers as $tier ) {
			$html .= self::tier_row( $name, (string) $i, $tier );
			++$i;
		}
		if ( 0 === $i ) {
			$html .= self::tier_row( $name, '0', array() );
		}
		$html .= '</tbody></table>';
		$html .= '<p><button type="button" class="button tiercart-add-row">' . esc_html__( 'Add tier', 'tiercart-quantity-discounts' ) . '</button></p>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Allowed HTML for the editor output.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$common = array(
			'class'      => true,
			'name'       => true,
			'value'      => true,
			'type'       => true,
			'aria-label' => true,
			'data-name'  => true,
		);
		return array(
			'div'    => $common,
			'table'  => $common,
			'thead'  => array(),
			'tbody'  => array(),
			'tr'     => $common,
			'th'     => $common,
			'td'     => $common,
			'span'   => $common,
			'p'      => $common,
			'input'  => array_merge(
				$common,
				array(
					'min'  => true,
					'step' => true,
				)
			),
			'select' => $common,
			'option' => array(
				'value'    => true,
				'selected' => true,
			),
			'button' => $common,
			'label'  => array( 'for' => true ),
			'a'      => array(
				'href'   => true,
				'class'  => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Product panel.
	 */
	public static function panel() {
		global $post;
		$tiers = $post ? TierCart_Rules::product_tiers( $post->ID ) : array();
		echo '<div id="tiercart_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group tiercart-panel">';
		wp_nonce_field( 'tiercart_save_tiers', 'tiercart_tiers_nonce' );
		echo '<p>' . esc_html__( 'Set the quantity at which each discount starts. The best tier reached applies to every unit of this product in the cart.', 'tiercart-quantity-discounts' ) . '</p>';
		echo wp_kses( self::tier_editor( 'tiercart_tiers', $tiers ), self::allowed_html() );
		echo '<p class="description">' . esc_html__( 'Percent off: 10 means ten percent off. Amount off: discount per unit in store currency. Fixed price: the unit price paid from that quantity.', 'tiercart-quantity-discounts' ) . '</p>';
		self::upsell();
		echo '</div></div>';
	}

	/**
	 * Small, dismissible note about the separate Pro add-on.
	 */
	public static function upsell() {
		if ( get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=tiercart_dismiss_upsell' ), 'tiercart_dismiss_upsell' );
		echo '<div class="tiercart-upsell"><p>';
		echo esc_html__( 'Need store-wide or category rules, wholesale role tiers, schedules or cart total tiers? They are available in a separate Pro add-on.', 'tiercart-quantity-discounts' ) . ' ';
		echo '<a href="' . esc_url( TIERCART_INFO_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Learn more', 'tiercart-quantity-discounts' ) . '</a> &middot; ';
		echo '<a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', 'tiercart-quantity-discounts' ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * Dismiss the Pro box for the current user.
	 */
	public static function dismiss_upsell() {
		check_admin_referer( 'tiercart_dismiss_upsell' );
		if ( ! current_user_can( TIERCART_CAP_PRODUCTS ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tiercart-quantity-discounts' ) );
		}
		update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Read posted tier rows from a field name.
	 *
	 * @param mixed $raw Raw posted rows (already unslashed).
	 * @return array
	 */
	public static function read_posted_tiers( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$rows = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$rows[] = array(
				'min'   => isset( $row['min'] ) ? absint( $row['min'] ) : 0,
				'type'  => isset( $row['type'] ) ? sanitize_key( $row['type'] ) : 'percent',
				'value' => isset( $row['value'] ) ? wc_format_decimal( sanitize_text_field( $row['value'] ) ) : '',
			);
		}
		return TierCart_Calculator::sanitize_tiers( $rows );
	}

	/**
	 * Save tiers on product save.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save( $product ) {
		if ( ! isset( $_POST['tiercart_tiers_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tiercart_tiers_nonce'] ) ), 'tiercart_save_tiers' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		// Each field is sanitized in read_posted_tiers().
		$raw   = isset( $_POST['tiercart_tiers'] ) ? wp_unslash( $_POST['tiercart_tiers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tiers = self::read_posted_tiers( $raw );
		if ( empty( $tiers ) ) {
			$product->delete_meta_data( TierCart_Rules::META );
		} else {
			$product->update_meta_data( TierCart_Rules::META, $tiers );
		}
	}
}
