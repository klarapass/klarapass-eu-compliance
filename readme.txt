=== KlaraPass EU Compliance ===
Contributors: klarapass
Tags: woocommerce, gpsr, omnibus, digital-product-passport, eu-compliance
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-JS EU GPSR safety disclosures, 30-day EU Omnibus prior-price tracking, withdrawal link helper, and optional KlaraPass GS1 QR Passport sync.

== Description ==

**KlaraPass EU Compliance for WooCommerce** helps European and cross-border WooCommerce merchants comply with core EU e-commerce product safety and pricing laws without slowing down storefront page speed.

The plugin works **100% locally out of the box** with zero external account required, and offers optional opt-in synchronization with [KlaraPass Cloud](https://klarapass.com) for 12-language GS1 Digital Product Passports and SHA-256 sealed audit exports.

### Core Features (100% Local & Free)

* **EU GPSR Art. 19 Product Safety Box (Reg. 2023/988):** Automatically renders Manufacturer legal name, postal address, electronic contact, EU Responsible Person details, GTIN/Batch identification, France Triman / Info-Tri notice, and safety warnings inside a lightweight, Zero-JS HTML5 `<details>` accordion on WooCommerce product pages.
* **Store-Wide Defaults + Per-Product Overrides:** Configure your Manufacturer and EU Responsible Person once in **WooCommerce -> KlaraPass EU Compliance**, or override per product in the **EU GPSR & DPP** Product Data tab.
* **EU Omnibus 30-Day Lowest Prior Price Tracker (Dir. 2019/2161 Art. 6a):** Automatically logs timestamped local price history whenever a product price is updated and displays the lowest price from the past 30 days on discounted products.
* **EU Withdrawal Link Helper (Dir. 2023/2673):** Optionally display a direct link to your 14-day EU Right of Withdrawal page or 2-step withdrawal portal inside the product compliance box.
* **Shortcode Support:** Use `[klarapass_eu_passport]` anywhere in Elementor, Bricks, Divi, or Block themes.
* **WooCommerce HPOS Compatible & Zero JavaScript:** Declares full compatibility with WooCommerce High-Performance Order Storage and loads zero frontend JavaScript for zero Lighthouse performance impact.

### Optional KlaraPass Cloud Sync (Opt-In)

When you connect an optional [KlaraPass](https://klarapass.com) workspace (free tier includes up to 15 active products):

* **12-Language ISO/IEC 18975 GS1 Digital Product Passports:** Auto-match WooCommerce products by GTIN/EAN to link live 12-language Digital Product Passports ready for 2027 EU Battery & ESPR rules.
* **Cryptographic SHA-256 EU Omnibus Proof Ledger:** Optionally seal price changes in KlaraPass Cloud to export inspector-ready SHA-256 30-day Omnibus Proof CSVs.

== External services ==

This plugin operates completely locally by default and does **not** send any data to external servers unless the store administrator explicitly configures a KlaraPass WooCommerce API key in **WooCommerce -> KlaraPass EU Compliance**.

When explicitly configured and triggered by the store administrator, the plugin connects to the **KlaraPass API** (`https://klarapass.com`):

* **Passport Synchronization (manual click on "Test Connection & Sync Passports Now"):** Sends your configured KlaraPass API key (`Authorization: Bearer ...`) to `https://klarapass.com/api/integrations/woocommerce/passports` to retrieve your workspace's published Digital Product Passport metadata (GTIN, manufacturer, EU Responsible Person, passport URL).
* **Omnibus Price Sealing (only when the opt-in "Cloud Omnibus SHA-256 Sealing" checkbox is enabled):** Sends the store hostname, WooCommerce product ID, SKU, product title, currency, and price whenever a product price changes to `https://klarapass.com/api/integrations/woocommerce/omnibus` to create a SHA-256 sealed 30-day Omnibus audit record.

Service provider: KlaraPass ([https://klarapass.com](https://klarapass.com))
Terms of Service: [https://klarapass.com/terms](https://klarapass.com/terms)
Privacy Policy: [https://klarapass.com/privacy](https://klarapass.com/privacy)

== Installation ==

1. Upload the `klarapass-eu-compliance` folder to `/wp-content/plugins/` or upload the ZIP file via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress (requires WooCommerce 7.0 or newer).
3. Navigate to **WooCommerce -> KlaraPass EU Compliance** to enter your default Manufacturer and EU Responsible Person details.
4. Optionally edit any product and open the **EU GPSR & DPP** tab to add GTIN, batch/lot numbers, France Triman notice, or custom safety warnings.
5. (Optional) Paste your KlaraPass WooCommerce API Key from KlaraPass Studio to sync 12-language Digital Product Passports and SHA-256 Omnibus sealing.

== Frequently Asked Questions ==

= Does this plugin work without a KlaraPass account? =

Yes. All EU GPSR Art. 19 disclosures, per-product overrides, local 30-day EU Omnibus price tracking, and the `[klarapass_eu_passport]` shortcode work 100% locally without creating an external account.

= Does this plugin slow down my WooCommerce store? =

No. It loads zero frontend JavaScript and only enqueues a tiny (<2 KB) CSS file on single product pages, using native HTML5 `<details>` elements.

= Is it compatible with WooCommerce HPOS? =

Yes. The plugin explicitly declares compatibility with WooCommerce High-Performance Order Storage (`custom_order_tables`).

= How do I place the compliance box in Elementor or Block themes? =

Place the `[klarapass_eu_passport]` shortcode anywhere on your product template. You can also target a specific product using `[klarapass_eu_passport product_id="123"]`.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Added Zero-JS EU GPSR (Reg. 2023/988) product safety accordion with store-wide defaults and per-product overrides.
* Added automatic local 30-day EU Omnibus prior-price tracker and storefront disclosure.
* Added EU Dir. 2023/2673 withdrawal link helper and `[klarapass_eu_passport]` shortcode.
* Added optional opt-in KlaraPass Cloud sync for 12-language GS1 Digital Product Passports and SHA-256 Omnibus sealing.
* Declared WooCommerce HPOS compatibility.

== Upgrade Notice ==

= 1.0.0 =
Initial release of KlaraPass EU GPSR, Omnibus & Digital Product Passport for WooCommerce.
