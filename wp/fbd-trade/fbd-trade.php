<?php
/**
 * Plugin Name: Fresh Breath Direct Trade
 * Description: Approved trade accounts, case pricing and order rules for Fresh Breath Direct.
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * Text Domain: fbd-trade
 */

defined( 'ABSPATH' ) || exit;

define( 'FBD_TRADE_VERSION', '1.0.0' );
define( 'FBD_TRADE_PATH', plugin_dir_path( __FILE__ ) );
define( 'FBD_TRADE_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', 'fbd_trade_declare_compatibility' );
function fbd_trade_declare_compatibility(): void {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
}

add_action( 'plugins_loaded', 'fbd_trade_init', 20 );
function fbd_trade_init(): void {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'fbd_trade_missing_woocommerce' );
        return;
    }
    foreach ( array( 'settings', 'emails', 'accounts', 'admin', 'catalog', 'cart', 'blocks' ) as $file ) {
        require_once FBD_TRADE_PATH . 'includes/class-fbd-trade-' . $file . '.php';
    }
    FBD_Trade_Settings::init();
    FBD_Trade_Accounts::init();
    FBD_Trade_Admin::init();
    FBD_Trade_Catalog::init();
    FBD_Trade_Cart::init();
    FBD_Trade_Blocks::init();
}

function fbd_trade_missing_woocommerce(): void {
    if ( current_user_can( 'activate_plugins' ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html__( 'Fresh Breath Direct Trade requires WooCommerce to be active.', 'fbd-trade' ) . '</p></div>';
    }
}
