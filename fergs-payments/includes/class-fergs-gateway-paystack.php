<?php
/**
 * Paystack mobile money base class (used by Telecel Cash and AirtelTigo Money).
 *
 * Flow (Paystack Charge API): POST https://api.paystack.co/charge with
 * mobile_money { phone, provider } → Paystack sends a prompt to the phone →
 * the customer approves with their PIN → confirmed by the charge.success webhook,
 * or by GET https://api.paystack.co/transaction/verify/{reference}.
 *
 * Providers (Paystack Ghana): mtn = MTN MoMo, vod = Telecel Cash, atl = AirtelTigo Money.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared Paystack charge logic.
 */
abstract class Fergs_Gateway_Paystack extends Fergs_Gateway {

	/** Paystack provider code: mtn | vod | atl. */
	protected $network_code = '';

	/**
	 * Paystack secret key present?
	 *
	 * @return bool
	 */
	protected function is_configured() {
		return (bool) Fergs_Settings::get( 'paystack_secret' );
	}

	/**
	 * Send the charge (prompt) to the customer's phone.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $phone Local phone.
	 * @return array|WP_Error
	 */
	protected function initiate( $order, $phone ) {
		$secret = Fergs_Settings::get( 'paystack_secret' );
		$ref    = 'FERG-' . $order->get_order_number() . '-' . strtolower( wp_generate_password( 8, false ) );
		$email  = $order->get_billing_email();
		if ( ! $email ) {
			$email = 'orders@' . wp_parse_url( home_url(), PHP_URL_HOST );
		}
		$body = array(
			'email'        => $email,
			'amount'       => (int) round( (float) $order->get_total() * 100 ), // pesewas.
			'currency'     => $order->get_currency() ? $order->get_currency() : 'GHS',
			'reference'    => $ref,
			'mobile_money' => array(
				'phone'    => $phone,
				'provider' => $this->network_code,
			),
			'metadata'     => array(
				'order_id' => $order->get_id(),
				'network'  => $this->network_code,
			),
		);
		$res = wp_remote_post( 'https://api.paystack.co/charge', array(
			'timeout' => 40,
			'headers' => array(
				'Authorization' => 'Bearer ' . $secret,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'fergs_paystack_http', __( 'Could not reach the mobile money service. Please try again or choose another payment method.', 'fergs-payments' ) );
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $json['status'] ) || empty( $json['data']['status'] ) ) {
			$msg = isset( $json['message'] ) ? $json['message'] : __( 'unknown error', 'fergs-payments' );
			return new WP_Error( 'fergs_paystack', sprintf( /* translators: %s: error message */ __( 'The mobile money service refused the payment: %s', 'fergs-payments' ), $msg ) );
		}
		$status = (string) $json['data']['status'];

		if ( 'success' === $status ) {
			return array(
				'ref'       => $ref,
				'processor' => 'paystack',
				'paid'      => true,
				'note'      => sprintf( /* translators: %s: network name */ __( 'Paystack: %s payment confirmed immediately.', 'fergs-payments' ), $this->network_label ),
			);
		}
		if ( in_array( $status, array( 'send_otp', 'send_birthday', 'send_address', 'send_phone', 'failed', 'abandoned' ), true ) ) {
			return new WP_Error( 'fergs_paystack_step', __( 'Your network asked for an extra confirmation step that this checkout cannot complete. Please choose another payment method, or pay on delivery.', 'fergs-payments' ) );
		}
		// "pay_offline" (and similar): the prompt is on its way to the phone.
		return array(
			'ref'       => $ref,
			'processor' => 'paystack',
			'note'      => sprintf(
				/* translators: 1: network name, 2: phone */
				__( 'Paystack: %1$s payment prompt sent to %2$s. Waiting for the customer to approve it with their PIN.', 'fergs-payments' ),
				$this->network_label,
				$phone
			),
		);
	}

	/**
	 * Verify the charge with Paystack.
	 *
	 * @param WC_Order $order Order.
	 * @return string 'paid' | 'pending' | 'failed'
	 */
	public function check_status( $order ) {
		$secret = Fergs_Settings::get( 'paystack_secret' );
		$ref    = $order->get_meta( '_fergs_pay_ref' );
		if ( ! $secret || ! $ref ) {
			return 'pending';
		}
		$res = wp_remote_get( 'https://api.paystack.co/transaction/verify/' . rawurlencode( $ref ), array(
			'timeout' => 25,
			'headers' => array( 'Authorization' => 'Bearer ' . $secret ),
		) );
		if ( is_wp_error( $res ) ) {
			return 'pending';
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $json['data']['status'] ) ) {
			return 'pending';
		}
		$status = (string) $json['data']['status'];
		if ( 'success' === $status ) {
			$amount   = isset( $json['data']['amount'] ) ? (int) $json['data']['amount'] : 0;
			$expected = (int) round( (float) $order->get_total() * 100 );
			if ( $amount < $expected ) {
				$order->add_order_note( __( 'Paystack reported a smaller amount than the order total — the order was not marked as paid.', 'fergs-payments' ) );
				return 'failed';
			}
			$order->payment_complete( $ref );
			$order->add_order_note( sprintf( /* translators: %s: network name */ __( 'Paystack: %s payment confirmed.', 'fergs-payments' ), $this->network_label ) );
			return 'paid';
		}
		if ( in_array( $status, array( 'failed', 'abandoned', 'reversed' ), true ) ) {
			$order->update_status( 'failed', sprintf( /* translators: %s: network name */ __( 'Paystack: %s payment was not approved.', 'fergs-payments' ), $this->network_label ) );
			return 'failed';
		}
		return 'pending';
	}
}
