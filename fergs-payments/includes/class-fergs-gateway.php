<?php
/**
 * Base class shared by the four Ferg's gateways.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract gateway: settings fields, process_payment and shared helpers.
 */
abstract class Fergs_Gateway extends WC_Payment_Gateway {

	public $has_fields = false;

	/** Label stored on the order (e.g. "MTN MoMo"). */
	protected $network_label = '';

	/** Default checkout description. */
	protected $default_description = '';

	/**
	 * Only "enabled", "title" and "description" live on each gateway; credentials are shared.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Enable / Disable', 'fergs-payments' ),
				'type'    => 'checkbox',
				'label'   => sprintf( /* translators: %s: gateway name */ __( 'Enable %s at checkout', 'fergs-payments' ), $this->method_title ),
				'default' => 'no',
			),
			'title'       => array(
				'title'       => __( 'Title', 'fergs-payments' ),
				'type'        => 'text',
				'default'     => $this->method_title,
				'desc_tip'    => true,
				'description' => __( 'What the customer sees at checkout.', 'fergs-payments' ),
			),
			'description' => array(
				'title'   => __( 'Description', 'fergs-payments' ),
				'type'    => 'textarea',
				'default' => $this->default_description,
			),
		);
	}

	/**
	 * Hidden until enabled and configured.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}
		if ( ! $this->is_configured() ) {
			return false;
		}
		return parent::is_available();
	}

	/**
	 * Are the shared credentials present?
	 *
	 * @return bool
	 */
	abstract protected function is_configured();

	/**
	 * Start the payment with the provider.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $phone Normalised 0XXXXXXXXX phone (empty for card payments).
	 * @return array|WP_Error array( 'ref', 'processor', 'note', optional 'paid' => true, optional 'redirect' => url ).
	 */
	abstract protected function initiate( $order, $phone );

	/**
	 * Ask the provider what happened to the payment.
	 *
	 * @param WC_Order $order Order.
	 * @return string 'paid' | 'pending' | 'failed'
	 */
	abstract public function check_status( $order );

	/**
	 * Does this method need the customer's mobile money number (billing phone)?
	 *
	 * @return bool
	 */
	public function needs_phone() {
		return true;
	}

	/**
	 * Checkout: kick off the payment.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'failure' );
		}
		if ( ! $this->is_configured() ) {
			wc_add_notice( __( 'This payment method is not set up yet — please choose another method.', 'fergs-payments' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$phone = '';
		if ( $this->needs_phone() ) {
			$phone = fergs_payments_normalise_phone( $order->get_billing_phone() );
			if ( ! $phone ) {
				wc_add_notice( __( 'Add a Ghana mobile money number in the billing phone field (e.g. 055 123 4567) and try again.', 'fergs-payments' ), 'error' );
				return array( 'result' => 'failure' );
			}
		}

		$res = $this->initiate( $order, $phone );
		if ( is_wp_error( $res ) ) {
			$this->log( sprintf( 'Order %d (%s): %s', $order->get_id(), $this->id, $res->get_error_message() ) );
			wc_add_notice( $res->get_error_message(), 'error' );
			return array( 'result' => 'failure' );
		}

		$order->update_meta_data( '_fergs_pay_gateway', $this->id );
		$order->update_meta_data( '_fergs_pay_processor', $res['processor'] );
		$order->update_meta_data( '_fergs_pay_ref', $res['ref'] );
		$order->update_meta_data( '_fergs_pay_network', $this->network_label ? $this->network_label : $this->method_title );
		if ( $phone ) {
			$order->update_meta_data( '_fergs_pay_phone', $phone );
		}
		if ( ! empty( $res['note'] ) ) {
			$order->add_order_note( $res['note'] );
		}

		// Paid immediately (some wallets approve at once).
		if ( ! empty( $res['paid'] ) ) {
			$order->payment_complete( $res['ref'] );
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}
			return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
		}

		// Hosted page (Stripe): send the customer there; the order stays "pending".
		if ( ! empty( $res['redirect'] ) ) {
			$order->save();
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}
			return array( 'result' => 'success', 'redirect' => $res['redirect'] );
		}

		// Prompt sent to the phone: put the order on hold until the customer approves it.
		$order->update_status( 'on-hold' );
		$order->save();
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
	}

	/**
	 * Write to the WooCommerce log (WooCommerce → Status → Logs, source "fergs-payments").
	 *
	 * @param string $message Message.
	 */
	protected function log( $message ) {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->info( $message, array( 'source' => 'fergs-payments' ) );
		}
	}
}
