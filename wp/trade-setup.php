<?php
/**
 * One-off idempotent store setup script for trade.freshbreathdirect.co.uk.
 *
 * Run on the server via WP-CLI:
 *   wp --allow-root --path=/var/www/trade.freshbreathdirect.co.uk eval-file trade-setup.php /root/trade-img
 *
 * $args[0] must point to a directory containing the image files listed in
 * $FBD_IMAGES below, preserving the relative paths from shared/img/.
 *
 * Target: WordPress 7.1 + WooCommerce 11.3. Safe to re-run.
 */

/**
 * Relative image paths expected inside $args[0] (matching shared/img/).
 */
$FBD_IMAGES = [
    'picflow/display-spray.webp',
    'picflow/display-strips.webp',
    'picflow/display-tins.webp',
    'picflow/display-twist.webp',
    'picflow/life-coffee.webp',
    'picflow/life-lake.webp',
    'picflow/life-pocket.webp',
    'picflow/life-spray-street.webp',
    'picflow/life-strips-car.webp',
    'picflow/life-strips-ladies.webp',
    'picflow/man-display.webp',
    'picflow/pack-spray.webp',
    'picflow/pack-strips-mint.webp',
    'picflow/pack-strips-straw.webp',
    'picflow/pack-tin.webp',
    'picflow/pack-tube-mint.webp',
    'picflow/pack-tube-straw.webp',
    'picflow/pack-twist.webp',
    'products/display-coolcaps.webp',
    'web/obj-pearl.webp',
];

if (!defined('WP_CLI') || !WP_CLI) {
    fwrite(STDERR, "Run via WP-CLI: wp eval-file trade-setup.php /root/trade-img\n");
    exit(1);
}

if (!class_exists('WooCommerce') || !class_exists('WC_Product_Simple')) {
    WP_CLI::error('WooCommerce must be active before running trade-setup.php.');
}

$img_dir = isset($args[0]) ? rtrim((string) $args[0], "/\\") : '';
if ($img_dir === '' || !is_dir($img_dir)) {
    WP_CLI::error('Provide a valid image directory as the first argument, e.g. /root/trade-img');
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// --------------------------------------------------------------------------
// Helpers
// --------------------------------------------------------------------------

if (!function_exists('fbd_get_or_create_term')) {
    function fbd_get_or_create_term(string $name, string $taxonomy): int {
        $existing = term_exists($name, $taxonomy);
        if ($existing) {
            return (int) (is_array($existing) ? $existing['term_id'] : $existing);
        }
        $created = wp_insert_term($name, $taxonomy);
        if (is_wp_error($created)) {
            WP_CLI::warning("Could not create {$taxonomy} '{$name}': " . $created->get_error_message());
            return 0;
        }
        return (int) $created['term_id'];
    }
}

if (!function_exists('fbd_sideload_image')) {
    /**
     * Sideloads an image from $img_dir/$relpath, reusing any existing attachment
     * tagged with the same _fbd_source meta value.
     *
     * @param array<string,int> $cache
     */
    function fbd_sideload_image(string $img_dir, string $relpath, string $alt, array &$cache): int {
        if (isset($cache[$relpath])) {
            return $cache[$relpath];
        }

        $existing = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_fbd_source',
            'meta_value'     => $relpath,
        ]);
        if (!empty($existing)) {
            $attachment_id = (int) $existing[0];
            if ($alt !== '' && get_post_meta($attachment_id, '_wp_attachment_image_alt', true) === '') {
                update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
            }
            $cache[$relpath] = $attachment_id;
            return $attachment_id;
        }

        $full_path = $img_dir . '/' . ltrim($relpath, '/');
        if (!is_file($full_path)) {
            WP_CLI::warning("Missing image file, skipping: {$relpath}");
            return 0;
        }

        $tmp_file = wp_tempnam(basename($relpath));
        if (!@copy($full_path, $tmp_file)) {
            if (file_exists($tmp_file)) {
                @unlink($tmp_file);
            }
            WP_CLI::warning("Failed to copy image to temp file, skipping: {$relpath}");
            return 0;
        }

        $file_array = [
            'name'     => basename($relpath),
            'tmp_name' => $tmp_file,
        ];
        $attachment_id = media_handle_sideload($file_array, 0, $alt);
        if (is_wp_error($attachment_id)) {
            if (file_exists($tmp_file)) {
                @unlink($tmp_file);
            }
            WP_CLI::warning("Failed to sideload {$relpath}: " . $attachment_id->get_error_message());
            return 0;
        }

        $attachment_id = (int) $attachment_id;
        update_post_meta($attachment_id, '_fbd_source', $relpath);
        if ($alt !== '') {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
        }

        $cache[$relpath] = $attachment_id;
        return $attachment_id;
    }
}

