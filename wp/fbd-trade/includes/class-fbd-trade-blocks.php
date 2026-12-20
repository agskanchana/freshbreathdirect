<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Blocks {
    private static bool $registered = false;

    public static function init(): void {
        add_action( 'woocommerce_blocks_loaded', array( self::class, 'register_data' ) );
        if ( did_action( 'woocommerce_blocks_loaded' ) ) {
            self::register_data();
        }
        add_action( 'wp_enqueue_scripts', array( self::class, 'scripts' ), 30 );
    }

    public static function register_data(): void {
        if ( self::$registered || ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
            return;
        }
        self::$registered = true;
        woocommerce_store_api_register_endpoint_data( array(
            'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
            'namespace' => 'fbd_trade',
            'data_callback' => array( self::class, 'cart_data' ),
            'schema_callback' => array( self::class, 'cart_schema' ),
            'schema_type' => ARRAY_A,
        ) );
        woocommerce_store_api_register_endpoint_data( array(
            'endpoint' => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
            'namespace' => 'fbd_trade',
            'data_callback' => array( self::class, 'item_data' ),
            'schema_callback' => array( self::class, 'item_schema' ),
            'schema_type' => ARRAY_A,
        ) );
    }

    public static function cart_data(): array {
        $cart = FBD_Trade_Cart::cart();
        return array( 'messages' => $cart ? FBD_Trade_Cart::progress_messages( $cart ) : array() );
    }

    public static function cart_schema(): array {
        return array( 'messages' => array( 'description' => __( 'Trade delivery and free-display progress.', 'fbd-trade' ), 'type' => 'array', 'items' => array( 'type' => 'string' ), 'readonly' => true ) );
    }

    public static function item_data( array $item ): array {
        return array( 'free_display' => FBD_Trade_Cart::is_display( $item ) );
    }

    public static function item_schema(): array {
        return array( 'free_display' => array( 'description' => __( 'Automatically managed free counter display.', 'fbd-trade' ), 'type' => 'boolean', 'readonly' => true ) );
    }

    public static function scripts(): void {
        $page = get_queried_object();
        $has_blocks = $page instanceof WP_Post && ( has_block( 'woocommerce/cart', $page ) || has_block( 'woocommerce/checkout', $page ) );
        // Cart/checkout blocks can also live in a block theme template or synced pattern.
        if ( ! is_cart() && ! is_checkout() && ! $has_blocks ) {
            return;
        }
        wp_enqueue_script( 'fbd-trade-blocks', FBD_TRADE_URL . 'assets/blocks.js', array( 'wc-blocks-checkout', 'wp-element', 'wp-plugins', 'wp-i18n' ), FBD_TRADE_VERSION, true );
        wp_set_script_translations( 'fbd-trade-blocks', 'fbd-trade' );
    }
}
