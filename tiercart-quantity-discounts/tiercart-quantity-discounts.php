<?php
/**
 * Plugin Name: TierCart Quantity Discounts for WooCommerce
 * Plugin URI: https://md5to.com/plugins/tiercart/
 * Description: Tiered quantity discounts for WooCommerce: buy more, save more. Tier tables on product pages and "add X more to save" nudges in the cart.
 * Version: 1.0.0
 * Author: MD5TO
 * Author URI: https://md5to.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tiercart-quantity-discounts
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.9
 * WC tested up to: 9.6
 *
 * @package TierCart
 */

defined( 'ABSPATH' ) || exit;

define( 'TIERCART_VERSION', '1.0.0' );
define( 'TIERCART_FILE', __FILE__ );
define( 'TIERCART_DIR', plugin_dir_path( __FILE__ ) );
define( 'TIERCART_URL', plugin_dir_url( __FILE__ ) );
// Plugin page on md5to.com (also lists the separate Pro add-on).
define( 'TIERCART_INFO_URL', 'https://md5to.com/plugins/tiercart/' );
// WooCommerce capabilities (registered by WooCommerce).
define( 'TIERCART_CAP_MANAGE', 'manage_woocommerce' );
define( 'TIERCART_CAP_PRODUCTS', 'edit_products' );

require_once TIERCART_DIR . 'includes/class-tiercart-calculator.php';

/**
 * Declare compatibility with WooCommerce features.
 */
function tiercart_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'tiercart_declare_compatibility' );

/**
 * Boot the plugin once all plugins are loaded.
 */
function tiercart_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'tiercart_missing_wc_notice' );
		return;
	}

	require_once TIERCART_DIR . 'includes/class-tiercart-settings.php';
	require_once TIERCART_DIR . 'includes/class-tiercart-rules.php';
	require_once TIERCART_DIR . 'includes/class-tiercart-engine.php';
	require_once TIERCART_DIR . 'includes/class-tiercart-frontend.php';
	require_once TIERCART_DIR . 'includes/class-tiercart-store-api.php';
	require_once TIERCART_DIR . 'includes/class-tiercart-privacy.php';

	TierCart_Settings::init();
	TierCart_Engine::init();
	TierCart_Frontend::init();
	TierCart_Store_Api::init();
	TierCart_Privacy::init();

	if ( is_admin() ) {
		require_once TIERCART_DIR . 'includes/class-tiercart-admin.php';
		TierCart_Admin::init();
	}
}
add_action( 'plugins_loaded', 'tiercart_boot', 20 );

/**
 * Admin notice shown when WooCommerce is not active.
 */
function tiercart_missing_wc_notice() {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'TierCart Quantity Discounts for WooCommerce needs WooCommerce to be installed and active.', 'tiercart-quantity-discounts' ) . '</p></div>';
}

/**
 * Settings link on the plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function tiercart_action_links( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=products&section=tiercart' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'tiercart-quantity-discounts' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'tiercart_action_links' );
