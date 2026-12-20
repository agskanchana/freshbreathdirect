<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Accounts {
    private static array $values = array();
    private static array $errors = array();
    private static bool $submitted = false;

    public static function init(): void {
        add_shortcode( 'fbd_trade_apply', array( self::class, 'form' ) );
        add_shortcode( 'fbd_trade_status', array( self::class, 'status_box' ) );
        add_action( 'template_redirect', array( self::class, 'process' ) );
        add_action( 'woocommerce_account_content', array( self::class, 'notice' ), 5 );
        add_action( 'woocommerce_before_single_product', array( self::class, 'notice' ), 5 );
        add_action( 'woocommerce_before_shop_loop', array( self::class, 'notice' ), 5 );
    }

    public static function approved( int $user_id = 0 ): bool {
        $user_id = $user_id ?: get_current_user_id();
        if ( ! $user_id ) {
            return false;
        }
        $user = get_userdata( $user_id );
        return $user && ( user_can( $user, 'manage_woocommerce' ) || in_array( 'administrator', $user->roles, true ) || in_array( 'shop_manager', $user->roles, true ) || 'approved' === get_user_meta( $user_id, 'fbd_trade_status', true ) );
    }

    public static function fields(): array {
        // Field names and business types match the approved application mockup.
        return array(
            'business_name' => array( 'label' => __( 'Business or pharmacy name', 'fbd-trade' ), 'required' => true, 'autocomplete' => 'organization' ),
            'business_type' => array( 'label' => __( 'Business type', 'fbd-trade' ), 'required' => true, 'type' => 'select' ),
            'contact_name' => array( 'label' => __( 'Contact name', 'fbd-trade' ), 'required' => true, 'autocomplete' => 'name' ),
            'job_title' => array( 'label' => __( 'Job title', 'fbd-trade' ), 'autocomplete' => 'organization-title' ),
            'email' => array( 'label' => __( 'Work email address', 'fbd-trade' ), 'required' => true, 'type' => 'email', 'autocomplete' => 'email' ),
            'phone' => array( 'label' => __( 'Phone number', 'fbd-trade' ), 'required' => true, 'type' => 'tel', 'autocomplete' => 'tel' ),
            'companies_house' => array( 'label' => __( 'Companies House number', 'fbd-trade' ) ),
            'vat_number' => array( 'label' => __( 'VAT number', 'fbd-trade' ) ),
            'address1' => array( 'label' => __( 'Address line 1', 'fbd-trade' ), 'required' => true, 'autocomplete' => 'address-line1' ),
            'address2' => array( 'label' => __( 'Address line 2', 'fbd-trade' ), 'autocomplete' => 'address-line2' ),
            'town' => array( 'label' => __( 'Town or city', 'fbd-trade' ), 'required' => true, 'autocomplete' => 'address-level2' ),
            'postcode' => array( 'label' => __( 'Postcode', 'fbd-trade' ), 'required' => true, 'autocomplete' => 'postal-code' ),
            'website' => array( 'label' => __( 'Website', 'fbd-trade' ), 'type' => 'url' ),
            'source' => array( 'label' => __( 'How did you hear about us?', 'fbd-trade' ) ),
            'terms' => array( 'label' => __( 'Trade terms and privacy policy accepted', 'fbd-trade' ), 'required' => true, 'type' => 'checkbox' ),
        );
    }

    public static function types(): array {
        return array( 'Pharmacy', 'Dental practice', 'Independent retailer', 'Convenience store', 'Other' );
    }

    public static function clean_fields( array $raw ): array {
        $data = array();
        foreach ( self::fields() as $key => $field ) {
            $value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
            $data[ $key ] = match ( $key ) {
                'email' => sanitize_email( $value ),
                'website' => esc_url_raw( $value, array( 'http', 'https' ) ),
                'terms' => '1' === $value ? '1' : '',
                'companies_house', 'vat_number' => strtoupper( (string) preg_replace( '/\s+/', '', sanitize_text_field( $value ) ) ),
                'postcode' => strtoupper( sanitize_text_field( $value ) ),
                default => sanitize_text_field( $value ),
            };
        }
        if ( $data['postcode'] ) {
            $data['postcode'] = wc_format_postcode( $data['postcode'], 'GB' );
        }
        return $data;
    }

    public static function validate( array $data ): array {
        $errors = array();
        foreach ( self::fields() as $key => $field ) {
            if ( ! empty( $field['required'] ) && '' === ( $data[ $key ] ?? '' ) ) {
                $errors[] = sprintf( __( 'Please complete: %s.', 'fbd-trade' ), $field['label'] );
            }
        }
        if ( ! in_array( $data['business_type'], self::types(), true ) ) {
            $errors[] = __( 'Please select a business type.', 'fbd-trade' );
        }
        if ( ! is_email( $data['email'] ) ) {
            $errors[] = __( 'Please enter a valid email address.', 'fbd-trade' );
        }
        if ( '' === $data['companies_house'] && '' === $data['vat_number'] ) {
            $errors[] = __( 'Please provide either your Companies House number or your VAT number.', 'fbd-trade' );
        }
        if ( $data['companies_house'] && ! preg_match( '/^[A-Z0-9]{8}$/D', $data['companies_house'] ) ) {
            $errors[] = __( 'The Companies House number must contain 8 letters or digits.', 'fbd-trade' );
        }
        if ( $data['vat_number'] && ! preg_match( '/^(?:GB)?(?:[0-9]{9}|[0-9]{12})$/D', $data['vat_number'] ) ) {
            $errors[] = __( 'Please enter a UK VAT number with 9 or 12 digits, optionally starting GB.', 'fbd-trade' );
        }
        $postcode = (string) preg_replace( '/\s+/', '', $data['postcode'] );
        if ( ! preg_match( '/^(?:GIR0AA|(?:[A-PR-UWYZ][0-9][0-9A-HJKPSTUW]?|[A-PR-UWYZ][A-HK-Y][0-9][0-9ABEHMNPRVWXY]?)[0-9][ABD-HJLNP-UW-Z]{2})$/D', $postcode ) ) {
            $errors[] = __( 'Please enter a valid UK postcode.', 'fbd-trade' );
        }
        return array_unique( $errors );
    }

    public static function process(): void {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['fbd_trade_application'] ) ) {
            return;
        }
        // This action intentionally permits guests. The nonce and rate limit protect the public application.
        $nonce = isset( $_POST['fbd_trade_nonce'] ) && is_string( $_POST['fbd_trade_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fbd_trade_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'fbd_trade_apply' ) || is_user_logged_in() ) {
            self::$errors[] = __( 'Please reload the application page while logged out and try again.', 'fbd-trade' );
            return;
        }
        nocache_headers();
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
        // Do not trust forwarded headers or store an IP address in plain text.
        $key = 'fbd_trade_rate_' . wp_hash( $ip );
        $rate = get_transient( $key );
        $rate = is_array( $rate ) ? $rate : array( 'count' => 0, 'until' => time() + HOUR_IN_SECONDS );
        if ( (int) ( $rate['count'] ?? 0 ) >= 3 ) {
            self::$errors[] = __( 'We have received several applications from this connection. Please try again in an hour.', 'fbd-trade' );
            return;
        }
        $rate['count'] = (int) ( $rate['count'] ?? 0 ) + 1;
        $rate['until'] = (int) ( $rate['until'] ?? time() + HOUR_IN_SECONDS );
        set_transient( $key, $rate, max( 1, $rate['until'] - time() ) );
        $trap = $_POST['fbd_trade_fax'] ?? '';
        if ( ! is_string( $trap ) || '' !== trim( $trap ) ) {
            self::$errors[] = __( 'Your application could not be submitted. Please try again.', 'fbd-trade' );
            return;
        }
        self::$values = self::clean_fields( wp_unslash( $_POST ) );
        self::$errors = self::validate( self::$values );
        if ( email_exists( self::$values['email'] ) ) {
            self::$errors[] = __( 'There is already an account with that email address. Please log in or reset your password.', 'fbd-trade' );
        }
        if ( self::$errors ) {
            return;
        }
        $email = self::$values['email'];
        $base = sanitize_user( str_replace( '@', '.', $email ), true );
        $base = substr( $base ?: 'trade', 0, 45 );
        $login = $base;
        $counter = 1;
        while ( username_exists( $login ) ) {
            $login = $base . '.' . $counter++;
        }
        $name = preg_split( '/\s+/', self::$values['contact_name'], 2 );
        $user_id = wp_insert_user( array(
            'user_login' => $login,
            'user_email' => $email,
            'user_pass' => wp_generate_password( 32, true, true ),
            'display_name' => self::$values['contact_name'],
            'first_name' => $name[0] ?? '',
            'last_name' => $name[1] ?? '',
            'role' => 'customer',
        ) );
        if ( is_wp_error( $user_id ) ) {
            self::$errors[] = __( 'We could not create your account. Please try again or contact us.', 'fbd-trade' );
            return;
        }
        self::save_fields( (int) $user_id, self::$values );
        update_user_meta( $user_id, 'fbd_trade_status', 'pending' );
        update_user_meta( $user_id, 'fbd_trade_applied_at', gmdate( 'c' ) );
        FBD_Trade_Emails::application( (int) $user_id );
        FBD_Trade_Emails::applicant( (int) $user_id, 'submitted' );
        self::$submitted = true;
        self::$values = array();
    }

    public static function save_fields( int $user_id, array $data ): void {
        foreach ( self::fields() as $key => $field ) {
            update_user_meta( $user_id, 'fbd_trade_' . $key, $data[ $key ] ?? '' );
        }
        $name = preg_split( '/\s+/', $data['contact_name'] ?? '', 2 );
        $address = array(
            'company' => $data['business_name'] ?? '',
            'first_name' => $name[0] ?? '', 'last_name' => $name[1] ?? '',
            'phone' => $data['phone'] ?? '', 'address_1' => $data['address1'] ?? '',
            'address_2' => $data['address2'] ?? '', 'city' => $data['town'] ?? '',
            'postcode' => $data['postcode'] ?? '', 'country' => 'GB', 'state' => '',
        );
        foreach ( array( 'billing_', 'shipping_' ) as $prefix ) {
            foreach ( $address as $key => $value ) {
                update_user_meta( $user_id, $prefix . $key, $value );
            }
        }
        update_user_meta( $user_id, 'billing_email', $data['email'] ?? '' );
    }

    public static function form(): string {
        if ( is_user_logged_in() ) {
            return self::status_box();
        }
        $values = self::$values;
        $errors = self::$errors;
        $submitted = self::$submitted;
        ob_start();
        include FBD_TRADE_PATH . 'templates/application-form.php';
        return (string) ob_get_clean();
    }

    public static function status_box(): string {
        if ( ! is_user_logged_in() ) {
            return '<div class="fbd-trade-status"><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in to your trade account', 'fbd-trade' ) . '</a></div>';
        }
        $status = (string) get_user_meta( get_current_user_id(), 'fbd_trade_status', true );
        if ( self::approved() ) {
            $business = (string) get_user_meta( get_current_user_id(), 'fbd_trade_business_name', true );
            $message = sprintf( __( 'Logged in as %s, approved', 'fbd-trade' ), $business ?: wp_get_current_user()->display_name );
        } else {
            $message = match ( $status ) {
                'pending' => __( 'Pending', 'fbd-trade' ),
                'suspended' => __( 'Your trade account is paused. Please contact us.', 'fbd-trade' ),
                'rejected' => __( "We can't open a trade account at the moment", 'fbd-trade' ),
                default => __( 'A trade account must be approved before you can order.', 'fbd-trade' ),
            };
        }
        return '<div class="fbd-trade-status" role="status">' . esc_html( $message ) . '</div>';
    }

    public static function notice(): void {
        if ( self::approved() ) {
            return;
        }
        $status = (string) get_user_meta( get_current_user_id(), 'fbd_trade_status', true );
        $message = match ( $status ) {
            'pending' => __( "Your application is being checked. We'll email you as soon as it's approved.", 'fbd-trade' ),
            'suspended' => __( 'Your trade account is paused. Please contact us.', 'fbd-trade' ),
            default => '',
        };
        if ( $message ) {
            echo '<div class="fbd-trade-notice" role="status">' . esc_html( $message ) . '</div>';
        }
    }
}
