<?php
/**
 * 404 template.
 *
 * @package Fergs
 */

get_header();
?>
<div class="wrap page-wrap">
	<article class="page-entry error-404">
		<p class="mono caps"><?php esc_html_e( 'Error 404', 'fergs' ); ?></p>
		<h1 class="entry-title"><?php echo wp_kses_post( __( 'This page has <i>gone off-season.</i>', 'fergs' ) ); ?></h1>
		<p><?php esc_html_e( 'The link may have changed. Try the shop, or search for what you need.', 'fergs' ); ?></p>
		<p><a class="btn fill" href="<?php echo esc_url( fergs_shop_url() ); ?>"><?php esc_html_e( 'Go to the shop', 'fergs' ); ?></a></p>
		<?php get_search_form(); ?>
	</article>
</div>
<?php
get_footer();
