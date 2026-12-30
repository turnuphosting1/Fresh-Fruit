<?php
/**
 * AirtelTigo Money gateway (Paystack mobile money, provider "atl").
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AirtelTigo Money.
 */
class Fergs_Gateway_AirtelTigo_Money extends Fergs_Gateway_Paystack {

	/** Paystack provider code for AirtelTigo Money. */
	protected $network_code = 'atl';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                  = 'fergs_airteltigo_money';
		$this->method_title        = __( 'AirtelTigo Money', 'fergs-payments' );
		$this->method_description  = __( 'Take AirtelTigo Money payments through Paystack mobile money (provider “atl”). Add your Paystack secret key under WooCommerce → Ferg’s Payments.', 'fergs-payments' );
		$this->network_label       = __( 'AirtelTigo Money', 'fergs-payments' );
		$this->default_description = __( 'We send a payment prompt to your AirtelTigo number (the phone in your billing details). Approve it with your PIN on the handset and the order is confirmed.', 'fergs-payments' );
		$this->supports            = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title', $this->method_title );
		$this->description = $this->get_option( 'description', $this->default_description );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}
}
