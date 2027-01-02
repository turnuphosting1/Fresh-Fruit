=== Ferg's Fresh Fruit ===
Contributors: fergsfreshfruit
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Version: 1.1.4
License: GPLv2 or later
Tags: e-commerce, food-and-drink, custom-menu, custom-logo, featured-images, responsive-layout

A bright, modern WooCommerce theme for Ferg's Fresh Fruit — coconut, mango, orange
and blended drinks, delivered across all 16 regions of Ghana.

== Description ==
* WooCommerce-ready: declares support in functions.php, styles WooCommerce's own
  templates (assets/css/woocommerce.css) and does NOT copy or override any
  WooCommerce template file. WooCommerce can be updated freely.
* Home page sections: hero, this week's products, gallery, how it works, delivery
  coverage (all 16 regions), keeping it fresh, reviews, questions, call to action.
* One-click demo import: Appearance → Ferg's Demo Import (or `wp fergs-demo`).
* Public Owner login link in the footer; administrators see Store Activity there
  when the companion plugin is active.
* Header with cart badge (updates live via WooCommerce cart fragments), sticky nav,
  mobile menu, WhatsApp ordering button, floating WhatsApp chat button.
* Always-light cream and white surfaces with leafy green and citrus accents, regardless of device color preference.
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
= 1.1.4 =
* Add an owner login/admin entry point in the storefront footer.

= 1.1.3 =
* Refresh demo product nutrition notes with ingredient-specific, restrained benefit copy.

= 1.1.2 =
* Highlight the Accra orange as a premium citrus pick with responsive product-card styling.

= 1.1.1 =
* Fit complete product images in storefront cards and add product-specific nutrition notes to demo products.

= 1.1.0 =
* Refresh the storefront with a consistently light palette, a produce-led hero and polished responsive product cards.
* Remove system dark-mode styling and bump asset versions to refresh cached theme styles.

= 1.0.0 =
* First release.

== Credits ==
* Photos: bundled with the theme (assets/images), supplied with the Ferg's Fresh Fruit site.
* Fonts: Newsreader, Inter, Noto Sans Mono — Google Fonts (SIL Open Font License).
* Icons: inline SVG drawn for this theme.