if (!function_exists('fbd_build_description')) {
    /**
     * Builds the product description HTML from build.py fields.
     *
     * @param string[] $extra_list Optional bullet list placed under the opening paragraph.
     */
    function fbd_build_description(string $in_case, string $tips, string $allergy_html, array $extra_list = []): string {
        $parts = ['<p>' . esc_html($in_case) . '</p>'];
        if (!empty($extra_list)) {
            $items = array_map(
                static fn(string $item): string => '<li>' . esc_html($item) . '</li>',
                $extra_list
            );
            $parts[] = "<ul>\n" . implode("\n", $items) . "\n</ul>";
        }
        $parts[] = "<h3>Selling tips</h3>\n<p>" . esc_html($tips) . '</p>';
        $parts[] = "<h3>Ingredients and allergens</h3>\n" . $allergy_html;
        return implode("\n\n", $parts);
    }
}

if (!function_exists('fbd_upsert_page')) {
    function fbd_upsert_page(string $slug, string $title, string $content): int {
        $existing = get_posts([
            'post_type'      => 'page',
            'name'           => $slug,
            'post_status'    => ['publish', 'draft', 'pending', 'private', 'future'],
            'posts_per_page' => 1,
        ]);

        $postarr = [
            'post_type'    => 'page',
            'post_name'    => $slug,
            'post_title'   => $title,
            'post_content' => $content,
            'post_status'  => 'publish',
        ];

        if (!empty($existing)) {
            $postarr['ID'] = $existing[0]->ID;
            $page_id = wp_update_post($postarr, true);
        } else {
            $page_id = wp_insert_post($postarr, true);
        }

        if (is_wp_error($page_id)) {
            WP_CLI::error("Failed to save page '{$slug}': " . $page_id->get_error_message());
        }

        return (int) $page_id;
    }
}

// --------------------------------------------------------------------------
// 1. Store options (prices are ex VAT on this site)
// --------------------------------------------------------------------------

$store_options = [
    // Address, countries and units
    'woocommerce_store_address'             => '26 Seathwaite',
    'woocommerce_store_address_2'           => '',
    'woocommerce_store_city'                => 'Huntingdon',
    'woocommerce_store_postcode'            => 'PE29 6UY',
    'woocommerce_default_country'           => 'GB',
    'woocommerce_allowed_countries'         => 'specific',
    'woocommerce_specific_allowed_countries'=> ['GB'],
    'woocommerce_ship_to_countries'         => '',
    'woocommerce_default_customer_address'  => 'base',
    'woocommerce_currency'                  => 'GBP',
    'woocommerce_weight_unit'               => 'kg',
    'woocommerce_dimension_unit'            => 'cm',

    // Tax (ex VAT pricing; plugin appends "ex VAT")
    'woocommerce_calc_taxes'                => 'yes',
    'woocommerce_prices_include_tax'        => 'no',
    'woocommerce_tax_display_shop'          => 'excl',
    'woocommerce_tax_display_cart'          => 'excl',
    'woocommerce_tax_total_display'         => 'single',
    'woocommerce_tax_based_on'              => 'base',
    'woocommerce_price_display_suffix'      => '',

    // Accounts and checkout
    'woocommerce_enable_guest_checkout'             => 'no',
    'woocommerce_enable_myaccount_registration'     => 'no',
    'woocommerce_enable_signup_and_login_from_checkout' => 'no',
    'woocommerce_enable_coupons'                    => 'yes',
    'woocommerce_registration_generate_password'    => 'yes',

    // Emails
    'woocommerce_email_from_name'           => 'Fresh Breath Direct Trade',
    'woocommerce_email_from_address'        => 'info@freshbreathdirect.co.uk',
    'woocommerce_email_footer_text'         => 'Fresh Breath Direct Ltd · Company no. 05224882 · VAT no. GB 453 1000 49<br />{store_address}',
    'admin_email'                           => 'info@freshbreathdirect.co.uk',

    // Visibility
    'blog_public'                           => '0',
];

