<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Settings {
    public static function defaults(): array {
        return array(
            'admin_email' => 'info@freshbreathdirect.co.uk',
            'apply_page' => 0,
            'mov' => 50,
            'tier_qty' => 5,
            'tier_scope' => 'line',
            'free_delivery' => 75,
        );
    }

    public static function get( string $key ) {
        $stored = get_option( 'fbd_trade_settings', array() );
        $settings = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
        return $settings[ $key ] ?? null;
    }

    public static function init(): void {
        add_action( 'admin_menu', array( self::class, 'menu' ) );
        add_action( 'admin_post_fbd_trade_save_settings', array( self::class, 'save' ) );
    }

    public static function menu(): void {
        add_submenu_page( 'woocommerce', __( 'Trade settings', 'fbd-trade' ), __( 'Trade', 'fbd-trade' ), 'manage_woocommerce', 'fbd-trade', array( self::class, 'page' ) );
    }

    public static function apply_url(): string {
        $page_id = absint( self::get( 'apply_page' ) );
        if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
            return (string) get_permalink( $page_id );
        }
        // Discover the published shortcode page without direct SQL.
        $pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => '[fbd_trade_apply', 'numberposts' => -1 ) );
        foreach ( $pages as $page ) {
            if ( has_shortcode( $page->post_content, 'fbd_trade_apply' ) ) {
                return (string) get_permalink( $page );
            }
        }
        return wc_get_page_permalink( 'myaccount' );
    }

    public static function page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__( 'Trade settings', 'fbd-trade' ) . '</h1>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'fbd_trade_save_settings', 'fbd_trade_nonce' );
        echo '<input type="hidden" name="action" value="fbd_trade_save_settings"><table class="form-table"><tbody>';
        self::input( 'admin_email', __( 'Admin notification email', 'fbd-trade' ), 'email' );
        echo '<tr><th><label for="fbd-apply-page">' . esc_html__( 'Apply page', 'fbd-trade' ) . '</label></th><td>';
        wp_dropdown_pages( array( 'name' => 'fbd_trade_settings[apply_page]', 'id' => 'fbd-apply-page', 'selected' => absint( self::get( 'apply_page' ) ), 'show_option_none' => __( 'Find the shortcode page automatically', 'fbd-trade' ), 'option_none_value' => 0 ) );
        echo '</td></tr>';
        self::input( 'mov', __( 'Minimum order, ex VAT (£)', 'fbd-trade' ), 'number' );
        self::input( 'tier_qty', __( 'Tier quantity (cases)', 'fbd-trade' ), 'number' );
        echo '<tr><th><label for="fbd-tier-scope">' . esc_html__( 'Tier scope', 'fbd-trade' ) . '</label></th><td><select id="fbd-tier-scope" name="fbd_trade_settings[tier_scope]">';
        foreach ( array( 'line' => __( 'Per product line', 'fbd-trade' ), 'order' => __( 'All tiered lines in the order', 'fbd-trade' ) ) as $value => $label ) {
            echo '<option value="' . esc_attr( $value ) . '" ' . selected( self::get( 'tier_scope' ), $value, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select></td></tr>';
        self::input( 'free_delivery', __( 'Free-delivery notice threshold, ex VAT (£)', 'fbd-trade' ), 'number' );
        echo '</tbody></table><p>' . esc_html__( 'Match the delivery threshold to the WooCommerce free-shipping method. These settings do not create shipping methods or tax rates.', 'fbd-trade' ) . '</p>';
        submit_button();
        echo '</form></div>';
    }

    private static function input( string $key, string $label, string $type ): void {
        $step = 'tier_qty' === $key ? '1' : '0.01';
        echo '<tr><th><label for="fbd-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input id="fbd-' . esc_attr( $key ) . '" name="fbd_trade_settings[' . esc_attr( $key ) . ']" type="' . esc_attr( $type ) . '" value="' . esc_attr( (string) self::get( $key ) ) . '"';
        if ( 'number' === $type ) {
            echo ' min="' . esc_attr( 'tier_qty' === $key ? '1' : '0' ) . '" step="' . esc_attr( $step ) . '"';
        }
        echo ' required></td></tr>';
    }

    public static function save(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You cannot change trade settings.', 'fbd-trade' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( 'fbd_trade_save_settings', 'fbd_trade_nonce' );
        $raw = isset( $_POST['fbd_trade_settings'] ) && is_array( $_POST['fbd_trade_settings'] ) ? wp_unslash( $_POST['fbd_trade_settings'] ) : array();
        $settings = self::defaults();
        foreach ( $settings as $key => $default ) {
            $value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : (string) $default;
            $settings[ $key ] = match ( $key ) {
                'admin_email' => is_email( $value ) ? sanitize_email( $value ) : $default,
                'apply_page' => absint( $value ),
                'tier_qty' => max( 1, absint( $value ) ),
                'tier_scope' => in_array( $value, array( 'line', 'order' ), true ) ? $value : 'line',
                default => max( 0, (float) wc_format_decimal( $value, 2 ) ),
            };
        }
        update_option( 'fbd_trade_settings', $settings, false );
        wp_safe_redirect( admin_url( 'admin.php?page=fbd-trade&updated=1' ) );
        exit;
    }
}
