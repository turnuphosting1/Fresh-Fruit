<?php
/**
 * MTN MoMo gateway — direct MTN MoMo Collections API (RequestToPay).
 *
 * Flow: create a token (API user + API key) → POST /collection/v1_0/requesttopay with
 * the customer's MSISDN → the customer approves the prompt on their phone → the order
 * is confirmed by polling GET /collection/v1_0/requesttopay/{referenceId}, the MTN
 * callback, or the "check status" poll on the thank-you page.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MTN MoMo gateway.
 */
class Fergs_Gateway_MTN_Momo extends Fergs_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'fergs_mtn_momo';
		$this->method_title       = __( 'MTN MoMo', 'fergs-payments' );
		$this->method_description = __( 'Take MTN Mobile Money directly through the MTN MoMo Collections API. The customer receives a prompt on their phone and approves it with their PIN. Add your MTN API credentials under WooCommerce → Ferg’s Payments.', 'fergs-payments' );
		$this->network_label      = __( 'MTN MoMo', 'fergs-payments' );
		$this->default_description = __( 'We send a payment prompt to your MTN number (the phone in your billing details). Approve it with your PIN on the handset and the order is confirmed.', 'fergs-payments' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title', $this->method_title );
		$this->description = $this->get_option( 'description', $this->default_description );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Credentials present?
	 *
	 * @return bool
	 */
	protected function is_configured() {
		return (bool) ( Fergs_Settings::get( 'mtn_subscription_key' ) && Fergs_Settings::get( 'mtn_api_user' ) && Fergs_Settings::get( 'mtn_api_key' ) );
	}

	/**
	 * Environment is sandbox?
	 *
	 * @return bool
	 */
	protected function is_sandbox() {
		return 'production' !== Fergs_Settings::get( 'mtn_target_env', 'sandbox' );
	}

	/**
	 * API base URL.
	 *
	 * @return string
	 */
	protected function api_host() {
		return $this->is_sandbox() ? 'https://sandbox.momodeveloper.mtn.com' : 'https://proxy.momoapi.mtn.com';
	}

	/**
	 * X-Target-Environment header value.
	 *
	 * @return string
	 */
	protected function target_env() {
		return $this->is_sandbox() ? 'sandbox' : Fergs_Settings::get( 'mtn_env_code', 'mtnghana' );
	}

	/**
	 * Access token (cached until shortly before it expires).
	 *
	 * @return string|WP_Error
	 */
	protected function token() {
		$cached = get_transient( 'fergs_mtn_token' );
		if ( $cached ) {
			return $cached;
		}
		$res = wp_remote_post( $this->api_host() . '/collection/token/', array(
			'timeout' => 30,
			'headers' => array(
				'Authorization'             => 'Basic ' . base64_encode( Fergs_Settings::get( 'mtn_api_user' ) . ':' . Fergs_Settings::get( 'mtn_api_key' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode — HTTP Basic auth.
				'Ocp-Apim-Subscription-Key' => Fergs_Settings::get( 'mtn_subscription_key' ),
				'Content-Length'            => '0',
			),
		) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'fergs_mtn_token_http', __( 'Could not reach MTN MoMo. Please try again or choose another payment method.', 'fergs-payments' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 300 || empty( $body['access_token'] ) ) {
			return new WP_Error( 'fergs_mtn_token', __( 'MTN MoMo refused the connection — check the API user, API key, subscription key and environment under WooCommerce → Ferg’s Payments.', 'fergs-payments' ) );
		}
		$ttl = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 3600;
		set_transient( 'fergs_mtn_token', $body['access_token'], max( 60, $ttl - 120 ) );
		return $body['access_token'];
	}

	/**
	 * Request a payment from the customer's phone.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $phone Local phone 0XXXXXXXXX.
	 * @return array|WP_Error
	 */
	protected function initiate( $order, $phone ) {
		$token = $this->token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$ref    = wp_generate_uuid4();
		$msisdn = '233' . substr( $phone, 1 ); // MTN expects the country code without "+".
		$body   = array(
			'amount'       => number_format( (float) $order->get_total(), 2, '.', '' ),
			'currency'     => $order->get_currency() ? $order->get_currency() : 'GHS',
			'externalId'   => (string) $order->get_order_number(),
			'payer'        => array(
				'partyIdType' => 'MSISDN',
				'partyId'     => $msisdn,
			),
			'payerMessage' => mb_substr( sprintf( 'Ferg’s Fresh Fruit order %s', $order->get_order_number() ), 0, 60 ),
			'payeeNote'    => 'Thank you for your order',
		);
		$res = wp_remote_post( $this->api_host() . '/collection/v1_0/requesttopay', array(
			'timeout' => 30,
			'headers' => array(
				'Authorization'             => 'Bearer ' . $token,
				'X-Reference-Id'            => $ref,
				'X-Target-Environment'      => $this->target_env(),
				'Ocp-Apim-Subscription-Key' => Fergs_Settings::get( 'mtn_subscription_key' ),
				'Content-Type'              => 'application/json',
				'X-Callback-Url'            => WC()->api_request_url( 'fergs_momo' ),
			),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'fergs_mtn_http', __( 'Could not reach MTN MoMo. Please try again or choose another payment method.', 'fergs-payments' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 202 !== $code && 200 !== $code ) {
			return new WP_Error( 'fergs_mtn_request', __( 'MTN MoMo could not start the payment. Please try again or choose another payment method.', 'fergs-payments' ) );
		}
		return array(
			'ref'       => $ref,
			'processor' => 'mtn',
			'note'      => sprintf(
				/* translators: 1: phone number, 2: reference id */
				__( 'MTN MoMo payment requested for %1$s (reference %2$s). Waiting for the customer to approve the prompt with their PIN.', 'fergs-payments' ),
				$phone,
				$ref
			),
		);
	}

	/**
	 * Ask MTN for the payment status.
	 *
	 * @param WC_Order $order Order.
	 * @return string 'paid' | 'pending' | 'failed'
	 */
	public function check_status( $order ) {
		$ref   = $order->get_meta( '_fergs_pay_ref' );
		$token = $this->token();
		if ( ! $ref || is_wp_error( $token ) ) {
			return 'pending';
		}
		$res = wp_remote_get( $this->api_host() . '/collection/v1_0/requesttopay/' . rawurlencode( $ref ), array(
			'timeout' => 20,
			'headers' => array(
				'Authorization'             => 'Bearer ' . $token,
				'X-Target-Environment'      => $this->target_env(),
				'Ocp-Apim-Subscription-Key' => Fergs_Settings::get( 'mtn_subscription_key' ),
			),
		) );
		if ( is_wp_error( $res ) ) {
			return 'pending';
		}
		$body   = json_decode( wp_remote_retrieve_body( $res ), true );
		$status = isset( $body['status'] ) ? strtoupper( (string) $body['status'] ) : '';
		if ( 'SUCCESSFUL' === $status ) {
			$order->payment_complete( $ref );
			$order->add_order_note( __( 'MTN MoMo: payment approved by the customer.', 'fergs-payments' ) );
			return 'paid';
		}
		if ( 'FAILED' === $status ) {
			$reason = isset( $body['reason'] ) ? $body['reason'] : '';
			$order->update_status( 'failed', sprintf( __( 'MTN MoMo: payment was not approved (%s).', 'fergs-payments' ), $reason ? $reason : __( 'no reason given', 'fergs-payments' ) ) );
			return 'failed';
		}
		return 'pending';
	}
}
