<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Catalog {
    public static function init(): void {
        add_filter( 'woocommerce_get_price_html', array( self::class, 'price_html' ), 100, 2 );
        add_filter( 'woocommerce_is_purchasable', array( self::class, 'purchasable' ), 100, 2 );
        add_filter( 'woocommerce_variation_is_purchasable', array( self::class, 'purchasable' ), 100, 2 );
        add_filter( 'woocommerce_loop_add_to_cart_link', array( self::class, 'loop_button' ), 100 );
        add_action( 'wp', array( self::class, 'single_button' ) );
        add_filter( 'render_block', array( self::class, 'block_button' ), 100, 2 );
        add_filter( 'woocommerce_get_price_suffix', array( self::class, 'suffix' ), 100, 2 );
        add_action( 'woocommerce_shop_loop_item_title', array( self::class, 'case_label' ), 15 );
        add_action( 'woocommerce_single_product_summary', array( self::class, 'case_label' ), 6 );
        add_filter( 'woocommerce_product_data_tabs', array( self::class, 'tabs' ) );
        add_action( 'woocommerce_product_data_panels', array( self::class, 'panel' ) );
        add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
        // Gareth: prices hidden until the account is approved. Hiding the price HTML is not enough,
        // because the Store API (/wp-json/wc/store/v1/products) and product structured data read the raw price.
        foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_get_regular_price', 'woocommerce_product_get_sale_price',
            'woocommerce_product_variation_get_price', 'woocommerce_product_variation_get_regular_price', 'woocommerce_product_variation_get_sale_price' ) as $hook ) {
            add_filter( $hook, array( self::class, 'gate_price' ), 100 );
        }
        add_filter( 'woocommerce_structured_data_product', array( self::class, 'gate_structured_data' ), 100 );
    }

    /** True when prices must be withheld: front end / REST / AJAX for anyone who is not an approved trade account. */
    private static function withhold(): bool {
        if ( ( is_admin() && ! wp_doing_ajax() ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
            return false;
        }
        return ! FBD_Trade_Accounts::approved();
    }

    public static function gate_price( $price ) {
        return self::withhold() ? '' : $price;
    }

    public static function gate_structured_data( $data ) {
        if ( self::withhold() && is_array( $data ) ) {
            unset( $data['offers'] );
        }
        return $data;
    }

    public static function meta( WC_Product $product, string $key ): string {
        $value = $product->get_meta( $key, true );
        if ( '' === $value && $product->is_type( 'variation' ) ) {
            $parent = wc_get_product( $product->get_parent_id() );
            $value = $parent ? $parent->get_meta( $key, true ) : '';
        }
        return is_scalar( $value ) ? (string) $value : '';
    }

    public static function lines(): array {
        return array(
            'strips' => __( 'Breath Strips', 'fbd-trade' ),
            'tubes' => __( 'CoolCaps 18-pearl tubes', 'fbd-trade' ),
            'tin' => __( 'CoolCaps 40-pearl tin', 'fbd-trade' ),
            'twist' => __( 'CoolCaps CoolTwist', 'fbd-trade' ),
            'spray' => __( 'Mouth Spray', 'fbd-trade' ),
            'kit' => __( 'Pharmacy Counter Starter Kit', 'fbd-trade' ),
        );
    }

    public static function price_html( string $html, WC_Product $product ): string {
        if ( FBD_Trade_Accounts::approved() ) {
            return $html;
        }
        return '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '"><span class="fbd-price-lock">' . esc_html__( 'Log in to see trade prices', 'fbd-trade' ) . '</span></a>';
    }

    public static function purchasable( bool $purchasable, WC_Product $product ): bool {
        if ( ! FBD_Trade_Accounts::approved() ) {
            return false;
        }
        if ( 'FBD-DISPLAY' === $product->get_sku() ) {
            return 'publish' === $product->get_status();
        }
        return $purchasable;
    }

    public static function order_links(): string {
        return '<div class="fbd-order-links"><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in to order', 'fbd-trade' ) . '</a> <a href="' . esc_url( FBD_Trade_Settings::apply_url() ) . '">' . esc_html__( 'Apply for an account', 'fbd-trade' ) . '</a></div>';
    }

    public static function loop_button( string $html ): string {
        return FBD_Trade_Accounts::approved() ? $html : self::order_links();
    }

    public static function single_button(): void {
        if ( ! FBD_Trade_Accounts::approved() ) {
            remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
            add_action( 'woocommerce_single_product_summary', array( self::class, 'print_order_links' ), 30 );
        }
    }

    public static function print_order_links(): void {
        echo self::order_links(); // All dynamic values are escaped in order_links().
    }

    public static function block_button( string $html, array $block ): string {
        if ( ! FBD_Trade_Accounts::approved() && in_array( $block['blockName'] ?? '', array( 'woocommerce/product-button', 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' ), true ) ) {
            return self::order_links();
        }
        return $html;
    }

    public static function suffix( string $suffix, WC_Product $product ): string {
        if ( ! FBD_Trade_Accounts::approved() ) {
            return '';
        }
        if ( 'excl' === get_option( 'woocommerce_tax_display_shop' ) ) {
            return ' <small class="fbd-price-suffix">' . esc_html__( 'ex VAT', 'fbd-trade' ) . '</small>';
        }
        return $suffix;
    }

    public static function case_label(): void {
        global $product;
        if ( $product instanceof WC_Product ) {
            $label = self::meta( $product, '_fbd_case_label' );
            if ( $label ) {
                echo '<p class="fbd-case-label">' . esc_html( $label ) . '</p>';
            }
        }
    }

    public static function tabs( array $tabs ): array {
        $tabs['fbd_trade'] = array( 'label' => __( 'Trade', 'fbd-trade' ), 'target' => 'fbd-trade-product-data', 'priority' => 80 );
        return $tabs;
    }

    public static function panel(): void {
        echo '<div id="fbd-trade-product-data" class="panel woocommerce_options_panel hidden">';
        wp_nonce_field( 'fbd_trade_product', 'fbd_trade_product_nonce' );
        woocommerce_wp_select( array( 'id' => '_fbd_line', 'label' => __( 'Product line', 'fbd-trade' ), 'options' => array( '' => __( 'None', 'fbd-trade' ) ) + self::lines() ) );
        woocommerce_wp_text_input( array( 'id' => '_fbd_price5', 'label' => __( 'Tier case price, ex VAT (£)', 'fbd-trade' ), 'data_type' => 'price', 'description' => __( 'Leave empty for no tier. Variations inherit these trade fields unless they have their own meta.', 'fbd-trade' ) ) );
        woocommerce_wp_select( array( 'id' => '_fbd_display_group', 'label' => __( 'Display slot', 'fbd-trade' ), 'options' => array( '' => __( 'None', 'fbd-trade' ), 'spray' => __( 'Mouth Spray', 'fbd-trade' ), 'strips' => __( 'Breath Strips', 'fbd-trade' ), 'caps' => __( 'CoolCaps tubes or tin', 'fbd-trade' ) ) ) );
        woocommerce_wp_checkbox( array( 'id' => '_fbd_includes_display', 'label' => __( 'Includes a display', 'fbd-trade' ), 'description' => __( 'Enable for the Starter Kit.', 'fbd-trade' ) ) );
        woocommerce_wp_text_input( array( 'id' => '_fbd_case_label', 'label' => __( 'Case label', 'fbd-trade' ) ) );
        woocommerce_wp_text_input( array( 'id' => '_fbd_units', 'label' => __( 'Units per case', 'fbd-trade' ), 'type' => 'number', 'custom_attributes' => array( 'min' => '0', 'step' => '1' ) ) );
        woocommerce_wp_text_input( array( 'id' => '_fbd_rrp', 'label' => __( 'RRP per unit, inc VAT (£)', 'fbd-trade' ), 'data_type' => 'price' ) );
        echo '</div>';
    }

    public static function save( WC_Product $product ): void {
        $nonce = isset( $_POST['fbd_trade_product_nonce'] ) && is_string( $_POST['fbd_trade_product_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fbd_trade_product_nonce'] ) ) : '';
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_post', $product->get_id() ) || ! wp_verify_nonce( $nonce, 'fbd_trade_product' ) ) {
            return;
        }
        foreach ( array( '_fbd_line', '_fbd_price5', '_fbd_display_group', '_fbd_includes_display', '_fbd_case_label', '_fbd_units', '_fbd_rrp' ) as $key ) {
            $raw = isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) : '';
            $value = match ( $key ) {
                '_fbd_line' => isset( self::lines()[ $raw ] ) ? $raw : '',
                '_fbd_display_group' => in_array( $raw, array( 'spray', 'strips', 'caps' ), true ) ? $raw : '',
                '_fbd_includes_display' => 'yes' === $raw ? 'yes' : 'no',
                '_fbd_units' => '' === $raw ? '' : (string) absint( $raw ),
                '_fbd_price5', '_fbd_rrp' => '' === $raw ? '' : (string) max( 0, (float) wc_format_decimal( $raw, wc_get_price_decimals() ) ),
                default => $raw,
            };
            $product->update_meta_data( $key, $value );
        }
    }
}
