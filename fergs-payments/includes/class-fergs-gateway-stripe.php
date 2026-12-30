<?php
/**
 * Stripe gateway — hosted Stripe Checkout (debit/credit cards).
 *
 * Flow: POST https://api.stripe.com/v1/checkout/sessions (mode=payment) → redirect the
 * customer to Stripe's page → on return the session is verified with
 * GET /v1/checkout/sessions/{id}; the checkout.session.completed webhook does the
 * same server-side. Card data never touches the WordPress site.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stripe Checkout gateway.
 */
class Fergs_Gateway_Stripe extends Fergs_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                  = 'fergs_stripe';
		$this->method_title        = __( 'Card payments (Stripe)', 'fergs-payments' );
		$this->method_description  = __( 'Debit and credit cards (Visa, Mastercard and more) on Stripe’s hosted checkout page. Add your Stripe secret key under WooCommerce → Ferg’s Payments.', 'fergs-payments' );
		$this->network_label       = __( 'Card', 'fergs-payments' );
		$this->default_description = __( 'Pay securely by debit or credit card on Stripe’s checkout page. You will be taken there to finish the payment and brought back here.', 'fergs-payments' );
		$this->supports            = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title', $this->method_title );
		$this->description = $this->get_option( 'description', $this->default_description );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Cards don't need a mobile money phone.
	 *
	 * @return bool
	 */
	public function needs_phone() {
		return false;
	}

	/**
	 * Stripe secret key present?
	 *
	 * @return bool
	 */
	protected function is_configured() {
		return (bool) Fergs_Settings::get( 'stripe_secret' );
	}

	/**
	 * Create a Checkout Session and send the customer to Stripe.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $phone Unused.
	 * @return array|WP_Error
	 */
	protected function initiate( $order, $phone ) {
		$key     = Fergs_Settings::get( 'stripe_secret' );
		$email   = $order->get_billing_email();
		// Stripe replaces the literal {CHECKOUT_SESSION_ID} in the success URL.
		$success = $order->get_checkout_order_received_url() . '&fergs_session={CHECKOUT_SESSION_ID}';
		$params  = array(
			'mode'                                         => 'payment',
			'success_url'                                  => $success,
			'cancel_url'                                   => $order->get_checkout_payment_url(),
			'client_reference_id'                          => (string) $order->get_id(),
			'customer_email'                               => $email,
			'line_items[0][quantity]'                      => 1,
			'line_items[0][price_data][currency]'          => strtolower( $order->get_currency() ? $order->get_currency() : 'GHS' ),
			'line_items[0][price_data][unit_amount]'       => (int) round( (float) $order->get_total() * 100 ),
			'line_items[0][price_data][product_data][name]' => sprintf( 'Ferg’s Fresh Fruit — order %s', $order->get_order_number() ),
			'metadata[order_id]'                           => (string) $order->get_id(),
			'payment_intent_data[metadata][order_id]'      => (string) $order->get_id(),
		);
		$res = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array(
			'timeout' => 40,
			'headers' => array(
				'Authorization' => 'Bearer ' . $key,
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			'body'    => http_build_query( $params ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.urlencode_urlencode — Stripe expects form encoding.
		) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'fergs_stripe_http', __( 'Could not reach Stripe. Please try again or choose another payment method.', 'fergs-payments' ) );
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $json['id'] ) || empty( $json['url'] ) ) {
			$msg = isset( $json['error']['message'] ) ? $json['error']['message'] : __( 'unknown error', 'fergs-payments' );
			return new WP_Error( 'fergs_stripe', sprintf( /* translators: %s: error message */ __( 'Stripe refused the payment: %s', 'fergs-payments' ), $msg ) );
		}
		return array(
			'ref'       => $json['id'],
			'processor' => 'stripe',
			'redirect'  => $json['url'],
			'note'      => sprintf( /* translators: %s: session id */ __( 'Stripe Checkout session %s created. Waiting for the customer to pay by card.', 'fergs-payments' ), $json['id'] ),
		);
	}

	/**
	 * Ask Stripe about the session.
	 *
	 * @param WC_Order $order Order.
	 * @return string 'paid' | 'pending' | 'failed'
	 */
	public function check_status( $order ) {
		return $this->verify_session( $order, $order->get_meta( '_fergs_pay_ref' ) );
	}

	/**
	 * Verify a Checkout Session and complete the order when it is paid.
	 *
	 * @param WC_Order $order      Order.
	 * @param string   $session_id Stripe Checkout Session id.
	 * @return string 'paid' | 'pending' | 'failed'
	 */
	public function verify_session( $order, $session_id ) {
		$key = Fergs_Settings::get( 'stripe_secret' );
		if ( ! $key || ! $session_id ) {
			return 'pending';
		}
		$res = wp_remote_get( 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode( $session_id ), array(
			'timeout' => 25,
			'headers' => array( 'Authorization' => 'Bearer ' . $key ),
		) );
		if ( is_wp_error( $res ) ) {
			return 'pending';
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $json['id'] ) ) {
			return 'pending';
		}
		// Never complete a session that belongs to another order.
		if ( ! empty( $json['metadata']['order_id'] ) && (int) $json['metadata']['order_id'] !== (int) $order->get_id() ) {
			return 'failed';
		}
		$status = isset( $json['payment_status'] ) ? (string) $json['payment_status'] : '';
		if ( in_array( $status, array( 'paid', 'no_payment_required' ), true ) ) {
			$amount   = isset( $json['amount_total'] ) ? (int) $json['amount_total'] : 0;
			$expected = (int) round( (float) $order->get_total() * 100 );
			if ( $amount < $expected ) {
				$order->add_order_note( __( 'Stripe reported a smaller amount than the order total — the order was not marked as paid.', 'fergs-payments' ) );
				return 'failed';
			}
			$order->payment_complete( $json['id'] );
			$order->add_order_note( __( 'Stripe: card payment confirmed.', 'fergs-payments' ) );
			return 'paid';
		}
		if ( 'expired' === $status ) {
			return 'failed';
		}
		return 'pending';
	}
}
