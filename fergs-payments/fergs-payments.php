<?php
/**
 * Plugin Name: Ferg's Payment Gateways
 * Plugin URI: https://fergsfreshfruit.com
 * Description: Ghanaian mobile money and Stripe Checkout for WooCommerce, with an owner-only store activity dashboard.
 * Version: 1.1.0
 * Author: Ferg's Fresh Fruit
 * Author URI: https://fergsfreshfruit.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: fergs-payments
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FERGS_PAY_VERSION', '1.1.0' );
define( 'FERGS_PAY_FILE', __FILE__ );
define( 'FERGS_PAY_DIR', plugin_dir_path( __FILE__ ) );
define( 'FERGS_PAY_URL', plugin_dir_url( __FILE__ ) );

require_once FERGS_PAY_DIR . 'includes/activity-log.php';
register_activation_hook( FERGS_PAY_FILE, 'fergs_activity_log_install' );

// Declare High-Performance Order Storage (HPOS) compatibility — all order reads/writes use the WC_Order CRUD API.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/**
 * Load gateways once WooCommerce is ready.
 */
function fergs_payments_boot() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', 'fergs_payments_requires_wc' );
		return;
	}

	require_once FERGS_PAY_DIR . 'includes/class-fergs-settings.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway-momo.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway-paystack.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway-telecel.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway-airteltigo.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-gateway-stripe.php';
	require_once FERGS_PAY_DIR . 'includes/class-fergs-callbacks.php';

	Fergs_Settings::init();
	Fergs_Callbacks::init();

	add_filter( 'woocommerce_payment_gateways', 'fergs_payments_register_gateways' );

	add_action( 'woocommerce_blocks_payment_method_type_registration', 'fergs_payments_register_blocks' );
}
add_action( 'plugins_loaded', 'fergs_payments_boot', 20 );

/**
 * WooCommerce missing notice.
 */
function fergs_payments_requires_wc() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Ferg’s Payment Gateways needs WooCommerce to be installed and active.', 'fergs-payments' ) . '</p></div>';
	}
}

/**
 * Register the four gateways with WooCommerce.
 *
 * @param array $gateways Gateways.
 * @return array
 */
function fergs_payments_register_gateways( $gateways ) {
	$gateways[] = 'Fergs_Gateway_MTN_Momo';
	$gateways[] = 'Fergs_Gateway_Telecel_Cash';
	$gateways[] = 'Fergs_Gateway_AirtelTigo_Money';
	$gateways[] = 'Fergs_Gateway_Stripe';
	return $gateways;
}

/**
 * Register the same gateways with the block-based checkout (WooCommerce Blocks).
 *
 * @param object $registry Payment method registry.
 */
function fergs_payments_register_blocks( $registry ) {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once FERGS_PAY_DIR . 'includes/class-fergs-blocks.php';
	foreach ( array( 'fergs_mtn_momo', 'fergs_telecel_cash', 'fergs_airteltigo_money', 'fergs_stripe' ) as $id ) {
		$registry->register( new Fergs_Blocks_Method( $id ) );
	}
}

/**
 * Normalise a Ghana phone number to the local 10-digit form (0551234567).
 *
 * @param string $raw Raw phone.
 * @return string Empty string when it is not a Ghana number.
 */
function fergs_payments_normalise_phone( $raw ) {
	$digits = preg_replace( '/\D+/', '', (string) $raw );
	if ( 0 === strpos( $digits, '233' ) && 12 === strlen( $digits ) ) {
		$digits = '0' . substr( $digits, 3 );
	}
	if ( 9 === strlen( $digits ) ) {
		$digits = '0' . $digits;
	}
	return preg_match( '/^0\d{9}$/', $digits ) ? $digits : '';
}

/**
 * Find the gateway instance that started an order's payment.
 *
 * @param WC_Order $order Order.
 * @return WC_Payment_Gateway|null
 */
function fergs_payments_gateway_for_order( $order ) {
	$id = $order->get_meta( '_fergs_pay_gateway' );
	if ( ! $id || ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
		return null;
	}
	$gateways = WC()->payment_gateways()->payment_gateways();
	return isset( $gateways[ $id ] ) ? $gateways[ $id ] : null;
}

/* -------------------------------------------------------------------------
 * Thank-you page: status box + automatic polling until the payment settles
 * ---------------------------------------------------------------------- */