foreach ($store_options as $option_key => $option_value) {
    update_option($option_key, $option_value);
}

foreach (
    [
        'woocommerce_new_order_settings',
        'woocommerce_cancelled_order_settings',
        'woocommerce_failed_order_settings',
    ] as $email_option
) {
    $current = get_option($email_option, []);
    if (!is_array($current)) {
        $current = [];
    }
    update_option(
        $email_option,
        array_merge($current, [
            'enabled'   => 'yes',
            'recipient' => 'info@freshbreathdirect.co.uk',
        ])
    );
}
WP_CLI::log('Store options, tax settings, account rules, email settings and visibility updated.');

// Tax rate: GB 20.0000% VAT (standard class, applies to shipping)
$standard_rates = WC_Tax::get_rates_for_tax_class('');
$has_gb_rate = false;
if (is_array($standard_rates)) {
    foreach ($standard_rates as $rate) {
        $country = is_object($rate)
            ? ($rate->tax_rate_country ?? '')
            : ($rate['tax_rate_country'] ?? '');
        if (strtoupper((string) $country) === 'GB') {
            $has_gb_rate = true;
            break;
        }
    }
}

if (!$has_gb_rate) {
    $rate_id = WC_Tax::_insert_tax_rate([
        'tax_rate_country'  => 'GB',
        'tax_rate_state'    => '',
        'tax_rate'          => '20.0000',
        'tax_rate_name'     => 'VAT',
        'tax_rate_priority' => 1,
        'tax_rate_compound' => 0,
        'tax_rate_shipping' => 1,
        'tax_rate_order'    => 0,
        'tax_rate_class'    => '',
    ]);
    WP_CLI::log("Created GB 20% VAT standard tax rate (ID {$rate_id}).");
} else {
    WP_CLI::log('GB standard tax rate already exists; left unchanged.');
}

// --------------------------------------------------------------------------
// 2. Delivery (Shipping zone "United Kingdom" + methods)
// --------------------------------------------------------------------------

$uk_zone = null;
foreach (WC_Shipping_Zones::get_zones() as $zone_data) {
    if (isset($zone_data['zone_name']) && $zone_data['zone_name'] === 'United Kingdom') {
        $zone_id = $zone_data['zone_id'] ?? $zone_data['id'];
        $uk_zone = new WC_Shipping_Zone((int) $zone_id);
        break;
    }
}

$zone_action = $uk_zone ? 'Updated' : 'Created';
if (!$uk_zone) {
    $uk_zone = new WC_Shipping_Zone();
}

$uk_zone->set_zone_name('United Kingdom');
$uk_zone->set_zone_order(0);
$uk_zone->set_locations([
    [
        'code' => 'GB',
        'type' => 'country',
    ],
]);
$uk_zone->save();

$existing_methods = [];
foreach ($uk_zone->get_shipping_methods(false) as $method) {
    if (!isset($existing_methods[$method->id])) {
        $existing_methods[$method->id] = (int) $method->get_instance_id();
    }
}

$flat_rate_instance = $existing_methods['flat_rate'] ?? (int) $uk_zone->add_shipping_method('flat_rate');
update_option(
    "woocommerce_flat_rate_{$flat_rate_instance}_settings",
    [
        'title'      => 'Tracked delivery',
        'tax_status' => 'taxable',
        'cost'       => '5.95',
    ]
);

$free_shipping_instance = $existing_methods['free_shipping'] ?? (int) $uk_zone->add_shipping_method('free_shipping');
update_option(
    "woocommerce_free_shipping_{$free_shipping_instance}_settings",
    [
        'title'            => 'Free UK next-day delivery',
        'requires'         => 'min_amount',
        'min_amount'       => '75',
        'ignore_discounts' => 'no',
    ]
);

// Ensure "Locations not covered by your other zones" (zone 0) has no methods
$rest_of_world = new WC_Shipping_Zone(0);
foreach ($rest_of_world->get_shipping_methods(false) as $method) {
    $rest_of_world->delete_shipping_method((int) $method->get_instance_id());
}

