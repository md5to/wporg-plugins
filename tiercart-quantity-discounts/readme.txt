=== TierCart Quantity Discounts for WooCommerce ===
Contributors: md5to
Tags: woocommerce, quantity discount, tiered pricing, bulk discount, volume discount
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tiered quantity discounts for WooCommerce: "buy 3, save 10%". Tier table on product pages and "add 2 more to save" nudges in the cart.

== Description ==

TierCart lets you reward bigger orders with simple quantity tiers: buy 3 and save 10%, buy 5 and save 15%, or pay a fixed price per unit from 10 units.

**Free features**

* Tiers per product (simple and variable products), as many as you need.
* Three tier types: percent off, amount off each unit, or fixed price per unit.
* Optional: count all variations of the same product together (2 red + 1 blue = 3).
* Tier table on the product page (highlights the tier for the chosen quantity). Also available as the `[tiercart_tiers]` shortcode.
* "Add 2 more to save 10% on T-Shirt" nudge in the cart (the text can be changed in the settings). Works in the classic cart and in the Cart block.
* Crossed-out original price in the classic cart, savings summary in the Cart block.
* Discounts are applied to the cart item price on `woocommerce_before_calculate_totals`, so totals, taxes, coupons, emails and orders all stay consistent with the classic cart and the Cart and Checkout blocks.
* HPOS (custom order tables) compatible. No order data is changed directly.

**Pro add-on (optional, separate plugin)**

This plugin is complete on its own. An optional Pro add-on, sold separately on [md5to.com](https://md5to.com/plugins/tiercart/), adds:

* Store-wide and category rules (with parent categories).
* Mix and match: count every product in a rule or category together.
* Role-based tiers, for example wholesale customers.
* Schedule rules with start and end dates.
* Cart total tiers: discount the whole order from a subtotal amount, with a "spend X more" nudge.

TierCart does not store customer data and does not contact external services.

== Installation ==

1. Upload the `tiercart-quantity-discounts` folder to `/wp-content/plugins/` or install the zip from Plugins > Add New.
2. Activate the plugin. WooCommerce must be active.
3. Edit a product, open Product data > Volume discounts and add tiers.
4. Optional: adjust texts in WooCommerce > Settings > Products > Volume discounts (TierCart).

== Frequently Asked Questions ==

= Does it work with the Cart and Checkout blocks? =

Yes. Prices are changed before totals are calculated, which the Store API uses too. The cart nudge is added above the Cart block and is updated live from the Store API data.

= How are variations counted? =

By default all variations of the same product count together. Untick "Variations" in the settings to count each variation separately.

= Does it work with coupons? =

Yes. Coupons apply on top of the discounted unit price.

= Does it slow my store down? =

No. There are no extra database tables or remote calls; scripts load only on product and cart pages that need them.

== Screenshots ==

1. Tier table on the product page.
2. Product data > Volume discounts tab.
3. Classic cart with crossed-out prices and the "add 2 more" nudge.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
