<?php
defined( 'ABSPATH' ) || exit;
/** @var array $data */
?>
<p><?php esc_html_e( 'A trade application is waiting for your review.', 'fbd-trade' ); ?></p>
<table class="fbd-application-details">
    <tbody>
    <?php foreach ( $data['fields'] as $key => $field ) : ?>
        <tr><th scope="row"><?php echo esc_html( $field['label'] ); ?></th><td><?php echo esc_html( 'terms' === $key ? ( '1' === $field['value'] ? __( 'Yes', 'fbd-trade' ) : __( 'No', 'fbd-trade' ) ) : $field['value'] ); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p><a href="<?php echo esc_url( $data['ch_url'] ); ?>"><?php esc_html_e( 'Search Companies House', 'fbd-trade' ); ?></a> | <a href="<?php echo esc_url( $data['vat_url'] ); ?>"><?php esc_html_e( 'Check the UK VAT number with HMRC', 'fbd-trade' ); ?></a></p>
<p><a class="fbd-email-button" href="<?php echo esc_url( $data['approve_url'] ); ?>"><?php esc_html_e( 'Approve', 'fbd-trade' ); ?></a> | <a class="fbd-email-button" href="<?php echo esc_url( $data['reject_url'] ); ?>"><?php esc_html_e( 'Reject', 'fbd-trade' ); ?></a></p>
<p><?php esc_html_e( 'Decision links expire in seven days and require a logged-in user with permission to manage WooCommerce. A decision invalidates both links.', 'fbd-trade' ); ?></p>
<p><a href="<?php echo esc_url( $data['profile_url'] ); ?>"><?php esc_html_e( 'View the application in the user profile', 'fbd-trade' ); ?></a></p>
