=== Ferg's Fresh Fruit ===
Contributors: fergsfreshfruit
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Version: 1.0.0
License: GPLv2 or later
Tags: e-commerce, food-and-drink, custom-menu, custom-logo, featured-images, responsive-layout

A warm editorial WooCommerce theme for Ferg's Fresh Fruit — coconut, mango, orange
and blended drinks, delivered across all 16 regions of Ghana.

== Description ==
* WooCommerce-ready: declares support in functions.php, styles WooCommerce's own
  templates (assets/css/woocommerce.css) and does NOT copy or override any
  WooCommerce template file. WooCommerce can be updated freely.
* Home page sections: hero, this week's products, gallery, how it works, delivery
  coverage (all 16 regions), keeping it fresh, reviews, questions, call to action.
* One-click demo import: Appearance → Ferg's Demo Import (or `wp fergs-demo`).
* Header with cart badge (updates live via WooCommerce cart fragments), sticky nav,
  mobile menu, WhatsApp ordering button, floating WhatsApp chat button.
* Light and dark styles follow the visitor's device setting.
* Contact details, announcement bar and hero copy are editable in Appearance → Customize → Ferg's details.

== Installation ==
1. Appearance → Themes → Add New → Upload Theme → fergs-fresh-fruit.zip → Activate.
2. Install and activate WooCommerce (Plugins → Add New).
3. Appearance → Ferg's Demo Import → "Import demo content" (optional).
4. For payments, install the companion plugin "Ferg's Payment Gateways"
   (fergs-payments.zip): MTN MoMo, Telecel Cash, AirtelTigo Money and Stripe cards.

== Demo import ==
Creates: 5 products (SKU FERGS-*), categories Fruit and From the blender,
the photos (copied into the Media Library), pages Home/Shop/Cart/Checkout/My account/
Delivery & Coverage/Questions/About/Contact, primary and footer menus, Ghana store
settings (currency GHS), a "Ghana" shipping zone with a Flat rate (cost 0 — set your
own fee) and Local pickup, three product reviews and two sample orders.
Re-running is safe: products are matched by SKU, pages and menus are reused.

== Payment gateways ==
The companion plugin registers four WooCommerce gateways:
* MTN MoMo — direct MTN MoMo Collections API (RequestToPay), customer approves a prompt on their phone.
* Telecel Cash — Paystack mobile money (provider "vod").
* AirtelTigo Money — Paystack mobile money (provider "atl").
* Card payments — Stripe Checkout (hosted, PCI-friendly).
All gateways live in the plugin, not the theme, so you can switch themes without losing payments.

== Frequently asked ==
* Why are WooCommerce templates not in the theme? Because copying them freezes
  WooCommerce's markup at one version. This theme hooks into WooCommerce instead
  (see inc/woocommerce.php) and ships one generic woocommerce.php wrapper.
* Checkout: the demo import uses WooCommerce's classic [woocommerce_checkout] and
  [woocommerce_cart] shortcodes, which this theme styles in full.

== Changelog ==
= 1.0.0 =
* First release.

== Credits ==
* Photos: bundled with the theme (assets/images), supplied with the Ferg's Fresh Fruit site.
* Fonts: Newsreader, Inter, Noto Sans Mono — Google Fonts (SIL Open Font License).
* Icons: inline SVG drawn for this theme.
