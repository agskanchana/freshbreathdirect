<?php
defined( 'ABSPATH' ) || exit;
/** @var array $data */
?>
<p><?php echo esc_html( sprintf( __( 'Hello %s,', 'fbd-trade' ), $data['name'] ) ); ?></p>
<?php if ( 'approved' === $data['kind'] ) : ?>
    <p><?php esc_html_e( 'Your Fresh Breath Direct trade account is approved. Set your password to log in, see ex VAT trade prices and place your first order.', 'fbd-trade' ); ?></p>
    <p><a class="fbd-email-button" href="<?php echo esc_url( $data['reset_url'] ); ?>"><?php esc_html_e( 'Set your password', 'fbd-trade' ); ?></a></p>
    <p><?php esc_html_e( 'If the password link has expired, request a new one from the login page.', 'fbd-trade' ); ?></p>
<?php elseif ( 'rejected' === $data['kind'] ) : ?>
    <p><?php esc_html_e( "Thank you for your interest in Fresh Breath Direct. We can't open a trade account at the moment. Please contact us if you would like to discuss your application.", 'fbd-trade' ); ?></p>
<?php else : ?>
    <p><?php esc_html_e( 'Thanks. We check every application and email you when your account is approved, usually within one working day.', 'fbd-trade' ); ?></p>
<?php endif; ?>
<p><a href="<?php echo esc_url( 'mailto:' . $data['contact_email'] ); ?>"><?php echo esc_html( $data['contact_email'] ); ?></a></p>
