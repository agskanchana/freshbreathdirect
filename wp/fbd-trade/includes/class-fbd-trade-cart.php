<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Cart {
    private static bool $syncing = false;
    private static bool $adding_display = false;
    private static ?int $display_id = null;

    public static function init(): void {
        add_action( 'woocommerce_before_calculate_totals', array( self::class, 'sync_display' ), 10 );
        add_action( 'woocommerce_before_calculate_totals', array( self::class, 'prices' ), 20 );
        foreach ( array( 'woocommerce_add_to_cart', 'woocommerce_cart_item_removed', 'woocommerce_cart_item_restored', 'woocommerce_after_cart_item_quantity_update', 'woocommerce_cart_loaded_from_session' ) as $hook ) {
            add_action( $hook, array( self::class, 'resync' ), 20, 0 );
        }
        add_filter( 'woocommerce_add_to_cart_validation', array( self::class, 'validate_add' ), 100, 4 );
        add_filter( 'woocommerce_add_cart_item_data', array( self::class, 'secure_item_data' ), 100, 3 );
        add_action( 'woocommerce_store_api_validate_add_to_cart', array( self::class, 'validate_store_add' ), 100, 2 );
        add_action( 'woocommerce_check_cart_items', array( self::class, 'classic_validation' ), 0 );
        add_action( 'woocommerce_checkout_process', array( self::class, 'classic_validation' ) );
        add_action( 'woocommerce_checkout_create_order', array( self::class, 'classic_order_backstop' ), 100, 2 );
        add_action( 'woocommerce_store_api_cart_errors', array( self::class, 'store_errors' ), 10, 2 );
        add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( self::class, 'store_checkout' ), 100, 2 );
        add_action( 'woocommerce_before_cart', array( self::class, 'progress' ) );
        add_filter( 'woocommerce_package_rates', array( self::class, 'shipping_rates' ), 100 );
        add_filter( 'woocommerce_get_item_data', array( self::class, 'item_data' ), 20, 2 );
        add_filter( 'woocommerce_cart_item_quantity', array( self::class, 'quantity_html' ), 100, 3 );
        add_filter( 'woocommerce_cart_item_remove_link', array( self::class, 'remove_html' ), 100, 2 );
        add_filter( 'woocommerce_store_api_product_quantity_editable', array( self::class, 'quantity_editable' ), 100, 3 );
        add_filter( 'woocommerce_store_api_product_quantity_minimum', array( self::class, 'quantity_limit' ), 100, 3 );
        add_filter( 'woocommerce_store_api_product_quantity_maximum', array( self::class, 'quantity_limit' ), 100, 3 );
        add_filter( 'woocommerce_update_cart_validation', array( self::class, 'validate_quantity' ), 100, 4 );
        add_filter( 'woocommerce_cart_item_name', array( self::class, 'item_name' ), 100, 3 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'order_item' ), 20, 4 );
    }

    public static function cart(): ?WC_Cart {
        return WC()->cart instanceof WC_Cart ? WC()->cart : null;
    }

    public static function display_id(): int {
        if ( null !== self::$display_id ) {
            return self::$display_id;
        }
        $cached = absint( get_option( 'fbd_trade_display_product_id', 0 ) );
        $product = $cached ? wc_get_product( $cached ) : false;
        if ( ! $product || 'FBD-DISPLAY' !== $product->get_sku() ) {
            $cached = (int) wc_get_product_id_by_sku( 'FBD-DISPLAY' );
            update_option( 'fbd_trade_display_product_id', $cached, false );
        }
        self::$display_id = $cached;
        return $cached;
    }

    public static function is_display( array $item ): bool {
        $product = $item['data'] ?? null;
        return $product instanceof WC_Product && 'FBD-DISPLAY' === $product->get_sku();
    }

    private static function tier( WC_Product $product ): ?float {
        $value = FBD_Trade_Catalog::meta( $product, '_fbd_price5' );
        $line = FBD_Trade_Catalog::meta( $product, '_fbd_line' );
        return '' !== $value && is_numeric( $value ) && (float) $value >= 0 && isset( FBD_Trade_Catalog::lines()[ $line ] ) ? (float) $value : null;
    }

    public static function counts( WC_Cart $cart ): array {
        $counts = array();
        foreach ( $cart->get_cart() as $item ) {
            $product = $item['data'] ?? null;
            if ( self::is_display( $item ) || ! $product instanceof WC_Product || null === self::tier( $product ) ) {
                continue;
            }
            // calcOrder(): only tiered cases count, and flavours share their product line.
            $line = FBD_Trade_Catalog::meta( $product, '_fbd_line' );
            $counts[ $line ] = ( $counts[ $line ] ?? 0 ) + (int) ( $item['quantity'] ?? 0 );
        }
        return $counts;
    }

    public static function prices( WC_Cart $cart ): void {
        $counts = self::counts( $cart );
        $total = array_sum( $counts );
        $threshold = max( 1, (int) FBD_Trade_Settings::get( 'tier_qty' ) );
        foreach ( $cart->get_cart() as $key => $item ) {
            $product = $item['data'] ?? null;
            if ( ! $product instanceof WC_Product ) {
                continue;
            }
            // Distinct cart rows must not share a mutable product object.
            $product = clone $product;
            $cart->cart_contents[ $key ]['data'] = $product;
            $cart->cart_contents[ $key ]['fbd_trade_tier_applied'] = false;
            if ( self::is_display( $item ) ) {
                $product->set_price( 0 );
                continue;
            }
            $tier = self::tier( $product );
            $line = FBD_Trade_Catalog::meta( $product, '_fbd_line' );
            $quantity = 'order' === FBD_Trade_Settings::get( 'tier_scope' ) ? $total : ( $counts[ $line ] ?? 0 );
            // Reload the current catalogue price on EVERY pass, including a drop below the tier.
            $original = wc_get_product( $product->get_id() );
            if ( $original ) {
                $product->set_price( $original->get_price( 'edit' ) );
            }
            if ( FBD_Trade_Accounts::approved() && null !== $tier && $quantity >= $threshold ) {
                $product->set_price( $tier );
                $cart->cart_contents[ $key ]['fbd_trade_tier_applied'] = true;
            }
        }
    }

    public static function display_state( WC_Cart $cart ): array {
        $groups = array( 'spray' => 0, 'strips' => 0, 'caps' => 0 );
        $kits = 0;
        $cases = 0;
        foreach ( $cart->get_cart() as $item ) {
            $product = $item['data'] ?? null;
            if ( ! $product instanceof WC_Product || self::is_display( $item ) ) {
                continue;
            }
            $quantity = max( 0, (int) ( $item['quantity'] ?? 0 ) );
            $cases += $quantity;
            $line = FBD_Trade_Catalog::meta( $product, '_fbd_line' );
            $group = FBD_Trade_Catalog::meta( $product, '_fbd_display_group' );
            // Gareth: free display when 1+ outer each of spray, strips and CoolCaps tubes/tin.
            if ( isset( $groups[ $group ] ) && ( 'caps' !== $group || in_array( $line, array( 'tubes', 'tin' ), true ) ) && ! in_array( $line, array( 'twist', 'kit' ), true ) ) {
                $groups[ $group ] += $quantity;
            }
            if ( 'yes' === FBD_Trade_Catalog::meta( $product, '_fbd_includes_display' ) ) {
                $kits += $quantity;
            }
        }
        $mix = $groups['spray'] >= 1 && $groups['strips'] >= 1 && $groups['caps'] >= 1;
        // Gareth: displays do not stack for kit + mix; multiple kits still get multiple displays.
        $quantity = max( $kits, $mix ? 1 : 0 );
        return array( 'groups' => $groups, 'kits' => $kits, 'cases' => $cases, 'mix' => $mix, 'quantity' => $quantity );
    }

    public static function resync(): void {
        $cart = self::cart();
        if ( $cart ) {
            self::sync_display( $cart );
        }
    }

    public static function sync_display( WC_Cart $cart ): void {
        if ( self::$syncing ) {
            return;
        }
        self::$syncing = true;
        try {
            // Store API validates purchasability before its cart-error action. Clear stale
            // carts here too, so a logged-out or suspended session cannot retain its goods.
            if ( ! FBD_Trade_Accounts::approved() ) {
                if ( ! $cart->is_empty() ) {
                    $cart->empty_cart();
                }
                return;
            }
            $state = self::display_state( $cart );
            $wanted = $state['quantity'];
            $kept = false;
            foreach ( $cart->get_cart() as $key => $item ) {
                if ( ! self::is_display( $item ) ) {
                    continue;
                }
                if ( ! $wanted || $kept || empty( $item['fbd_free_display'] ) ) {
                    $cart->remove_cart_item( $key );
                    continue;
                }
                $kept = true;
                $item['data']->set_price( 0 );
                if ( (int) $item['quantity'] !== $wanted ) {
                    $cart->set_quantity( $key, $wanted, false );
                }
            }
            if ( $wanted && ! $kept && self::display_id() ) {
                self::$adding_display = true;
                try {
                    $cart->add_to_cart( self::display_id(), $wanted, 0, array(), array( 'fbd_free_display' => 1 ) );
                } finally {
                    self::$adding_display = false;
                }
            }
        } finally {
            self::$syncing = false;
        }
    }

    private static function add_error( int $product_id, int $variation_id = 0 ): string {
        if ( ! FBD_Trade_Accounts::approved() ) {
            return __( 'Please log in with an approved trade account to order.', 'fbd-trade' );
        }
        $product = wc_get_product( $variation_id ?: $product_id );
        if ( $product && 'FBD-DISPLAY' === $product->get_sku() && ! self::$adding_display ) {
            return __( 'The free counter display is added automatically to qualifying orders.', 'fbd-trade' );
        }
        return '';
    }

    public static function validate_add( bool $valid, int $product_id, $quantity, int $variation_id = 0 ): bool {
        $error = self::add_error( $product_id, $variation_id );
        if ( $error ) {
            self::notice_once( $error );
            return false;
        }
        return $valid;
    }

    public static function secure_item_data( array $data, int $product_id, int $variation_id ): array {
        // WC_Cart::add_to_cart() itself does not run add_to_cart_validation.
        $error = self::add_error( $product_id, $variation_id );
        if ( $error ) {
            throw new Exception( $error );
        }
        unset( $data['fbd_free_display'], $data['fbd_trade_tier_applied'] );
        if ( self::$adding_display ) {
            $data['fbd_free_display'] = 1;
        }
        return $data;
    }

    public static function validate_store_add( WC_Product $product, array $request ): void {
        $error = self::add_error( $product->get_id() );
        if ( $error ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fbd_trade_add', $error, 403 );
        }
    }

    public static function goods_total( WC_Cart $cart ): float {
        $total = 0.0;
        foreach ( $cart->get_cart() as $item ) {
            if ( ! self::is_display( $item ) ) {
                $total += (float) ( $item['line_total'] ?? 0 );
            }
        }
        // WooCommerce line_total is after coupons and excludes VAT, shipping and fees.
        return (float) wc_format_decimal( $total, wc_get_price_decimals() );
    }

    public static function money( float $amount ): string {
        return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
    }

    public static function minimum_message( float $total ): string {
        $minimum = (float) FBD_Trade_Settings::get( 'mov' );
        if ( $total + 0.00001 >= $minimum ) {
            return '';
        }
        return sprintf( __( 'Trade orders have a %1$s minimum (ex VAT). Add %2$s more to check out.', 'fbd-trade' ), self::money( $minimum ), self::money( max( 0, $minimum - $total ) ) );
    }

    private static function notice_once( string $message ): void {
        if ( ! wc_has_notice( $message, 'error' ) ) {
            wc_add_notice( $message, 'error' );
        }
    }

    public static function classic_validation(): void {
        $cart = self::cart();
        if ( ! $cart || $cart->is_empty() ) {
            return;
        }
        if ( ! FBD_Trade_Accounts::approved() ) {
            $cart->empty_cart();
            self::notice_once( __( 'Please log in with an approved trade account to order.', 'fbd-trade' ) );
            return;
        }
        $message = self::minimum_message( self::goods_total( $cart ) );
        if ( $message ) {
            self::notice_once( $message );
        }
    }

    public static function store_errors( WP_Error $errors, $cart = null ): void {
        $cart = $cart instanceof WC_Cart ? $cart : self::cart();
        if ( ! $cart || $cart->is_empty() ) {
            return;
        }
        if ( ! FBD_Trade_Accounts::approved() ) {
            $cart->empty_cart();
            $errors->add( 'fbd_trade_approval', __( 'Please log in with an approved trade account to order.', 'fbd-trade' ) );
            return;
        }
        $message = self::minimum_message( self::goods_total( $cart ) );
        if ( $message ) {
            $errors->add( 'fbd_trade_minimum', $message );
        }
    }

    private static function order_error( WC_Order $order ): string {
        if ( ! FBD_Trade_Accounts::approved() ) {
            return __( 'Please log in with an approved trade account to order.', 'fbd-trade' );
        }
        $total = 0.0;
        foreach ( $order->get_items( 'line_item' ) as $item ) {
            $product = $item->get_product();
            if ( $item->get_meta( '_fbd_free_display', true ) || ( $product && 'FBD-DISPLAY' === $product->get_sku() ) ) {
                continue;
            }
            $total += (float) $item->get_total();
        }
        return self::minimum_message( (float) wc_format_decimal( $total, wc_get_price_decimals() ) );
    }

    public static function classic_order_backstop( WC_Order $order, array $data ): void {
        $error = self::order_error( $order );
        if ( $error ) {
            throw new Exception( $error );
        }
    }

    public static function store_checkout( WC_Order $order, WP_REST_Request $request ): void {
        $cart = self::cart();
        if ( $cart ) {
            $cart->calculate_totals();
        }
        $error = self::order_error( $order );
        if ( ! $error && $cart ) {
            $error = self::minimum_message( self::goods_total( $cart ) );
        }
        if ( $error ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'fbd_trade_checkout', $error, 400 );
        }
    }

    public static function shipping_rates( array $rates ): array {
        $free = false;
        foreach ( $rates as $rate ) {
            if ( 'free_shipping' === $rate->get_method_id() ) {
                $free = true;
                break;
            }
        }
        if ( $free ) {
            foreach ( $rates as $key => $rate ) {
                if ( 'flat_rate' === $rate->get_method_id() ) {
                    unset( $rates[ $key ] );
                }
            }
        }
        return $rates;
    }

    public static function display_message( WC_Cart $cart ): string {
        $state = self::display_state( $cart );
        if ( $state['mix'] ) {
            return __( 'Free counter display unit included with your order.', 'fbd-trade' );
        }
        if ( $state['kits'] ) {
            return __( 'Your Pharmacy Counter Starter Kit includes a free counter display unit.', 'fbd-trade' );
        }
        if ( ! $state['cases'] ) {
            return '';
        }
        $missing = array();
        foreach ( array( 'spray' => __( 'a Mouth Spray outer', 'fbd-trade' ), 'strips' => __( 'a Breath Strips outer', 'fbd-trade' ), 'caps' => __( 'a CoolCaps tube or tin outer', 'fbd-trade' ) ) as $group => $label ) {
            if ( ! $state['groups'][ $group ] ) {
                $missing[] = $label;
            }
        }
        return match ( count( $missing ) ) {
            1 => sprintf( __( "You're 1 outer away from a free counter display: add %s.", 'fbd-trade' ), $missing[0] ),
            2 => sprintf( __( 'You\'re 2 outers away from a free counter display: add %1$s and %2$s.', 'fbd-trade' ), $missing[0], $missing[1] ),
            default => __( 'Add 1 outer each of Mouth Spray, Breath Strips and CoolCaps (tubes or tin) for a free counter display.', 'fbd-trade' ),
        };
    }

    public static function progress_messages( WC_Cart $cart ): array {
        if ( $cart->is_empty() || ! FBD_Trade_Accounts::approved() ) {
            return array();
        }
        $messages = array();
        $total = self::goods_total( $cart );
        $delivery = (float) FBD_Trade_Settings::get( 'free_delivery' );
        if ( $total < $delivery ) {
            $messages[] = sprintf( __( 'Add %s more (ex VAT) for free next-day delivery.', 'fbd-trade' ), self::money( $delivery - $total ) );
        }
        $display = self::display_message( $cart );
        if ( $display ) {
            $messages[] = $display;
        }
        return $messages;
    }

    public static function progress(): void {
        $cart = self::cart();
        if ( ! $cart || $cart->is_empty() || ! FBD_Trade_Accounts::approved() ) {
            return;
        }
        $messages = self::progress_messages( $cart );
        $minimum = self::minimum_message( self::goods_total( $cart ) );
        if ( $minimum ) {
            array_unshift( $messages, $minimum );
        }
        foreach ( $messages as $message ) {
            echo '<p class="fbd-cart-progress" role="status">' . esc_html( $message ) . '</p>';
        }
    }

    public static function item_data( array $data, array $item ): array {
        $product = $item['data'] ?? null;
        if ( self::is_display( $item ) || ! $product instanceof WC_Product || ! FBD_Trade_Accounts::approved() ) {
            return $data;
        }
        $label = FBD_Trade_Catalog::meta( $product, '_fbd_case_label' );
        if ( $label ) {
            $data[] = array( 'key' => __( 'Case', 'fbd-trade' ), 'value' => esc_html( $label ) );
        }
        $data[] = array( 'key' => __( 'Case price', 'fbd-trade' ), 'value' => esc_html( self::money( (float) $product->get_price() ) . ' ' . __( 'ex VAT', 'fbd-trade' ) ) );
        $tier = self::tier( $product );
        if ( null === $tier ) {
            return $data;
        }
        $threshold = max( 1, (int) FBD_Trade_Settings::get( 'tier_qty' ) );
        if ( ! empty( $item['fbd_trade_tier_applied'] ) ) {
            $data[] = array( 'key' => __( 'Trade pricing', 'fbd-trade' ), 'value' => esc_html( sprintf( __( '%d+ cases price', 'fbd-trade' ), $threshold ) ) );
        } else {
            $cart = self::cart();
            $counts = $cart ? self::counts( $cart ) : array();
            $line = FBD_Trade_Catalog::meta( $product, '_fbd_line' );
            $order_scope = 'order' === FBD_Trade_Settings::get( 'tier_scope' );
            $quantity = $order_scope ? array_sum( $counts ) : ( $counts[ $line ] ?? 0 );
            $need = $threshold - $quantity;
            if ( $quantity > 0 && $need > 0 ) {
                $line_name = FBD_Trade_Catalog::lines()[ $line ] ?? $product->get_name();
                $hint = $order_scope
                    ? sprintf( _n( 'Add %1$d more tiered case to your order for %2$s a case of %3$s', 'Add %1$d more tiered cases to your order for %2$s a case of %3$s', $need, 'fbd-trade' ), $need, self::money( $tier ), $line_name )
                    : sprintf( _n( 'Add %1$d more case of %2$s for %3$s a case', 'Add %1$d more cases of %2$s for %3$s a case', $need, 'fbd-trade' ), $need, $line_name, self::money( $tier ) );
                $data[] = array( 'key' => __( 'Trade pricing', 'fbd-trade' ), 'value' => esc_html( $hint ) );
            }
        }
        return $data;
    }

    public static function quantity_html( string $html, string $key, array $item ): string {
        return self::is_display( $item ) ? '<span class="fbd-display-quantity">' . esc_html( (string) ( $item['quantity'] ?? 0 ) ) . '</span>' : $html;
    }

    public static function remove_html( string $html, string $key ): string {
        $cart = self::cart();
        $item = $cart ? $cart->get_cart_item( $key ) : array();
        return self::is_display( is_array( $item ) ? $item : array() ) ? '' : $html;
    }

    public static function quantity_editable( bool $editable, WC_Product $product, $item = null ): bool {
        return 'FBD-DISPLAY' === $product->get_sku() ? false : $editable;
    }

    public static function quantity_limit( $value, WC_Product $product, $item = null ) {
        if ( 'FBD-DISPLAY' === $product->get_sku() && is_array( $item ) ) {
            $cart = self::cart();
            return $cart ? max( 1, self::display_state( $cart )['quantity'] ) : max( 1, (int) ( $item['quantity'] ?? 1 ) );
        }
        return $value;
    }

    public static function validate_quantity( bool $valid, string $key, array $item, $quantity ): bool {
        if ( self::is_display( $item ) && (int) $quantity !== (int) ( $item['quantity'] ?? 0 ) ) {
            self::notice_once( __( 'The free counter display quantity is managed automatically.', 'fbd-trade' ) );
            return false;
        }
        return $valid;
    }

    public static function item_name( string $name, array $item, string $key ): string {
        return self::is_display( $item ) ? esc_html__( 'Free counter display unit', 'fbd-trade' ) : $name;
    }

    public static function order_item( WC_Order_Item_Product $item, string $key, array $values, WC_Order $order ): void {
        if ( self::is_display( $values ) ) {
            $item->set_name( __( 'Free counter display unit', 'fbd-trade' ) );
            $item->set_subtotal( 0 );
            $item->set_total( 0 );
            $item->set_taxes( array( 'total' => array(), 'subtotal' => array() ) );
            $item->add_meta_data( '_fbd_free_display', 1, true );
        }
    }
}
