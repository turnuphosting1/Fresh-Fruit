<?php
/**
 * Small helper functions used across templates.
 *
 * @package Fergs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults for every theme option (overridable from Appearance → Customize).
 *
 * @return array
 */
function fergs_defaults() {
	return array(
		'phone'         => '+233 54 428 0950',
		'whatsapp'      => '233544280950',
		'email'         => 'hello@fergsfreshfruit.com',
		'announcement'  => 'Delivering to all 16 regions of Ghana · Order by Thursday evening for the weekend',
		'hero_eyebrow'  => 'Grown in Greater Accra · Delivered across Ghana',
		'hero_title'    => 'Ghana-grown.<br>Picked for <i class="o">you.</i>',
		'hero_lead'     => 'Coconuts, mangoes and oranges grown around Greater Accra, picked ripe and delivered to your door. Find fresh fruit and small-batch drinks with delivery across Ghana.',
		'footer_blurb'  => 'Coconut, mango and orange grown in Greater Accra, delivered across Ghana.',
	);
}

/**
 * Read a theme option with its default.
 *
 * @param string $key Option key.
 * @return string
 */
function fergs_option( $key ) {
	$defaults = fergs_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return (string) get_theme_mod( 'fergs_' . $key, $default );
}

/**
 * WhatsApp number as digits only.
 *
 * @return string
 */
function fergs_whatsapp_number() {
	return preg_replace( '/\D+/', '', fergs_option( 'whatsapp' ) );
}

/**
 * Build a wa.me link with a pre-filled message.
 *
 * @param string $text Message.
 * @return string
 */
function fergs_wa_link( $text = '' ) {
	$number = fergs_whatsapp_number();
	$url    = 'https://wa.me/' . $number;
	if ( '' !== $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return $url;
}

/**
 * Shop URL (WooCommerce shop page, or /shop/ as a fallback).
 *
 * @return string
 */
function fergs_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( $url ) {
			return $url;
		}
	}
	return home_url( '/shop/' );
}

/**
 * Inline SVG icons (no icon font, no external requests).
 *
 * @param string $name Icon name.
 * @return string
 */
function fergs_icon( $name ) {
	$open = '<svg class="ic ic-' . esc_attr( $name ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
	switch ( $name ) {
		case 'bag':
			return $open . '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>';
		case 'menu':
			return $open . '<path d="M4 7h16M4 12h16M4 17h16"/></svg>';
		case 'close':
			return $open . '<path d="M6 6l12 12M18 6L6 18"/></svg>';
		case 'chat':
			return $open . '<path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.3H7l-4 2.2v-4.1A8.2 8.2 0 0 1 2 11.5 8.4 8.4 0 0 1 10.5 3h1A8.4 8.4 0 0 1 20 11.5z"/></svg>';
		case 'phone':
			return $open . '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>';
		case 'mail':
			return $open . '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>';
		case 'pin':
			return $open . '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>';
		default:
			return $open . '<path d="M5 12l5 5L20 7"/></svg>';
	}
}

/**
 * Logo: the uploaded custom logo, or the built-in mark + name.
 */
function fergs_site_logo() {
	if ( has_custom_logo() ) {
		echo '<div class="site-logo">';
		the_custom_logo();
		echo '</div>';
		return;
	}
	?>
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<svg width="34" height="42" viewBox="0 0 38 46" aria-hidden="true"><circle cx="19" cy="27" r="18" fill="#ef8b2e"/><path d="M18 10Q18 1 29 0Q29 9 18 10" fill="#315b3b"/></svg>
		<span><b>FERG’S</b><small>FRESH FRUIT</small></span>
	</a>
	<?php
}

/**
 * Primary menu fallback when no menu has been assigned yet.
 */
function fergs_fallback_menu() {
	echo '<ul class="menu">';
	printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( '/' ) ), esc_html__( 'Home', 'fergs' ) );
	printf( '<li><a href="%s">%s</a></li>', esc_url( fergs_shop_url() ), esc_html__( 'Shop', 'fergs' ) );
	printf( '<li><a href="%s#delivery">%s</a></li>', esc_url( home_url( '/' ) ), esc_html__( 'Delivery', 'fergs' ) );
	printf( '<li><a href="%s#faq">%s</a></li>', esc_url( home_url( '/' ) ), esc_html__( 'Questions', 'fergs' ) );
	echo '</ul>';
}

/**
 * Footer menu fallback.
 */
function fergs_footer_menu() {
	echo '<ul class="menu">';
	printf( '<li><a href="%s">%s</a></li>', esc_url( fergs_shop_url() ), esc_html__( 'Shop', 'fergs' ) );
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'cart' ) ), esc_html__( 'Cart', 'fergs' ) );
		printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'checkout' ) ), esc_html__( 'Checkout', 'fergs' ) );
		printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'myaccount' ) ), esc_html__( 'My account', 'fergs' ) );
	}
	echo '</ul>';
}

/**
 * Header cart count (replaced by WooCommerce's cart fragments after add-to-cart).
 */
function fergs_cart_count() {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	echo '<span class="cart-count">' . esc_html( $count ) . '</span>';
}
