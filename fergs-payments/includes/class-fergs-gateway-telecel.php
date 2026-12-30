<?php
/**
 * Telecel Cash gateway (Paystack mobile money, provider "vod").
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Telecel Cash.
 */
class Fergs_Gateway_Telecel_Cash extends Fergs_Gateway_Paystack {

	/** Paystack provider code for Telecel (formerly Vodafone) Cash. */
	protected $network_code = 'vod';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                  = 'fergs_telecel_cash';
		$this->method_title        = __( 'Telecel Cash', 'fergs-payments' );
		$this->method_description  = __( 'Take Telecel Cash payments through Paystack mobile money (provider “vod”). Add your Paystack secret key under WooCommerce → Ferg’s Payments.', 'fergs-payments' );
		$this->network_label       = __( 'Telecel Cash', 'fergs-payments' );
		$this->default_description = __( 'We send a payment prompt to your Telecel number (the phone in your billing details). Approve it with your PIN on the handset and the order is confirmed.', 'fergs-payments' );
		$this->supports            = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title', $this->method_title );
		$this->description = $this->get_option( 'description', $this->default_description );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}
}
