<?php
defined( 'ABSPATH' ) || exit;
/** @var array $values Sanitised form values. @var array $errors @var bool $submitted */
if ( $submitted ) : ?>
    <div class="fbd-application-success" role="status"><?php esc_html_e( 'Thanks. We check every application and email you when your account is approved, usually within one working day.', 'fbd-trade' ); ?></div>
    <?php return; ?>
<?php endif; ?>
<?php if ( $errors ) : ?>
    <div class="fbd-application-errors" role="alert">
        <ul><?php foreach ( $errors as $error ) : ?><li><?php echo esc_html( $error ); ?></li><?php endforeach; ?></ul>
        <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Log in or reset your password', 'fbd-trade' ); ?></a>
    </div>
<?php endif; ?>
<form class="fbd-application" method="post">
    <?php wp_nonce_field( 'fbd_trade_apply', 'fbd_trade_nonce' ); ?>
    <input type="hidden" name="fbd_trade_application" value="1">
    <div class="fbd-honeypot" hidden aria-hidden="true">
        <label for="fbd-fax"><?php esc_html_e( 'Leave this field empty', 'fbd-trade' ); ?></label>
        <input id="fbd-fax" name="fbd_trade_fax" type="text" tabindex="-1" autocomplete="off">
    </div>
    <p><?php esc_html_e( 'Required fields are marked *. Provide at least one Companies House number or UK VAT number. Business addresses must be in the UK.', 'fbd-trade' ); ?></p>
    <?php foreach ( FBD_Trade_Accounts::fields() as $key => $field ) :
        $type = $field['type'] ?? 'text';
        $value = $values[ $key ] ?? '';
        $required = ! empty( $field['required'] );
        if ( 'checkbox' === $type ) : ?>
            <p class="fbd-field"><label for="fbd-terms"><input id="fbd-terms" type="checkbox" name="terms" value="1" <?php checked( $value, '1' ); ?> required>
                <?php esc_html_e( 'I agree to the Fresh Breath Direct trade terms and conditions and privacy policy.', 'fbd-trade' ); ?> *
            </label>
            <?php $terms_url = wc_get_page_permalink( 'terms' ); if ( $terms_url ) : ?>
                <a href="<?php echo esc_url( $terms_url ); ?>"><?php esc_html_e( 'Trade terms and conditions', 'fbd-trade' ); ?></a>
            <?php endif; ?>
            <?php $privacy_url = get_privacy_policy_url(); if ( $privacy_url ) : ?>
                <a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Privacy policy', 'fbd-trade' ); ?></a>
            <?php endif; ?></p>
            <?php continue; ?>
        <?php endif; ?>
        <p class="fbd-field">
            <label for="fbd-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?></label>
            <?php if ( 'select' === $type ) : ?>
                <select id="fbd-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" required>
                    <option value=""><?php esc_html_e( 'Please select', 'fbd-trade' ); ?></option>
                    <?php foreach ( FBD_Trade_Accounts::types() as $option ) : ?>
                        <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $option ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input id="fbd-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" maxlength="250"<?php echo $required ? ' required' : ''; ?><?php if ( isset( $field['autocomplete'] ) ) : ?> autocomplete="<?php echo esc_attr( $field['autocomplete'] ); ?>"<?php endif; ?>>
            <?php endif; ?>
        </p>
    <?php endforeach; ?>
    <button class="fbd-apply-submit" type="submit"><?php esc_html_e( 'Submit trade application', 'fbd-trade' ); ?></button>
</form>
