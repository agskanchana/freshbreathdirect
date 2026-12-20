<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Emails {
    private static function send( string $to, string $subject, string $template, array $data ): bool {
        ob_start();
        include FBD_TRADE_PATH . 'templates/emails/' . $template . '.php';
        $body = (string) ob_get_clean();
        $message = WC()->mailer()->wrap_message( $subject, $body );
        $sent = wp_mail( $to, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) );
        if ( ! $sent ) {
            wc_get_logger()->error( 'Trade email could not be sent: ' . $template, array( 'source' => 'fbd-trade' ) );
        }
        return $sent;
    }

    public static function application( int $user_id ): bool {
        $data = array();
        foreach ( FBD_Trade_Accounts::fields() as $key => $field ) {
            $data['fields'][ $key ] = array( 'label' => $field['label'], 'value' => (string) get_user_meta( $user_id, 'fbd_trade_' . $key, true ) );
        }
        $data['approve_url'] = FBD_Trade_Admin::decision_url( $user_id, 'approve', true );
        $data['reject_url'] = FBD_Trade_Admin::decision_url( $user_id, 'reject', true );
        $data['profile_url'] = admin_url( 'user-edit.php?user_id=' . $user_id );
        $data['ch_url'] = add_query_arg( 'q', $data['fields']['companies_house']['value'], 'https://find-and-update.company-information.service.gov.uk/search' );
        $data['vat_url'] = 'https://www.gov.uk/check-uk-vat-number';
        $subject = sprintf( __( 'New trade application: %s', 'fbd-trade' ), $data['fields']['business_name']['value'] );
        return self::send( (string) FBD_Trade_Settings::get( 'admin_email' ), $subject, 'admin-application', $data );
    }

    public static function reset_url( WP_User $user ) {
        $key = get_password_reset_key( $user );
        if ( is_wp_error( $key ) ) {
            return $key;
        }
        // Match WooCommerce's customer-reset-password email, including the user ID.
        return add_query_arg( array( 'key' => $key, 'id' => $user->ID, 'login' => rawurlencode( $user->user_login ) ), wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) ) );
    }

    public static function applicant( int $user_id, string $kind, string $reset_url = '' ): bool {
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return false;
        }
        $subject = match ( $kind ) {
            'approved' => __( 'Your trade account is ready', 'fbd-trade' ),
            'rejected' => __( "We can't open a trade account at the moment", 'fbd-trade' ),
            default => __( "We've got your application", 'fbd-trade' ),
        };
        return self::send( $user->user_email, $subject, 'applicant', array(
            'kind' => $kind,
            'name' => (string) get_user_meta( $user_id, 'fbd_trade_contact_name', true ),
            'reset_url' => $reset_url,
            'contact_email' => (string) FBD_Trade_Settings::get( 'admin_email' ),
        ) );
    }
}
