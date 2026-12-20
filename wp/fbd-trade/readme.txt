=== Fresh Breath Direct Trade ===
Contributors: freshbreathdirect
Tags: woocommerce, wholesale, trade
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later

Approved UK trade accounts, ex VAT case pricing, minimum orders and automatic counter displays. Theme-neutral semantic markup, with no stylesheet, external library or build step. Classic and block carts use the same server-side pricing and validation.

== Installation ==

Copy fbd-trade into wp-content/plugins and activate alongside WooCommerce 9.0 or newer. Target environment: WordPress 7.1, WooCommerce 11.3+, PHP 8.3; source syntax supports PHP 8.1+.

Create a published page containing [fbd_trade_apply]. Exclude it from page/CDN caching because it contains a nonce and can show validation messages. [fbd_trade_status] is available for the theme header. Personalised account and price markup must not be shared across users by a cache.

The separate setup script must create the products, the hidden published zero-price FBD-DISPLAY product, the GB-only shipping zone and taxable shipping methods, GBP currency and 20% VAT rates. Configure prices excluding VAT and shop/cart tax display excluding VAT. The plugin does not create these shop settings. Disable public WooCommerce registration if the shop should offer only the trade application route; other customer accounts do not receive trade access automatically.

== Settings ==

WooCommerce > Trade stores one option, fbd_trade_settings:
* admin_email: info@freshbreathdirect.co.uk
* apply_page: 0, automatically finds the published page containing the shortcode
* mov: 50.00, minimum goods value excluding VAT
* tier_qty: 5 cases
* tier_scope: line (default) or order
* free_delivery: 75.00, notice threshold only; match the shipping method setting

The shipping setup must use taxable flat rate Tracked delivery at GBP 5.95 ex VAT, and free shipping Free UK next-day delivery with a GBP 75 minimum. Flat rate is hidden whenever free shipping is available; other shipping methods remain available.

== Reviewing applications ==

Administrators and shop managers always have approved access. Customers need fbd_trade_status = approved. Pending, rejected, suspended and customers without a trade status cannot order.

Review the application email or go to Users, filter Trade status to Pending, then choose Approve, Reject or Suspend in the row actions. You can also select a status in the user's Trade application profile section. All decisions require manage_woocommerce and permission to edit that user. The admin notice links to pending applications.

Application email decision links use random, hashed tokens stored in fbd_trade_decision_tokens, expire after seven days and require an authorised logged-in manager. Changing the status invalidates both links. Normal admin links and the profile form use WordPress nonces. Approval sends a WooCommerce password-setting link; rejection sends a polite response; suspension sends no email. No password or token is stored in logs. wp_mail failures appear under WooCommerce logs, source fbd-trade, and decision email failures also show an admin notice.

The public application has a nonce, a honeypot and at most three submission attempts per connection in a fixed one-hour transient window. REMOTE_ADDR is hashed; forwarded IP headers are not trusted. On a shared reverse proxy, configure the trusted client IP at the server level. The form intentionally accepts logged-out applicants only and never authenticates pending accounts automatically.

== Product metadata ==

Edit these in the product data Trade tab, or set them with the separate setup script:
* _fbd_line: strips, tubes, tin, twist, spray or kit
* _fbd_price5: tier case price ex VAT; empty means no tier
* _fbd_display_group: spray, strips, caps or empty
* _fbd_includes_display: yes for the Starter Kit, otherwise no/empty
* _fbd_case_label: description shown below the title and in cart item data
* _fbd_units: units per case, for theme margin calculations
* _fbd_rrp: RRP per unit including VAT, for theme margin calculations

Variations inherit empty trade fields from the parent; explicit variation metadata from the setup script takes precedence. Separate flavour products share the same _fbd_line. Only cases with a valid tier price count towards tier quantities, matching calcOrder(). Kits with an empty tier price and free displays never count. Catalogue prices, including current sale prices, are restored on each calculation before applying a tier so reducing quantities cannot retain an old tier price.

Minimum order and delivery progress use goods line totals AFTER coupons and BEFORE VAT, shipping and fees. Displays are explicitly excluded. Match the free-shipping method's coupon calculation to this policy. The minimum is checked again against order lines on both classic and Store API checkout before payment.

One each of spray, strips and caps qualifies for one display. Caps must have the tubes or tin line; CoolTwist does not qualify. Display quantity is max(kit count, qualifying mix ? 1 : 0). The plugin caches the display product ID in fbd_trade_display_product_id and validates its SKU each request. Do not mark the display sold individually or manage scarce stock if kits may require multiple displays. Manual display additions are rejected. Quantity and remove controls are disabled in both carts, and the server resynchronises the gift on cart changes. Order lines read Free counter display unit at zero value.

== User metadata ==

fbd_trade_status: pending, approved, rejected or suspended.
Application data: fbd_trade_business_name, business_type, contact_name, job_title, email, phone, companies_house, vat_number, address1, address2, town, postcode, website, source and terms (each has the fbd_trade_ prefix). fbd_trade_applied_at is a UTC ISO timestamp. Contact and address fields are also copied to WooCommerce billing/shipping metadata with country GB. The application profile shows submitted details read-only; contact/billing edits remain available through WordPress and WooCommerce.

== Blocks ==

The Store API cart extension fbd_trade supplies live delivery/display messages. Its cart-item extension marks the free display. assets/blocks.js uses WooCommerce's checkout filters for the remove control and item name, and the shared OrderMeta slot (including its current ExperimentalOrderMeta name) for progress. Quantity restrictions, all prices, access checks and minimum-order checks are enforced in PHP. No client-provided price or display marker is trusted. WooCommerce owns cart/checkout request nonces and authentication; the plugin's public registration and admin actions provide their own nonce/token checks.

== Verification before launch ==

PHP is not available on the development machine. Run php -l on every PHP file and exercise these cases with WP_DEBUG enabled in a WordPress/WooCommerce staging environment:
* Guest, pending, rejected, suspended, approved, administrator and shop manager price/order access; pre-existing unauthorised carts are emptied.
* Required fields, invalid CH/VAT/postcode, duplicate email, honeypot and fourth IP attempt; valid submission, two emails and complete billing/shipping data.
* Approve/reject while logged out, without permission, with invalid/expired tokens and repeated links; approval password link, profile saves and suspension without email.
* Mixed flavours at four/five cases, reducing to four, repeated totals, sale prices, order scope and non-tiered kits in both carts.
* GBP 49.99/50 and 74.99/75 goods thresholds, coupons, VAT and taxable shipping; direct Store API checkout below minimum.
* Missing display slots, Twist exclusion, mix-only, one/two kits, kit plus mix, removal/quantity changes, session reload and manual display add attempts through classic and Store API routes.
* Both carts show live delivery/display progress and tier item data; zero-value display is present on the order/packing list.

== Data retention ==

Deactivation or removal leaves user metadata, settings and order history intact. There is intentionally no destructive uninstall.php.
