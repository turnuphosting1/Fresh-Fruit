<?php
/**
 * Ferg's Fresh Fruit theme functions.
 *
 * @package Fergs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FERGS_VERSION', '1.0.0' );
define( 'FERGS_DIR', get_template_directory() );
define( 'FERGS_URI', get_template_directory_uri() );

require_once FERGS_DIR . '/inc/template-tags.php';
require_once FERGS_DIR . '/inc/customizer.php';
require_once FERGS_DIR . '/inc/woocommerce.php';
require_once FERGS_DIR . '/inc/demo-import.php';

/**
 * Theme supports, menus and image sizes.
 */
function fergs_setup() {
	load_theme_textdomain( 'fergs', FERGS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 60, 'width' => 190, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	/*
	 * Declare WooCommerce support — the standard, update-safe way for a theme to
	 * adopt WooCommerce. The theme styles WooCommerce's own templates; it does not
	 * copy or override them, so WooCommerce updates cannot break the site.
	 */
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 1000,
		'product_grid'          => array(
			'default_rows'    => 3,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 3,
			'min_columns'     => 2,
			'max_columns'     => 4,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => __( 'Primary menu', 'fergs' ),
		'footer'  => __( 'Footer menu', 'fergs' ),
	) );

	add_image_size( 'fergs-card', 720, 720, true );
	add_image_size( 'fergs-wide', 1600, 900, true );
}
add_action( 'after_setup_theme', 'fergs_setup' );

/**
 * Widget area used in the footer (optional, for extra content).
 */
function fergs_widgets_init() {
	register_sidebar( array(
		'name'          => __( 'Footer widgets', 'fergs' ),
		'id'            => 'footer-1',
		'description'   => __( 'Appears at the bottom of every page.', 'fergs' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );
}
add_action( 'widgets_init', 'fergs_widgets_init' );

/**
 * Front-end styles and scripts.
 */
function fergs_scripts() {
	wp_enqueue_style(
		'fergs-fonts',
		'https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,500;1,6..72,300&family=Inter:wght@400;500;600&family=Noto+Sans+Mono&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'fergs-style', get_stylesheet_uri(), array( 'fergs-fonts' ), FERGS_VERSION );
	wp_enqueue_style( 'fergs-theme', FERGS_URI . '/assets/css/theme.css', array( 'fergs-style' ), FERGS_VERSION );

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style( 'fergs-woocommerce', FERGS_URI . '/assets/css/woocommerce.css', array( 'fergs-theme' ), FERGS_VERSION );
	}

	wp_enqueue_script( 'fergs-theme', FERGS_URI . '/assets/js/theme.js', array(), FERGS_VERSION, true );
	wp_localize_script( 'fergs-theme', 'fergsData', array(
		'whatsapp' => fergs_whatsapp_number(),
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'fergs_scripts' );

/**
 * A gentle admin nudge if WooCommerce is missing (the theme still works without it).
 */
function fergs_wc_notice() {
	if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'install_plugins' ) ) {
		return;
	}
	$url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=woocommerce' ), 'install-plugin_woocommerce' );
	echo '<div class="notice notice-info"><p>';
	echo esc_html__( 'Ferg’s Fresh Fruit is built for WooCommerce. Install it to sell products, take Mobile Money and card payments, and run the one-click demo import.', 'fergs' );
	echo ' <a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Install WooCommerce', 'fergs' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'fergs_wc_notice' );
