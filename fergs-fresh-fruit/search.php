<?php
/**
 * Search results.
 *
 * @package Fergs
 */

get_header();
?>
<div class="wrap page-wrap">
	<header class="page-header">
		<h1><?php printf( /* translators: %s: search query */ esc_html__( 'Results for “%s”', 'fergs' ), esc_html( get_search_query() ) ); ?></h1>
		<?php get_search_form(); ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'post-card' ); ?>>
					<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="entry-summary"><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing matched that search. Try the shop or ask us on WhatsApp.', 'fergs' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
