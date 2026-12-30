<?php
/**
 * Shared credentials screen: WooCommerce → Ferg's Payments.
 *
 * One page holds the keys for all four gateways (Paystack, MTN MoMo, Stripe);
 * each gateway's own WooCommerce settings hold only "enabled / title / description".
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings helper.
 */
class Fergs_Settings {

	const OPTION = 'fergs_payments';

	/**
	 * All saved settings.
	 *
	 * @return array
	 */
	public static function all() {
		$settings = get_option( self::OPTION, array() );
		return is_array( $settings ) ? $settings : array();
	}

	/**
	 * One setting with a default.
	 *
	 * @param string $key     Key.
	 * @param string $default Default.
	 * @return string
	 */
	public static function get( $key, $default = '' ) {
		$all = self::all();
		return ( isset( $all[ $key ] ) && '' !== $all[ $key ] ) ? (string) $all[ $key ] : $default;
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Submenu under WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( "Ferg's Payments", 'fergs-payments' ),
			__( "Ferg's Payments", 'fergs-payments' ),
			'manage_woocommerce',
			'fergs-payments',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting( 'fergs_payments_group', self::OPTION, array(
			'type'              => 'array',
			'sanitize_callback' => array( __CLASS__, 'sanitize' ),
		) );
	}

