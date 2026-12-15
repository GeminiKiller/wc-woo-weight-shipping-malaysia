=== Weight Based Shipping for WooCommerce ===
Requires at least: 6.4
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.1.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Shipping rates by parcel weight (J&T Express preset included) with free shipping by order amount and/or quantity.

== Features ==

* Two pricing modes:
  - First weight + each additional weight (e.g. first 1 kg RM8, each extra 1 kg RM2). Started steps are charged in full.
  - Weight range table (e.g. up to 1 kg RM8, up to 3 kg RM12, ...), with optional per-kg charge above the last row.
* One-click courier presets: J&T Express (Within Peninsular, Peninsular to Sabah/Sarawak/Labuan, Within Sabah/Sarawak).
* Handling fee (fixed or %), minimum/maximum charge, maximum parcel weight.
* Shipping class & category rules: add RM X per order, per item or per kg for e.g. "Bulky" or "Fragile" products,
  or hide the method when such a product is in the cart.
* One-click Malaysia zone setup: creates "Peninsular Malaysia" and "East Malaysia" zones with the right J&T preset
  (based on whether you ship from Peninsular or Sabah/Sarawak).
* Volumetric weight (L x W x H / 5000 or 6000), and a fallback weight for products with no weight.
* Free shipping rules per zone: order amount, item quantity, max parcel weight, matched with ANY or ALL.
  Count the amount before or after coupons, with or without tax, and leave chosen categories or shipping classes out of the count.
  Free-shipping coupons are supported.
* "Add RM30.00 more to get FREE shipping!" notice on the classic and block Cart/Checkout (updates live),
  or anywhere with the [wcws_free_shipping_notice] shortcode.
* Compatible with HPOS and the Cart/Checkout blocks.

== Setup (Malaysia example) ==

1. Upload the zip in Plugins > Add New > Upload Plugin, then activate. WooCommerce must be active.
2. WooCommerce > Settings > General: set the currency to MYR. Products > Weight unit can be kg or g (converted automatically).
3. Set a weight on every product (Product data > Shipping).
4. WooCommerce > Settings > Shipping: click "Create zones" in the "Set up Malaysia zones" box
   (or Plugins > Weight Based Shipping > "Malaysia zone setup"). This creates:
   - "Peninsular Malaysia": all states except Sabah, Sarawak and Labuan.
   - "East Malaysia": Sabah, Sarawak, Labuan.
   If you already have a zone covering Malaysia, drag the new zones above it.
   (Or create the zones yourself and add Weight Based Shipping to each.)
5. In each zone, click Edit on Weight Based Shipping:
   - Pick a J&T preset and click "Load preset", then adjust the prices to your own J&T rate card.
   - Tick "Enable free shipping rules" and set your conditions, e.g. Order amount at least 150 OR Item quantity at least 5.
   - Optional: under "Shipping class & category rules" add extras, e.g. Bulky: add RM5 per item, or Fragile: hide this method.
     (Create shipping classes in WooCommerce > Settings > Shipping > Classes and assign them to products.)
   - Save.

You can add several Weight Based Shipping methods to one zone (e.g. "J&T Express" and "J&T Express - Bulky") with different settings.

== Important: J&T rates ==

J&T Express has no public rate API for regular sellers. The preset numbers are typical counter rates, given as a starting point only.
Check them against your own J&T account or rate card. You can edit them after loading the preset, or override them in code:

    add_filter( 'wcws_jnt_rates', function ( $rates ) {
        $rates['peninsular']['first_price'] = 6.50;
        return $rates;
    } );

== Extending (for developers) ==

* Add a courier preset: implement WCWS_Preset and add it with the `wcws_presets` filter.
* Shipping class & category rules are evaluated by WCWS_Surcharges (pure PHP, unit tested).
* Add a free-shipping condition: implement WCWS_Condition and add it with the `wcws_free_shipping_conditions` filter.
  Pass extra data to conditions with the `wcws_condition_context` filter.
* `wcws_shipping_cost` (cost, context, method, package): change the final price. Return null to hide the method.
* `wcws_is_free_shipping` (bool, context, method, package): override the free decision.
* `wcws_free_shipping_notice` (message, remaining, method): change the notice text.

== Tests ==

    php tests/run.php

== Changelog ==

= 1.1.0 =
* New: shipping class & category rules (extra charge per order / item / kg, or hide the method).
* New: one-click Malaysia zone setup with J&T presets, with a warning when another zone would take priority.
* Tested with WordPress 6.4 + WooCommerce 8.0.4 up to WooCommerce 11.3.2; minimum versions updated to match.
* Automated tests on GitHub (PHP 7.4 to 8.4).

= 1.0.1 =
* Fix: block Checkout (and possibly Cart) could stay stuck on its loading screen. The free-shipping notice is now added next to the block instead of inside its markup.

= 1.0.0 =
* First release.