/**
 * Add the "waiting for approval" box and the polling script on the order-received page.
 *
 * @param int $order_id Order ID.
 */
function fergs_payments_thankyou( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->is_paid() ) {
		return;
	}
	$ref = $order->get_meta( '_fergs_pay_ref' );
	if ( ! $ref ) {
		return;
	}
	wp_enqueue_script( 'fergs-poll', FERGS_PAY_URL . 'assets/js/poll.js', array(), FERGS_PAY_VERSION, true );
	wp_localize_script( 'fergs-poll', 'fergsPoll', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'order'   => (int) $order->get_id(),
		'key'     => $order->get_order_key(),
	) );
	$network = $order->get_meta( '_fergs_pay_network' );
	$label   = $network ? $network : __( 'mobile money', 'fergs-payments' );
	?>
	<section class="fergs-poll" data-fergs-poll data-state="pending" aria-live="polite">
		<p><strong>
			<?php
			/* translators: %s: payment network name, e.g. MTN MoMo */
			echo esc_html( sprintf( __( 'Waiting for your %s approval…', 'fergs-payments' ), $label ) );
			?>
		</strong></p>
		<p><?php esc_html_e( 'Approve the payment prompt on your phone and enter your PIN there. This page updates by itself as soon as the payment is confirmed.', 'fergs-payments' ); ?></p>
		<p class="fergs-poll-status"><?php esc_html_e( 'Checking the payment status…', 'fergs-payments' ); ?></p>
	</section>
	<?php
}
add_action( 'woocommerce_thankyou', 'fergs_payments_thankyou', 15 );

/**
 * When Stripe sends the customer back to the order-received page, verify the session
 * with Stripe's API before showing the page (the webhook does the same job server-side).
 *
 * @param int $order_id Order ID.
 */
function fergs_payments_verify_stripe_return( $order_id ) {
	if ( empty( $_GET['fergs_session'] ) || ! class_exists( 'Fergs_Gateway_Stripe' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended — read-only verification against Stripe.
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order || $order->is_paid() ) {
		return;
	}
	$session = sanitize_text_field( wp_unslash( $_GET['fergs_session'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 0 !== strpos( $session, 'cs_' ) ) {
		return;
	}
	$gateway = new Fergs_Gateway_Stripe();
	$gateway->verify_session( $order, $session );
}
add_action( 'woocommerce_before_thankyou', 'fergs_payments_verify_stripe_return' );

/* -------------------------------------------------------------------------
 * AJAX status polling (used by assets/js/poll.js)
 * ---------------------------------------------------------------------- */

/**
 * Return the current state of the order's payment: paid / pending / failed.
 */
function fergs_payments_ajax_poll() {
	$order_id = isset( $_REQUEST['order'] ) ? absint( $_REQUEST['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended — the order key is the credential.
	$key      = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$order    = $order_id ? wc_get_order( $order_id ) : null;

	if ( ! $order || ! $key || ! hash_equals( $order->get_order_key(), $key ) ) {
		wp_send_json( array( 'status' => 'invalid' ), 400 );
	}
	if ( $order->is_paid() ) {
		wp_send_json( array( 'status' => 'paid', 'redirect' => $order->get_checkout_order_received_url() ) );
	}
	$gateway = fergs_payments_gateway_for_order( $order );
	if ( ! $gateway ) {
		wp_send_json( array( 'status' => 'invalid' ) );
	}

	// Throttle remote calls to once every 6 seconds per order.
	$throttle = 'fergs_poll_' . $order->get_id();
	if ( get_transient( $throttle ) ) {
		wp_send_json( array( 'status' => 'pending' ) );
	}
	set_transient( $throttle, 1, 6 );

	$state = $gateway->check_status( $order );
	if ( 'paid' === $state ) {
		wp_send_json( array( 'status' => 'paid', 'redirect' => $order->get_checkout_order_received_url() ) );
	}
	if ( 'failed' === $state ) {
		wp_send_json( array( 'status' => 'failed' ) );
	}
	wp_send_json( array( 'status' => 'pending' ) );
}
add_action( 'wp_ajax_fergs_pay_poll', 'fergs_payments_ajax_poll' );
add_action( 'wp_ajax_nopriv_fergs_pay_poll', 'fergs_payments_ajax_poll' );
