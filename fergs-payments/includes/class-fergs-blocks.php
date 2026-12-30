<?php
/**
 * Block-based checkout integration (WooCommerce Blocks).
 *
 * The classic checkout uses the gateway classes directly; for the block checkout the
 * same four gateways are exposed through WooCommerce Blocks' payment method registry.
 * The customer's billing phone (already collected by the block checkout) is the
 * mobile money number, so no extra fields are needed.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {

	/**
	 * Registers one gateway with the block checkout.
	 */
	class Fergs_Blocks_Method extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

		/**
		 * Constructor.
		 *
		 * @param string $name Gateway id.
		 */
		public function __construct( $name ) {
			$this->name = $name;
		}

		/**
		 * Load the gateway's saved settings.
		 */
		public function initialize() {
			$this->settings = get_option( 'woocommerce_' . $this->name . '_settings', array() );
		}

		/**
		 * Only offer the method when the gateway is enabled, configured and available.
		 *
		 * @return bool
		 */
		public function is_active() {
			if ( empty( $this->settings['enabled'] ) || 'yes' !== $this->settings['enabled'] ) {
				return false;
			}
			if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
				return false;
			}
			$gateways = WC()->payment_gateways()->payment_gateways();
			return isset( $gateways[ $this->name ] ) && $gateways[ $this->name ]->is_available();
		}

		/**
		 * Script that registers the method in the block checkout.
		 *
		 * @return array
		 */
		public function get_payment_method_script_handles() {
			wp_register_script(
				'fergs-payments-blocks',
				FERGS_PAY_URL . 'assets/js/blocks.js',
				array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
				FERGS_PAY_VERSION,
				true
			);
			return array( 'fergs-payments-blocks' );
		}

		/**
		 * Data handed to the block checkout script.
		 *
		 * @return array
		 */
		public function get_payment_method_data() {
			return array(
				'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : $this->name,
				'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : '',
				'supports'    => array( 'features' => array( 'products' ) ),
			);
		}
	}
}
