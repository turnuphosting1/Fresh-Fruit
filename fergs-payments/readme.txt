=== Ferg's Payment Gateways ===
Contributors: fergsfreshfruit
Requires at least: 6.4
Requires PHP: 7.4
Tested up to: 7.2
Version: 1.1.0
License: GPLv2 or later
Requires Plugins: woocommerce
WC requires at least: 8.0
WC tested up to: 11.4

Mobile money and card payments for WooCommerce, built for Ghana:
* MTN MoMo — direct MTN MoMo Collections API (RequestToPay).
* Telecel Cash — Paystack mobile money (provider "vod").
* AirtelTigo Money — Paystack mobile money (provider "atl").
* Card payments — Stripe Checkout (hosted, PCI-friendly).
* Owner-only Store Activity dashboard with searchable product, order, demo import
  and payment/store settings history.

== Store activity ==
WooCommerce → Store Activity is available to administrators only. It records product
creation/updates, order status changes, successful demo imports, and payment/store
settings changes. Entries include the responsible store user or WooCommerce system,
timestamp and related record. Payment credential values and customer details are not
stored.
Sign in to the installed WordPress site at `/wp-admin/`. With WooCommerce active,
find the page under WooCommerce → Store Activity; if WooCommerce is inactive, find it
under Tools → Store Activity. The static storefront preview cannot authenticate users.

== How it works ==
1. Mobile money: at checkout the customer chooses the network. The plugin sends a
   charge to the phone number in their billing details (Ghana numbers, e.g. 055 123 4567,
   also accepted as +233…). They approve the prompt with their PIN. The order moves to
   "On hold" until approved, then "Processing" — or "Failed" if it is declined.
   The order-received page checks the status automatically; webhooks/callbacks confirm
   it server-side too.
2. Cards (Stripe): the customer is redirected to Stripe's hosted Checkout page and
   returned to the order-received page, which verifies the session with Stripe.

== Setup ==
1. Activate WooCommerce, then this plugin.
2. WooCommerce → Ferg's Payments: paste your credentials.
   * Telecel Cash / AirtelTigo Money: Paystack secret key. Copy the Paystack webhook URL
     into your Paystack dashboard (Settings → API Keys & Webhooks).
   * MTN MoMo: Collections subscription key, API user (reference ID) and API key from
     the MTN MoMo Developer Portal, plus the environment (sandbox / production, default
     production target "mtnghana"). Copy the MTN callback URL if your project uses callbacks.
   * Stripe: secret key and webhook signing secret. Add the Stripe webhook URL for
     checkout.session.completed.
3. WooCommerce → Settings → Payments: enable the methods you want, edit titles/descriptions.

== Requirements & notes ==
* Currency: mobile money in Ghana must be GHS. Set WooCommerce currency to GHS (the
  Ferg's Fresh Fruit theme's demo import does this).
* Mobile money number: taken from the customer's billing phone at checkout.
* Paystack may answer "send_otp" for some networks/wallets; in that case the customer is
  asked to use another method (the plugin does not collect a Paystack OTP in-page).
* Compatible with HPOS (High-Performance Order Storage) and the block checkout.

== Changelog ==
= 1.1.0 =
* Add an administrator-only store activity dashboard and event history.

= 1.0.0 =
* First release: MTN MoMo, Telecel Cash, AirtelTigo Money, Stripe Checkout.