WP_CLI::log(
    "{$zone_action} shipping zone 'United Kingdom' (ID {$uk_zone->get_id()}) "
    . "with flat_rate (#{$flat_rate_instance}) and free_shipping (#{$free_shipping_instance}); "
    . 'Locations not covered left with no methods.'
);

// --------------------------------------------------------------------------
// 3. Products (source of truth: mockups/b2b-trade/_src/build.py)
// --------------------------------------------------------------------------

$caps_allergy = '<p><b>Allergens:</b> contains soy. Contains a source of phenylalanine (aspartame).</p>'
    . '<p>Made with bovine gelatin. Halal, gluten free, sugar free and alcohol free. 0.48 kcal per pearl.</p>'
    . '<p>The full ingredient list is printed on every pack.</p>';

$strip_allergy = '<p><b>Allergens:</b> contains milk (casein).</p>'
    . '<p>Sugar free. The full ingredient list is printed on every pack.</p>';

$spray_allergy = '<p>Sugar free and 0% alcohol. Made in Belgium.</p>'
    . '<p>The full ingredient list is printed on every pack.</p>';

$kit_allergy = '<p><b>CoolCaps:</b> contain soy and a source of phenylalanine (aspartame). Made with bovine gelatin.</p>'
    . '<p><b>Strips:</b> contain milk (casein).</p>'
    . '<p>The full ingredient list is printed on every pack.</p>';