	/**
	 * Sanitize on save.
	 *
	 * @param array $input Input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$out  = self::all();
		$keys = array( 'paystack_secret', 'mtn_subscription_key', 'mtn_api_user', 'mtn_api_key', 'mtn_target_env', 'mtn_env_code', 'stripe_secret', 'stripe_webhook_secret' );
		$input = is_array( $input ) ? $input : array();
		foreach ( $keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( trim( (string) $input[ $key ] ) );
			}
		}
		if ( ! in_array( isset( $out['mtn_target_env'] ) ? $out['mtn_target_env'] : '', array( 'sandbox', 'production' ), true ) ) {
			$out['mtn_target_env'] = 'sandbox';
		}
		if ( empty( $out['mtn_env_code'] ) ) {
			$out['mtn_env_code'] = 'mtnghana';
		}
		return $out;
	}

	/**
	 * Render the settings screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$s = self::all();
		$field = function ( $key, $default = '' ) use ( $s ) {
			return isset( $s[ $key ] ) ? $s[ $key ] : $default;
		};
		?>
		<div class="wrap">
			<h1><?php esc_html_e( "Ferg's Payments", 'fergs-payments' ); ?></h1>
			<p style="max-width:76ch"><?php esc_html_e( 'Enter the credentials for the payment services you use. Then enable each payment method under WooCommerce → Settings → Payments, where you can also change its title and description.', 'fergs-payments' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'fergs_payments_group' ); ?>
				<h2><?php esc_html_e( 'Telecel Cash & AirtelTigo Money — Paystack', 'fergs-payments' ); ?></h2>
				<p><?php esc_html_e( 'Paystack mobile money collects Telecel Cash (provider “vod”) and AirtelTigo Money (provider “atl”) in Ghana. Use your live secret key (sk_live_…) once you are ready to take real payments, or a test key (sk_test_…) to try the flow.', 'fergs-payments' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fergs_paystack_secret"><?php esc_html_e( 'Paystack secret key', 'fergs-payments' ); ?></label></th>
						<td><input type="password" autocomplete="off" class="regular-text" id="fergs_paystack_secret" name="fergs_payments[paystack_secret]" value="<?php echo esc_attr( $field( 'paystack_secret' ) ); ?>" placeholder="sk_live_…"> </td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Webhook URL', 'fergs-payments' ); ?></th>
						<td><code><?php echo esc_html( WC()->api_request_url( 'fergs_paystack' ) ); ?></code>
						<p class="description"><?php esc_html_e( 'Paste this under Settings → API Keys & Webhooks in your Paystack dashboard so approved payments confirm the order even if the customer closes the page.', 'fergs-payments' ); ?></p></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'MTN MoMo — direct MTN MoMo Collections API', 'fergs-payments' ); ?></h2>
				<p><?php esc_html_e( 'From the MTN MoMo Developer Portal: subscribe to Collections, then create an API User and an API Key. For production, the target environment for Ghana is usually “mtnghana” — change it if your MTN project says otherwise.', 'fergs-payments' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fergs_mtn_sub"><?php esc_html_e( 'Collections subscription key', 'fergs-payments' ); ?></label></th>
						<td><input type="password" autocomplete="off" class="regular-text" id="fergs_mtn_sub" name="fergs_payments[mtn_subscription_key]" value="<?php echo esc_attr( $field( 'mtn_subscription_key' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="fergs_mtn_user"><?php esc_html_e( 'API user (reference ID)', 'fergs-payments' ); ?></label></th>
						<td><input type="text" autocomplete="off" class="regular-text" id="fergs_mtn_user" name="fergs_payments[mtn_api_user]" value="<?php echo esc_attr( $field( 'mtn_api_user' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="fergs_mtn_key"><?php esc_html_e( 'API key', 'fergs-payments' ); ?></label></th>
						<td><input type="password" autocomplete="off" class="regular-text" id="fergs_mtn_key" name="fergs_payments[mtn_api_key]" value="<?php echo esc_attr( $field( 'mtn_api_key' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="fergs_mtn_env"><?php esc_html_e( 'Environment', 'fergs-payments' ); ?></label></th>
						<td>
							<select id="fergs_mtn_env" name="fergs_payments[mtn_target_env]">
								<option value="sandbox" <?php selected( $field( 'mtn_target_env', 'sandbox' ), 'sandbox' ); ?>><?php esc_html_e( 'Sandbox (testing)', 'fergs-payments' ); ?></option>
								<option value="production" <?php selected( $field( 'mtn_target_env', 'sandbox' ), 'production' ); ?>><?php esc_html_e( 'Production', 'fergs-payments' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="fergs_mtn_code"><?php esc_html_e( 'Production target environment code', 'fergs-payments' ); ?></label></th>
						<td><input type="text" class="regular-text" id="fergs_mtn_code" name="fergs_payments[mtn_env_code]" value="<?php echo esc_attr( $field( 'mtn_env_code', 'mtnghana' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Sent as the X-Target-Environment header in production (sandbox mode always uses “sandbox”).', 'fergs-payments' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Callback URL', 'fergs-payments' ); ?></th>
						<td><code><?php echo esc_html( WC()->api_request_url( 'fergs_momo' ) ); ?></code>
						<p class="description"><?php esc_html_e( 'Optional — send it as the callback when you register your MTN API user. The plugin also re-checks every payment with MTN directly, so a callback is never trusted on its own.', 'fergs-payments' ); ?></p></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Card payments — Stripe', 'fergs-payments' ); ?></h2>
				<p><?php esc_html_e( 'Customers pay on Stripe’s hosted checkout page (Visa, Mastercard and more), so card details never touch your site.', 'fergs-payments' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fergs_stripe_secret"><?php esc_html_e( 'Stripe secret key', 'fergs-payments' ); ?></label></th>
						<td><input type="password" autocomplete="off" class="regular-text" id="fergs_stripe_secret" name="fergs_payments[stripe_secret]" value="<?php echo esc_attr( $field( 'stripe_secret' ) ); ?>" placeholder="sk_live_… or sk_test_…"></td>
					</tr>
					<tr>
						<th scope="row"><label for="fergs_stripe_wh"><?php esc_html_e( 'Stripe webhook signing secret', 'fergs-payments' ); ?></label></th>
						<td><input type="password" autocomplete="off" class="regular-text" id="fergs_stripe_wh" name="fergs_payments[stripe_webhook_secret]" value="<?php echo esc_attr( $field( 'stripe_webhook_secret' ) ); ?>" placeholder="whsec_…"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Webhook URL', 'fergs-payments' ); ?></th>
						<td><code><?php echo esc_html( WC()->api_request_url( 'fergs_stripe' ) ); ?></code>
						<p class="description"><?php esc_html_e( 'Add this endpoint in Stripe → Developers → Webhooks for the event checkout.session.completed, then paste its signing secret above.', 'fergs-payments' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
