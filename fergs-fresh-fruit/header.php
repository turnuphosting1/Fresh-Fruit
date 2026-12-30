<?php
/**
 * Site header and the opening <main> element.
 *
 * @package Fergs
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'fergs' ); ?></a>

<div class="announce"><div class="wrap"><span><?php echo esc_html( fergs_option( 'announcement' ) ); ?></span></div></div>

<header class="site-header">
	<div class="wrap header-inner">
		<?php fergs_site_logo(); ?>

		<nav class="main-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Primary', 'fergs' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'fallback_cb'    => 'fergs_fallback_menu',
				'depth'          => 2,
			) );
			?>
		</nav>

		<div class="header-actions">
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<a class="cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
					<?php echo fergs_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput — static SVG. ?>
					<?php fergs_cart_count(); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'fergs' ); ?></span>
				</a>
			<?php endif; ?>
			<a class="btn btn-small header-shop" href="<?php echo esc_url( fergs_shop_url() ); ?>"><?php esc_html_e( 'Shop', 'fergs' ); ?></a>
			<button class="menu-toggle" type="button" aria-controls="site-nav" aria-expanded="false">
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'fergs' ); ?></span>
				<?php echo fergs_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput — static SVG. ?>
			</button>
		</div>
	</div>
</header>

<main id="primary" class="site-main">
