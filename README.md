# Weight Based Shipping for WooCommerce (Malaysia)

A WooCommerce shipping method that charges by parcel weight, with J&T Express presets and free-shipping rules.

## Features

- **Weight pricing:** "first kg + each extra kg" (J&T style; part of a step counts as a full step) or a weight-range table.
- **J&T Express presets:** Within Peninsular, Peninsular to Sabah/Sarawak/Labuan, and Within Sabah/Sarawak. Every value can be edited after loading.
  The preset prices are placeholders. Replace them with your own J&T rate card.
- **Shipping class & category rules:** add RM X per order, per item or per kg for e.g. Bulky or Fragile products, or hide the method for them.
- **One-click Malaysia zones:** creates Peninsular Malaysia and East Malaysia zones with the right J&T preset.
- **Extras:** handling fee (fixed or %), minimum and maximum charge, maximum parcel weight, volumetric weight (÷5000 / ÷6000), and a fallback weight for products with no weight.
- **Free shipping per zone:** by order amount and/or item quantity (ANY or ALL), before or after coupons, with or without tax, excluding chosen categories or shipping classes. Free-shipping coupons are supported.
- **"Add RM30.00 more to get FREE shipping!" notice** on classic and block Cart/Checkout (updates live), plus the `[wcws_free_shipping_notice]` shortcode.
- Compatible with HPOS and the Cart/Checkout blocks.
- Extendable: add couriers (`wcws_presets`) and free-shipping conditions (`wcws_free_shipping_conditions`). See `readme.txt` for every hook.

## Install

1. Download this repository as a ZIP, or zip the plugin files into a folder named `wc-weight-shipping`.
2. In WordPress, go to Plugins → Add New → Upload Plugin, upload the zip and activate it. WooCommerce must be active.
3. Go to WooCommerce → Settings → Shipping and click **Create zones** in the "Set up Malaysia zones" box. Then edit **Weight Based Shipping** in each zone to check the J&T prices and set up free shipping.

Requires WordPress 6.4+, WooCommerce 8.0+ and PHP 7.4+. Tested up to WooCommerce 11.3.

Full setup steps are in [`readme.txt`](readme.txt).

## Tests

```bash
php tests/run.php
```

The tests also run on GitHub for PHP 7.4 to 8.4 on every push.

## License

[MIT](LICENSE)
