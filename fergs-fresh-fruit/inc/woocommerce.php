<?php
/**
 * WooCommerce integration.
 *
 * The theme integrates with WooCommerce through its public hooks and declares
 * support in functions.php. It does NOT copy WooCommerce template files into the
 * theme, so WooCommerce can be updated without a template conflict — and the
 * theme never edits WooCommerce core.
 *
 * @package Fergs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hook adjustments (only when WooCommerce is active).
 */
function fergs_wc_setup() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Swap WooCommerce's default page wrappers for the theme's own grid wrapper.
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	add_action( 'woocommerce_before_main_content', 'fergs_wc_wrapper_start', 10 );
	add_action( 'woocommerce_after_main_content', 'fergs_wc_wrapper_end', 10 );

	// "Ask on WhatsApp" next to the add-to-cart button.
	add_action( 'woocommerce_after_add_to_cart_button', 'fergs_wc_whatsapp_button' );
	add_action( 'woocommerce_before_shop_loop_item_title', 'fergs_wc_citrus_ribbon', 8 );
	add_action( 'woocommerce_after_shop_loop_item_title', 'fergs_wc_loop_product_benefit', 11 );

	// WooCommerce's default stylesheet is replaced by assets/css/woocommerce.css.
	add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

	// Product grid defaults.
	add_filter( 'loop_shop_columns', 'fergs_wc_columns' );
	add_filter( 'loop_shop_per_page', 'fergs_wc_per_page' );
	add_filter( 'woocommerce_post_class', 'fergs_wc_product_classes', 10, 2 );
	add_filter( 'woocommerce_output_related_products_args', 'fergs_wc_related_args' );

	// Keep the header cart badge in sync with WooCommerce's AJAX fragments.
	add_filter( 'woocommerce_add_to_cart_fragments', 'fergs_wc_cart_fragments' );
}
add_action( 'after_setup_theme', 'fergs_wc_setup', 20 );

/**
 * Opening wrapper for shop, archive and single-product views.
 */
function fergs_wc_wrapper_start() {
	echo '<div class="wrap wc-wrap">';
}

/**
 * Closing wrapper.
 */
function fergs_wc_wrapper_end() {
	echo '</div>';
}

/**
 * Columns in the product loop.
 *
 * @return int
 */
function fergs_wc_columns() {
	return 3;
}

/**
 * Products per page.
 *
 * @return int
 */
function fergs_wc_per_page() {
	return 12;
}

/**
 * Related products: three across, one row.
 *
 * @param array $args Args.
 * @return array
 */
function fergs_wc_related_args( $args ) {
	$args['posts_per_page'] = 3;
	$args['columns']        = 3;
	return $args;
}

/**
 * Add a distinct card class to the demo citrus product.
 *
 * @param array      $classes Product classes.
 * @param WC_Product $product Product.
 * @return array
 */
function fergs_wc_product_classes( $classes, $product ) {
	if ( $product instanceof WC_Product && 'FERGS-ORANGE' === $product->get_sku() ) {
		$classes[] = 'fergs-citrus-featured';
	}
	return $classes;
}

/**
 * Premium harvest label for the demo orange product.
 */
function fergs_wc_citrus_ribbon() {
	global $product;

	if ( $product instanceof WC_Product && 'FERGS-ORANGE' === $product->get_sku() ) {
		echo '<span class="fergs-citrus-ribbon">' . esc_html__( 'Accra citrus pick', 'fergs' ) . '</span>';
	}
}

/**
 * Nutrition note for demo products in WooCommerce product loops.
 */
function fergs_wc_loop_product_benefit() {
	global $product;

	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	$benefit = get_post_meta( $product->get_id(), '_fergs_health_benefit', true );
	if ( ! $benefit ) {
		return;
	}

	printf(
		'<p class="fergs-product-benefit"><span>%s</span> %s</p>',
		esc_html__( 'Nutrition', 'fergs' ),
		esc_html( $benefit )
	);
}

/**
 * Cart fragment for the header badge.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function fergs_wc_cart_fragments( $fragments ) {
	ob_start();
	fergs_cart_count();
	$fragments['span.cart-count'] = ob_get_clean();
	return $fragments;
}

/**
 * "Ask on WhatsApp" button on single product pages (pre-filled with the product name).
 */
function fergs_wc_whatsapp_button() {
	global $product;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}
	$price = $product->get_price();
	$text  = sprintf(
		/* translators: 1: product name, 2: price */
		__( 'Hello Ferg’s! I have a question about %1$s (%2$s).', 'fergs' ),
		$product->get_name(),
		wp_strip_all_tags( wc_price( $price ) )
	);
	printf(
		'<a class="btn btn-line wa-order" target="_blank" rel="noopener" href="%s">%s %s</a>',
		esc_url( fergs_wa_link( $text ) ),
		fergs_icon( 'chat' ), // phpcs:ignore WordPress.Security.EscapeOutput — static SVG.
		esc_html__( 'Ask on WhatsApp', 'fergs' )
	);
}

/**
 * Shortcode helper for the front page: render a set of products.
 *
 * @param mixed  $products Array of WC_Product or empty.
 * @param string $columns  Columns.
 */
function fergs_render_products( $products, $columns = 3 ) {
	if ( empty( $products ) || ! shortcode_exists( 'products' ) ) {
		return;
	}
	$ids = array();
	foreach ( $products as $p ) {
		$ids[] = $p->get_id();
	}
	echo do_shortcode( '[products ids="' . esc_attr( implode( ',', $ids ) ) . '" columns="' . esc_attr( $columns ) . '" orderby="post__in"]' );
}

/**
 * Choose products for the home page: featured first, then newest.
 *
 * @param int $limit Number.
 * @return array
 */
function fergs_home_products( $limit = 6 ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$products = wc_get_products( array(
		'status'   => 'publish',
		'limit'    => $limit,
		'featured' => true,
		'orderby'  => 'menu_order',
		'order'    => 'ASC',
	) );
	if ( empty( $products ) ) {
		$products = wc_get_products( array(
			'status'  => 'publish',
			'limit'   => $limit,
			'orderby' => 'date',
			'order'   => 'DESC',
		) );
	}
	return $products;
}
