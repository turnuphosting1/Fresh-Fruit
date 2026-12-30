<?php
/**
 * Webhooks / callbacks:
 *   ?wc-api=fergs_paystack  — Paystack charge.success (HMAC-SHA512 signature)
 *   ?wc-api=fergs_stripe    — Stripe checkout.session.completed (Stripe-Signature)
 *   ?wc-api=fergs_momo      — MTN MoMo callback; the status is always re-checked with MTN
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Callback handlers.
 */
class Fergs_Callbacks {

	/**
	 * Hook the WooCommerce API endpoints.
	 */
	public static function init() {
		add_action( 'woocommerce_api_fergs_paystack', array( __CLASS__, 'paystack' ) );
		add_action( 'woocommerce_api_fergs_stripe', array( __CLASS__, 'stripe' ) );
		add_action( 'woocommerce_api_fergs_momo', array( __CLASS__, 'momo' ) );
	}

	/**
	 * Find an order by one of the plugin's meta keys.
	 *
	 * @param string $key   Meta key.
	 * @param string $value Meta value.
	 * @return WC_Order|null
	 */
	protected static function order_by_meta( $key, $value ) {
		if ( ! $value || ! function_exists( 'wc_get_orders' ) ) {
			return null;
		}
		$orders = wc_get_orders( array(
			'limit'      => 1,
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query — indexed lookup by the payment reference.
				array(
					'key'   => $key,
					'value' => $value,
				),
			),
		) );
		return $orders ? $orders[0] : null;
	}

	/**
	 * Paystack webhook.
	 */
	public static function paystack() {
		$secret = Fergs_Settings::get( 'paystack_secret' );
		$raw    = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents — raw request body.
		$sig    = isset( $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ) ) : '';

		if ( ! $secret || ! $sig || ! hash_equals( hash_hmac( 'sha512', $raw, $secret ), $sig ) ) {
			status_header( 401 );
			exit;
		}
		$event = json_decode( $raw, true );
		if ( is_array( $event ) && isset( $event['event'] ) && 'charge.success' === $event['event'] ) {
			$data = isset( $event['data'] ) && is_array( $event['data'] ) ? $event['data'] : array();
			$ref  = isset( $data['reference'] ) ? sanitize_text_field( $data['reference'] ) : '';
			$order = self::order_by_meta( '_fergs_pay_ref', $ref );
			if ( $order && ! $order->is_paid() && isset( $data['status'] ) && 'success' === $data['status'] ) {
				$amount   = isset( $data['amount'] ) ? (int) $data['amount'] : 0;
				$expected = (int) round( (float) $order->get_total() * 100 );
				if ( $amount >= $expected ) {
					$order->payment_complete( $ref );
					$order->add_order_note( __( 'Paystack webhook: payment confirmed.', 'fergs-payments' ) );
				} else {
					$order->add_order_note( __( 'Paystack webhook: amount smaller than the order total — not marked as paid.', 'fergs-payments' ) );
				}
			}
		}
		status_header( 200 );
		exit;
	}

	/**
	 * Stripe webhook.
	 */
	public static function stripe() {
		$secret = Fergs_Settings::get( 'stripe_webhook_secret' );
		$raw    = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents — raw request body.
		$header = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ) : '';

		if ( ! $secret || ! self::stripe_signature_ok( $raw, $header, $secret ) ) {
			status_header( 401 );
			exit;
		}
		$event = json_decode( $raw, true );
		$types = array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded' );
		if ( is_array( $event ) && isset( $event['type'] ) && in_array( $event['type'], $types, true ) ) {
			$session  = isset( $event['data']['object'] ) && is_array( $event['data']['object'] ) ? $event['data']['object'] : array();
			$order_id = isset( $session['metadata']['order_id'] ) ? absint( $session['metadata']['order_id'] ) : 0;
			$order    = $order_id ? wc_get_order( $order_id ) : null;
			$paid     = isset( $session['payment_status'] ) && in_array( $session['payment_status'], array( 'paid', 'no_payment_required' ), true );
			if ( $order && ! $order->is_paid() && $paid ) {
				$amount   = isset( $session['amount_total'] ) ? (int) $session['amount_total'] : 0;
				$expected = (int) round( (float) $order->get_total() * 100 );
				if ( $amount >= $expected ) {
					$order->payment_complete( isset( $session['id'] ) ? $session['id'] : '' );
					$order->add_order_note( __( 'Stripe webhook: payment confirmed.', 'fergs-payments' ) );
				} else {
					$order->add_order_note( __( 'Stripe webhook: amount smaller than the order total — not marked as paid.', 'fergs-payments' ) );
				}
			}
		}
		status_header( 200 );
		exit;
	}

	/**
	 * Validate a Stripe-Signature header (t=…,v1=…).
	 *
	 * @param string $payload Raw body.
	 * @param string $header  Header value.
	 * @param string $secret  Endpoint signing secret.
	 * @return bool
	 */
	protected static function stripe_signature_ok( $payload, $header, $secret ) {
		$parts = array();
		foreach ( explode( ',', (string) $header ) as $piece ) {
			$kv = explode( '=', $piece, 2 );
			if ( 2 === count( $kv ) ) {
				$parts[ trim( $kv[0] ) ][] = trim( $kv[1] );
			}
		}
		if ( empty( $parts['t'][0] ) || empty( $parts['v1'] ) ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $parts['t'][0] . '.' . $payload, $secret );
		foreach ( $parts['v1'] as $candidate ) {
			if ( hash_equals( $expected, $candidate ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * MTN MoMo callback — never trusted on its own: the order status is re-queried from MTN.
	 */
	public static function momo() {
		$raw  = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents — raw request body.
		$data = json_decode( $raw, true );
		$ref  = '';
		if ( is_array( $data ) ) {
			if ( isset( $data['referenceId'] ) ) {
				$ref = sanitize_text_field( $data['referenceId'] );
			} elseif ( isset( $data['reference_id'] ) ) {
				$ref = sanitize_text_field( $data['reference_id'] );
			}
		}
		if ( ! $ref && isset( $_GET['referenceId'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ref = sanitize_text_field( wp_unslash( $_GET['referenceId'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$order = self::order_by_meta( '_fergs_pay_ref', $ref );
		if ( $order ) {
			$gateway = fergs_payments_gateway_for_order( $order );
			if ( $gateway ) {
				$gateway->check_status( $order );
			}
		}
		status_header( 200 );
		echo 'ok';
		exit;
	}
}