$products = [
    [
        'sku'               => 'FBD-STRIPS-MINT',
        'name'              => 'PaperMints Breath Strips, Fresh Mint',
        'category'          => 'Breath Strips',
        'price'             => '22.50',
        'price5'            => '20.00',
        'line'              => 'strips',
        'display_group'     => 'strips',
        'case_label'        => '24 pocket packs',
        'units'             => '24',
        'rrp'               => '2.25',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/display-strips.webp',
        'alt'               => 'PaperMints Breath Strips Fresh Mint 24-pack counter display box',
        'gallery'           => [
            ['picflow/display-strips.webp', 'Breath Strips Fresh Mint 24-pack counter display box'],
            ['picflow/pack-strips-mint.webp', 'PaperMints Breath Strips Fresh Mint pocket pack'],
            ['picflow/life-strips-car.webp', 'Customer holding a PaperMints Breath Strips pocket pack'],
        ],
        'lead'              => '24 flat pocket packs of sugar-free fresh mint breath strips in a counter-ready display box. Each pack holds 24 melt-in-seconds strips with nothing to chew.',
        'description'       => fbd_build_description(
            'One counter-ready outer containing 24 pocket packs of PaperMints Breath Strips in Fresh Mint (24 strips per pack).',
            'Place right next to the till for impulse pick-ups. Flat pocket packs appeal to commuters, drivers and anyone who prefers not to chew gum.',
            $strip_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Melts in seconds', 'Counter-ready outer'],
    ],
    [
        'sku'               => 'FBD-STRIPS-STRAW',
        'name'              => 'PaperMints Breath Strips, Strawberry',
        'category'          => 'Breath Strips',
        'price'             => '22.50',
        'price5'            => '20.00',
        'line'              => 'strips',
        'display_group'     => 'strips',
        'case_label'        => '24 pocket packs',
        'units'             => '24',
        'rrp'               => '2.25',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/pack-strips-straw.webp',
        'alt'               => 'PaperMints Breath Strips Strawberry pocket pack',
        'gallery'           => [
            ['picflow/pack-strips-straw.webp', 'PaperMints Breath Strips Strawberry pocket pack'],
            ['picflow/display-strips.webp', 'PaperMints Breath Strips counter display format'],
            ['picflow/life-strips-ladies.webp', 'Two customers holding PaperMints Breath Strips packs'],
        ],
        'lead'              => '24 flat pocket packs of sugar-free strawberry breath strips. A softer, fruity option alongside Fresh Mint, and both flavours combine towards the 5+ cases price.',
        'description'       => fbd_build_description(
            'One outer containing 24 pocket packs of PaperMints Breath Strips in Strawberry (24 strips per pack). Combines with Fresh Mint strips for the 5+ cases price.',
            'Stock alongside Fresh Mint to catch customers who find strong peppermint too sharp. Bright pink packs stand out well on pharmacy counters.',
            $strip_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Melts in seconds', 'Combines with Mint for 5+ price'],
    ],
    [
        'sku'               => 'FBD-TUBES-MINT',
        'name'              => 'CoolCaps 18-pearl tubes, Fresh Mint',
        'category'          => 'CoolCaps',
        'price'             => '30.00',
        'price5'            => '27.00',
        'line'              => 'tubes',
        'display_group'     => 'caps',
        'case_label'        => '32-tube display box',
        'units'             => '32',
        'rrp'               => '2.25',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'products/display-coolcaps.webp',
        'alt'               => 'CoolCaps 18-pearl tubes Fresh Mint 32-tube display box',
        'gallery'           => [
            ['products/display-coolcaps.webp', 'CoolCaps 18-pearl tubes Fresh Mint 32-tube display box'],
            ['picflow/pack-tube-mint.webp', 'CoolCaps Fresh Mint tube of 18 double pearls'],
            ['picflow/life-pocket.webp', 'CoolCaps 18-pearl tube carried in a jeans pocket'],
        ],
        'lead'              => '32 slim tubes of 18 CoolCaps double pearls in a counter-ready display box. Outer pearl melts for instant mint, inner pearl is swallowed for longer-lasting fresh breath.',
        'description'       => fbd_build_description(
            'One 32-tube counter display box of CoolCaps Fresh Mint (18 double pearls per tube). Combines with Strawberry 18-pearl tubes for the 5+ cases price.',
            'The entry-price CoolCaps line at £2.25 RRP. Easy for pharmacy and dental teams to recommend to customers looking for sugar-free, halal and keto-friendly breath care.',
            $caps_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Alcohol free', 'Halal', 'Keto friendly'],
    ],
    [
        'sku'               => 'FBD-TUBES-STRAW',
        'name'              => 'CoolCaps 18-pearl tubes, Strawberry',
        'category'          => 'CoolCaps',
        'price'             => '30.00',
        'price5'            => '27.00',
        'line'              => 'tubes',
        'display_group'     => 'caps',
        'case_label'        => '32-tube display box',
        'units'             => '32',
        'rrp'               => '2.25',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/pack-tube-straw.webp',
        'alt'               => 'CoolCaps 18-pearl tubes Strawberry pocket pack',
        'gallery'           => [
            ['picflow/pack-tube-straw.webp', 'CoolCaps Strawberry tube of 18 double pearls'],
            ['products/display-coolcaps.webp', 'CoolCaps 32-tube counter display format'],
            ['picflow/life-lake.webp', 'Customer holding a CoolCaps Strawberry tube outdoors'],
        ],
        'lead'              => '32 tubes of 18 CoolCaps double pearls with a smooth strawberry taste. Sugar free, halal and keto friendly, combining with Fresh Mint tubes for the 5+ cases price.',
        'description'       => fbd_build_description(
            'One 32-tube display box of CoolCaps Strawberry (18 double pearls per tube). Combines with Fresh Mint 18-pearl tubes for the 5+ cases price.',
            'Pairs neatly with Fresh Mint tubes to broaden impulse appeal without taking up much counter space.',
            $caps_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Alcohol free', 'Halal', 'Keto friendly'],
    ],
    [
        // Note: build.py uses name "CoolCaps 40-pearl dispenser tin" and case "12 tins"
        // (differing from brief table "CoolCaps 40-pearl tin, Fresh Mint" / "12-tin display box").
        'sku'               => 'FBD-TIN',
        'name'              => 'CoolCaps 40-pearl dispenser tin',
        'category'          => 'CoolCaps',
        'price'             => '22.40',
        'price5'            => '19.80',
        'line'              => 'tin',
        'display_group'     => 'caps',
        'case_label'        => '12 tins',
        'units'             => '12',
        'rrp'               => '4.48',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/display-tins.webp',
        'alt'               => 'CoolCaps 40-pearl dispenser tin 12-tin counter display box',
        'gallery'           => [
            ['picflow/display-tins.webp', 'CoolCaps 40-pearl dispenser tins 12-tin display box'],
            ['picflow/pack-tin.webp', 'CoolCaps slide-open dispenser tin of 40 pearls'],
            ['picflow/life-coffee.webp', 'CoolCaps tin on a cafe table beside coffee'],
        ],
        'lead'              => '12 slide-open dispenser tins of 40 CoolCaps double pearls in a compact counter outer. Popular repeat purchase for desks, handbags and cars.',
        'description'       => fbd_build_description(
            'One counter display box containing 12 slide-open tins of 40 CoolCaps Fresh Mint double pearls.',
            'Strong mid-tier step-up from the 18-pearl tube. Customers who try a tube often move up to the 40-pearl tin for everyday use.',
            $caps_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Alcohol free', 'Halal', 'Keto friendly'],
    ],
    [
        'sku'               => 'FBD-TWIST',
        'name'              => 'CoolCaps CoolTwist, 60 pearls',
        'category'          => 'CoolCaps',
        'price'             => '40.20',
        'price5'            => '35.70',
        'line'              => 'twist',
        'display_group'     => '',
        'case_label'        => '14-tube display box',
        'units'             => '14',
        'rrp'               => '6.89',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/display-twist.webp',
        'alt'               => 'CoolCaps CoolTwist 60-pearl 14-tube display box',
        'gallery'           => [
            ['picflow/display-twist.webp', 'CoolCaps CoolTwist 14-tube counter display box'],
            ['picflow/pack-twist.webp', 'CoolCaps CoolTwist 60-pearl tube'],
            ['web/obj-pearl.webp', 'CoolCaps double pearl close up'],
        ],
        'lead'              => '14 twist-top tubes of 60 CoolCaps double pearls in a counter display box. The largest pack size in the range, delivering the highest cash margin per sale.',
        'description'       => fbd_build_description(
            'One 14-tube counter display box of CoolCaps CoolTwist (60 double pearls per twist-top tube).',
            'Highlight the 60-pearl value size for regular breath-freshener buyers and dental patients. Highest unit cash margin in the PaperMints range.',
            $caps_allergy
        ),
        'chips'             => ['Sugar free', 'No chewing', 'Alcohol free', 'Halal', 'Keto friendly'],
    ],
    [
        'sku'               => 'FBD-SPRAY',
        'name'              => 'PaperMints Mouth Spray, 200 sprays',
        'category'          => 'Mouth Spray',
        'price'             => '19.95',
        'price5'            => '17.50',
        'line'              => 'spray',
        'display_group'     => 'spray',
        'case_label'        => '12 sprays',
        'units'             => '12',
        'rrp'               => '3.99',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'visible',
        'img'               => 'picflow/display-spray.webp',
        'alt'               => 'PaperMints Mouth Spray 200 sprays 12-unit counter display box',
        'gallery'           => [
            ['picflow/display-spray.webp', 'PaperMints Mouth Spray 12-unit counter display box'],
            ['picflow/pack-spray.webp', 'PaperMints Mouth Spray pocket pack'],
            ['picflow/life-spray-street.webp', 'Customer using PaperMints Mouth Spray outdoors'],
        ],
        'lead'              => '12 pocket mouth sprays in a counter display box. 200 sprays per unit, sugar free and 0% alcohol, made in Belgium.',
        'description'       => fbd_build_description(
            'One counter display box containing 12 PaperMints Mouth Sprays (200 sprays per pack). Required alongside Strips and CoolCaps to qualify for a free counter display unit.',
            'Great option for customers looking for an alcohol-free spray format. Including one Mouth Spray outer in a mixed order helps unlock a free counter display unit.',
            $spray_allergy
        ),
        'chips'             => ['Sugar free', '0% alcohol', '200 sprays', 'Made in Belgium'],
    ],
    [
        // Note: _fbd_line is "kit" per brief (build.py uses line="starter-kit", family="kit").
        // Units sum: tubes-mint (32) + strips-mint (24) + twist (14) + spray (12) = 82.
        'sku'               => 'FBD-STARTER-KIT',
        'name'              => 'Pharmacy Counter Starter Kit',
        'category'          => 'Starter Kit',
        'price'             => '85.00',
        'price5'            => '',
        'line'              => 'kit',
        'display_group'     => '',
        'case_label'        => '4 outers + free display',
        'units'             => '82',
        'rrp'               => '',
        'includes_display'  => 'yes',
        'featured'          => true,
        'visibility'        => 'visible',
        'img'               => 'picflow/man-display.webp',
        'alt'               => 'Retailer holding the PaperMints counter display unit with stock',
        'gallery'           => [
            ['picflow/man-display.webp', 'PaperMints counter display unit held by a retailer'],
            ['products/display-coolcaps.webp', 'CoolCaps 32-tube display box, Fresh Mint'],
            ['picflow/display-strips.webp', 'PaperMints Breath Strips 24-pack outer, Fresh Mint'],
            ['picflow/display-twist.webp', 'CoolCaps CoolTwist 14-tube display box'],
            ['picflow/display-spray.webp', 'PaperMints Mouth Spray 12-unit display box'],
        ],
        'lead'              => 'Everything a pharmacy, dental practice or independent shop needs to launch PaperMints on the counter in one box. Four full display outers, including Mouth Spray, plus a free branded counter display unit.',
        'description'       => fbd_build_description(
            '1 x CoolCaps 32-tube display box (Fresh Mint), 1 x PaperMints Breath Strips 24-pack outer (Fresh Mint), 1 x CoolCaps CoolTwist 14-tube display box, 1 x PaperMints Mouth Spray 12-unit display box, plus a free branded counter display unit.',
            'Place the counter display beside the till or prescription collection point. A single Starter Kit already qualifies for free UK next-day delivery.',
            $kit_allergy,
            [
                '1 x CoolCaps 32-tube display box (Fresh Mint)',
                '1 x PaperMints Breath Strips 24-pack outer (Fresh Mint)',
                '1 x CoolCaps CoolTwist 14-tube display box',
                '1 x PaperMints Mouth Spray 12-unit display box',
                'Free branded counter display unit',
            ]
        ),
        'chips'             => ['4 counter outers', 'Free counter display', 'Qualifies for free next-day delivery'],
    ],
    [
        'sku'               => 'FBD-DISPLAY',
        'name'              => 'Free counter display unit',
        'category'          => '',
        'price'             => '0',
        'price5'            => '',
        'line'              => '',
        'display_group'     => '',
        'case_label'        => '',
        'units'             => '',
        'rrp'               => '',
        'includes_display'  => '',
        'featured'          => false,
        'visibility'        => 'hidden',
        'img'               => 'picflow/man-display.webp',
        'alt'               => 'PaperMints branded counter display unit',
        'gallery'           => [],
        'lead'              => 'Free with qualifying trade orders. Added automatically.',
        'description'       => '',
        'chips'             => [],
    ],
];

$image_cache = [];
$category_cache = [];

foreach ($products as $def) {
    $existing_id = wc_get_product_id_by_sku($def['sku']);
    if ($existing_id) {
        $product = new WC_Product_Simple($existing_id);
        $action = 'Updated';
    } else {
        $product = new WC_Product_Simple();
        $action = 'Created';
    }

    $product->set_name($def['name']);
    $product->set_sku($def['sku']);
    $product->set_status('publish');
    $product->set_catalog_visibility($def['visibility']);
    $product->set_regular_price($def['price']);
    $product->set_sale_price('');
    $product->set_tax_status('taxable');
    $product->set_tax_class('');
    $product->set_manage_stock(false);
    $product->set_stock_status('instock');
    $product->set_sold_individually(false);
    $product->set_featured($def['featured']);
    $product->set_short_description($def['lead']);
    $product->set_description($def['description']);

    // Category
    if ($def['category'] !== '') {
        if (!isset($category_cache[$def['category']])) {
            $category_cache[$def['category']] = fbd_get_or_create_term($def['category'], 'product_cat');
        }
        $cat_id = $category_cache[$def['category']];
        $product->set_category_ids($cat_id > 0 ? [$cat_id] : []);
    } else {
        $product->set_category_ids([]);
    }

    // Tags from chips
    $tag_ids = [];
    foreach ($def['chips'] as $chip) {
        $tag_id = fbd_get_or_create_term($chip, 'product_tag');
        if ($tag_id > 0) {
            $tag_ids[] = $tag_id;
        }
    }
    $product->set_tag_ids($tag_ids);

    // Custom _fbd_* meta
    $meta_map = [
        '_fbd_price5'           => $def['price5'],
        '_fbd_line'             => $def['line'],
        '_fbd_display_group'    => $def['display_group'],
        '_fbd_case_label'       => $def['case_label'],
        '_fbd_units'            => $def['units'],
        '_fbd_rrp'              => $def['rrp'],
        '_fbd_includes_display' => $def['includes_display'],
    ];
    foreach ($meta_map as $meta_key => $meta_val) {
        if ($meta_val !== '') {
            $product->update_meta_data($meta_key, $meta_val);
        } else {
            $product->delete_meta_data($meta_key);
        }
    }

    // Main image
    $main_img_id = 0;
    if ($def['img'] !== '') {
        $main_img_id = fbd_sideload_image($img_dir, $def['img'], $def['alt'], $image_cache);
        if ($main_img_id > 0) {
            $product->set_image_id($main_img_id);
        }
    }

    // Additional gallery images (skip the main image so WooCommerce does not display it twice)
    $gallery_ids = [];
    foreach ($def['gallery'] as [$relpath, $gal_alt]) {
        if ($relpath === $def['img']) {
            continue;
        }
        $att_id = fbd_sideload_image($img_dir, $relpath, $gal_alt, $image_cache);
        if ($att_id > 0 && $att_id !== $main_img_id && !in_array($att_id, $gallery_ids, true)) {
            $gallery_ids[] = $att_id;
        }
    }
    $product->set_gallery_image_ids($gallery_ids);

    $product_id = $product->save();
    WP_CLI::log(
        "{$action} product {$def['sku']} (ID {$product_id}): {$def['name']} "
        . '[img=' . ($main_img_id > 0 ? $main_img_id : 'none') . ', gallery=' . count($gallery_ids) . '].'
    );
}

// --------------------------------------------------------------------------
// 4. Pages and plugin settings
// --------------------------------------------------------------------------

$apply_page_id = fbd_upsert_page(
    'apply',
    'Apply for a trade account',
    '[fbd_trade_apply]'
);
WP_CLI::log("Saved page 'apply' (ID {$apply_page_id}).");

$delivery_content = <<<'TEXT'
Minimum order: £50.00 ex VAT.

Delivery rates: £5.95 ex VAT tracked delivery on orders from £50.00 to £74.99 ex VAT. Free UK next-day delivery on orders of £75.00 or more ex VAT. UK delivery addresses only, dispatched from Huntingdon.

VAT: All trade prices are shown ex VAT. 20% UK VAT is added at checkout on goods and delivery.

5+ cases price: Order 5 or more cases of the same product line to receive the lower 5+ cases price automatically. Fresh Mint and Strawberry combine within Breath Strips and within CoolCaps 18-pearl tubes.

Free counter display unit: Included automatically at no extra cost when your order contains at least 1 outer each of PaperMints Mouth Spray, PaperMints Breath Strips, and CoolCaps 18-pearl tubes or 40-pearl tins. A free counter display unit is also always included in the Pharmacy Counter Starter Kit.

Payment: Card payment is taken at checkout.

Help: For trade account or order enquiries, email info@freshbreathdirect.co.uk.
TEXT;

$delivery_page_id = fbd_upsert_page(
    'delivery',
    'Delivery and help',
    $delivery_content
);
WP_CLI::log("Saved page 'delivery' (ID {$delivery_page_id}).");

// Trash "Sample Page" if present (do not permanently delete)
$sample_pages = get_posts([
    'post_type'      => 'page',
    'name'           => 'sample-page',
    'post_status'    => ['publish', 'draft', 'pending', 'private', 'future'],
    'posts_per_page' => 1,
]);
if (!empty($sample_pages)) {
    wp_trash_post($sample_pages[0]->ID);
    WP_CLI::log("Trashed 'Sample Page' (ID {$sample_pages[0]->ID}).");
} else {
    WP_CLI::log("'Sample Page' not found (already trashed or absent).");
}

// Save apply_page_id into fbd_trade_settings (merge if exists)
$trade_settings = get_option('fbd_trade_settings', []);
if (!is_array($trade_settings)) {
    $trade_settings = [];
}
$trade_settings['apply_page_id'] = $apply_page_id;
update_option('fbd_trade_settings', $trade_settings);
WP_CLI::log("Saved apply_page_id ({$apply_page_id}) to fbd_trade_settings.");

// --------------------------------------------------------------------------
// 5. Flush caches
// --------------------------------------------------------------------------

wc_delete_product_transients();
WC_Cache_Helper::get_transient_version('shipping', true);
WC_Cache_Helper::invalidate_cache_group('shipping_zones');
WC_Cache_Helper::invalidate_cache_group('taxes');
WP_CLI::log('Flushed WooCommerce product transients, shipping cache and tax cache. Trade setup complete.');
