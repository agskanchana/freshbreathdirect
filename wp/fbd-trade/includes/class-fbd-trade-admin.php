<?php
defined( 'ABSPATH' ) || exit;

final class FBD_Trade_Admin {
    public static function init(): void {
        add_filter( 'manage_users_columns', array( self::class, 'columns' ) );
        add_filter( 'manage_users_custom_column', array( self::class, 'column' ), 10, 3 );
        add_filter( 'user_row_actions', array( self::class, 'row_actions' ), 10, 2 );
        add_action( 'restrict_manage_users', array( self::class, 'filter' ) );
        add_action( 'pre_get_users', array( self::class, 'filter_query' ) );
        add_action( 'show_user_profile', array( self::class, 'profile' ) );
        add_action( 'edit_user_profile', array( self::class, 'profile' ) );
        add_action( 'personal_options_update', array( self::class, 'save_profile' ) );
        add_action( 'edit_user_profile_update', array( self::class, 'save_profile' ) );
        add_action( 'admin_post_fbd_trade_decide', array( self::class, 'decide' ) );
        add_action( 'admin_post_nopriv_fbd_trade_decide', array( self::class, 'login' ) );
        add_action( 'admin_notices', array( self::class, 'notices' ) );
    }

    public static function statuses(): array {
        return array( 'pending' => __( 'Pending', 'fbd-trade' ), 'approved' => __( 'Approved', 'fbd-trade' ), 'rejected' => __( 'Rejected', 'fbd-trade' ), 'suspended' => __( 'Suspended', 'fbd-trade' ) );
    }

    public static function decision_url( int $user_id, string $decision, bool $email = false ): string {
        $action = 'fbd_trade_decide_' . $user_id . '_' . $decision;
        $nonce = wp_create_nonce( $action );
        if ( $email ) {
            // Stored, hashed, single-use tokens avoid changing WordPress nonce lifetime globally.
            $nonce = wp_generate_password( 48, false, false );
            $tokens = get_user_meta( $user_id, 'fbd_trade_decision_tokens', true );
            $tokens = is_array( $tokens ) ? $tokens : array();
            $tokens[ $decision ] = array( 'hash' => wp_hash( $nonce ), 'expires' => time() + 7 * DAY_IN_SECONDS );
            update_user_meta( $user_id, 'fbd_trade_decision_tokens', $tokens );
        }
        return add_query_arg( array( 'action' => 'fbd_trade_decide', 'user' => $user_id, 'decision' => $decision, '_wpnonce' => $nonce ), admin_url( 'admin-post.php' ) );
    }

    public static function login(): void {
        auth_redirect();
        exit;
    }

    public static function decide(): void {
        $user_id = isset( $_GET['user'] ) && is_scalar( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
        $decision = isset( $_GET['decision'] ) && is_string( $_GET['decision'] ) ? sanitize_key( $_GET['decision'] ) : '';
        $nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! current_user_can( 'manage_woocommerce' ) || ! $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
            wp_die( esc_html__( 'You cannot manage this trade account.', 'fbd-trade' ), '', array( 'response' => 403 ) );
        }
        $map = array( 'approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended' );
        if ( ! isset( $map[ $decision ] ) ) {
            wp_die( esc_html__( 'Invalid trade decision.', 'fbd-trade' ), '', array( 'response' => 400 ) );
        }
        $valid = (bool) wp_verify_nonce( $nonce, 'fbd_trade_decide_' . $user_id . '_' . $decision );
        if ( ! $valid ) {
            $tokens = get_user_meta( $user_id, 'fbd_trade_decision_tokens', true );
            $token = is_array( $tokens ) ? ( $tokens[ $decision ] ?? array() ) : array();
            $valid = is_array( $token ) && ! empty( $token['hash'] ) && (int) ( $token['expires'] ?? 0 ) >= time() && hash_equals( (string) $token['hash'], wp_hash( $nonce ) );
            $valid = $valid && 'pending' === get_user_meta( $user_id, 'fbd_trade_status', true );
        }
        if ( ! $valid ) {
            wp_die( esc_html__( 'This decision link has expired or has already been used. Open the user profile to review the account.', 'fbd-trade' ), '', array( 'response' => 403 ) );
        }
        $result = self::change_status( $user_id, $map[ $decision ] );
        self::remember_result( $result );
        wp_safe_redirect( admin_url( 'user-edit.php?user_id=' . $user_id ) );
        exit;
    }

