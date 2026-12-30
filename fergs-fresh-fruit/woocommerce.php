<?php
/**
 * WooCommerce wrapper template.
 *
 * This is the one WooCommerce template file the theme provides. It simply calls
 * woocommerce_content(), which loads WooCommerce's own versioned templates and
 * fires the standard hooks (wrapped by inc/woocommerce.php). WooCommerce updates
 * therefore keep working — nothing from WooCommerce core is copied here.
 *
 * @package Fergs
 */

get_header();

woocommerce_content();

get_footer();