    public static function change_status( int $user_id, string $status ) {
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) || ! isset( self::statuses()[ $status ] ) ) {
            return new WP_Error( 'fbd_trade_permission', __( 'You cannot change this trade status.', 'fbd-trade' ) );
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error( 'fbd_trade_user', __( 'This account no longer exists.', 'fbd-trade' ) );
        }
        $old = (string) get_user_meta( $user_id, 'fbd_trade_status', true );
        if ( $old === $status ) {
            delete_user_meta( $user_id, 'fbd_trade_decision_tokens' );
            return true;
        }
        $reset_url = '';
        if ( 'approved' === $status ) {
            $reset_url = FBD_Trade_Emails::reset_url( $user );
            if ( is_wp_error( $reset_url ) ) {
                return new WP_Error( 'fbd_trade_password', __( 'The password link could not be created. The account status was not changed. Please try again.', 'fbd-trade' ) );
            }
        }
        if ( ! update_user_meta( $user_id, 'fbd_trade_status', $status ) ) {
            return new WP_Error( 'fbd_trade_save', __( 'The trade status could not be saved. Please try again.', 'fbd-trade' ) );
        }
        delete_user_meta( $user_id, 'fbd_trade_decision_tokens' );
        if ( in_array( $status, array( 'approved', 'rejected' ), true ) && ! FBD_Trade_Emails::applicant( $user_id, $status, (string) $reset_url ) ) {
            return new WP_Error( 'fbd_trade_email', __( 'The status was saved, but the email could not be sent. Check email delivery and use the password reset page if needed.', 'fbd-trade' ) );
        }
        return true;
    }

    private static function remember_result( $result ): void {
        set_transient( 'fbd_trade_result_' . get_current_user_id(), array(
            'error' => is_wp_error( $result ),
            'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Trade status updated.', 'fbd-trade' ),
        ), 5 * MINUTE_IN_SECONDS );
    }

    public static function columns( array $columns ): array {
        if ( current_user_can( 'manage_woocommerce' ) ) {
            $columns['fbd_trade_status'] = __( 'Trade status', 'fbd-trade' );
        }
        return $columns;
    }

    public static function column( $output, string $column, int $user_id ) {
        if ( 'fbd_trade_status' !== $column || ! current_user_can( 'manage_woocommerce' ) ) {
            return $output;
        }
        $status = (string) get_user_meta( $user_id, 'fbd_trade_status', true );
        return esc_html( FBD_Trade_Accounts::approved( $user_id ) ? __( 'Approved', 'fbd-trade' ) : ( self::statuses()[ $status ] ?? '' ) );
    }

    public static function row_actions( array $actions, WP_User $user ): array {
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user->ID ) || ! get_user_meta( $user->ID, 'fbd_trade_status', true ) ) {
            return $actions;
        }
        foreach ( array( 'approve' => __( 'Approve', 'fbd-trade' ), 'reject' => __( 'Reject', 'fbd-trade' ), 'suspend' => __( 'Suspend', 'fbd-trade' ) ) as $decision => $label ) {
            $actions[ 'fbd_trade_' . $decision ] = '<a href="' . esc_url( self::decision_url( $user->ID, $decision ) ) . '">' . esc_html( $label ) . '</a>';
        }
        return $actions;
    }

    private static function selected_status(): string {
        $value = isset( $_GET['fbd_trade_status'] ) && is_string( $_GET['fbd_trade_status'] ) ? sanitize_key( $_GET['fbd_trade_status'] ) : '';
        return isset( self::statuses()[ $value ] ) ? $value : '';
    }

    public static function filter( string $which = 'top' ): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        // One named control avoids duplicate GET values from the top and bottom toolbars.
        if ( 'bottom' === $which ) {
            return;
        }
        echo '<label class="screen-reader-text" for="fbd-trade-filter">' . esc_html__( 'Filter by trade status', 'fbd-trade' ) . '</label><select name="fbd_trade_status" id="fbd-trade-filter"><option value="">' . esc_html__( 'All trade statuses', 'fbd-trade' ) . '</option>';
        foreach ( self::statuses() as $status => $label ) {
            echo '<option value="' . esc_attr( $status ) . '" ' . selected( self::selected_status(), $status, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
        submit_button( __( 'Filter trade', 'fbd-trade' ), 'secondary', 'fbd_trade_filter', false );
    }

    public static function filter_query( WP_User_Query $query ): void {
        global $pagenow;
        if ( $query->get( 'fbd_trade_pending_count' ) || ! is_admin() || 'users.php' !== $pagenow || ! current_user_can( 'manage_woocommerce' ) || ! self::selected_status() ) {
            return;
        }
        $existing = $query->get( 'meta_query' );
        $meta_query = array( 'relation' => 'AND' );
        if ( is_array( $existing ) && $existing ) {
            $meta_query[] = $existing;
        }
        $meta_query[] = array( 'key' => 'fbd_trade_status', 'value' => self::selected_status(), 'compare' => '=' );
        $query->set( 'meta_query', $meta_query );
    }

    public static function profile( WP_User $user ): void {
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
            return;
        }
        echo '<h2>' . esc_html__( 'Trade application', 'fbd-trade' ) . '</h2>';
        wp_nonce_field( 'fbd_trade_profile_' . $user->ID, 'fbd_trade_profile_nonce' );
        echo '<table class="form-table"><tbody>';
        foreach ( FBD_Trade_Accounts::fields() as $key => $field ) {
            $value = (string) get_user_meta( $user->ID, 'fbd_trade_' . $key, true );
            if ( 'terms' === $key ) {
                $value = '1' === $value ? __( 'Yes', 'fbd-trade' ) : __( 'No', 'fbd-trade' );
            }
            echo '<tr><th>' . esc_html( $field['label'] ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
        }
        echo '<tr><th><label for="fbd-trade-status">' . esc_html__( 'Trade status', 'fbd-trade' ) . '</label></th><td><select id="fbd-trade-status" name="fbd_trade_status"><option value="">' . esc_html__( 'No trade application', 'fbd-trade' ) . '</option>';
        foreach ( self::statuses() as $status => $label ) {
            echo '<option value="' . esc_attr( $status ) . '" ' . selected( get_user_meta( $user->ID, 'fbd_trade_status', true ), $status, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select><p class="description">' . esc_html__( 'Approval and rejection send an email when the status changes. Suspension sends no email. Administrators and shop managers always have trade access.', 'fbd-trade' ) . '</p></td></tr></tbody></table>';
    }

    public static function save_profile( int $user_id ): void {
        $nonce = isset( $_POST['fbd_trade_profile_nonce'] ) && is_string( $_POST['fbd_trade_profile_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fbd_trade_profile_nonce'] ) ) : '';
        if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) || ! wp_verify_nonce( $nonce, 'fbd_trade_profile_' . $user_id ) ) {
            return;
        }
        $status = isset( $_POST['fbd_trade_status'] ) && is_string( $_POST['fbd_trade_status'] ) ? sanitize_key( $_POST['fbd_trade_status'] ) : '';
        if ( isset( self::statuses()[ $status ] ) ) {
            self::remember_result( self::change_status( $user_id, $status ) );
        }
    }

    public static function notices(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $key = 'fbd_trade_result_' . get_current_user_id();
        $result = get_transient( $key );
        if ( is_array( $result ) ) {
            delete_transient( $key );
            echo '<div class="notice ' . esc_attr( ! empty( $result['error'] ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( (string) ( $result['message'] ?? '' ) ) . '</p></div>';
        }
        // get_users() would trigger our users-screen filter; a suppression flag keeps this count independent.
        $query = new WP_User_Query( array( 'meta_key' => 'fbd_trade_status', 'meta_value' => 'pending', 'number' => 1, 'fields' => 'ID', 'count_total' => true, 'fbd_trade_pending_count' => true ) );
        $count = (int) $query->get_total();
        if ( $count ) {
            $url = add_query_arg( 'fbd_trade_status', 'pending', admin_url( 'users.php' ) );
            $message = sprintf( _n( '%d trade application waiting', '%d trade applications waiting', $count, 'fbd-trade' ), $count );
            echo '<div class="notice notice-info"><p><a href="' . esc_url( $url ) . '">' . esc_html( $message ) . '</a></p></div>';
        }
    }
}
