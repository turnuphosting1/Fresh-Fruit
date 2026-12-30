<?php
/**
 * Fallback template (blog posts, archives).
 *
 * @package Fergs
 */

get_header();
?>
<div class="wrap page-wrap">
	<?php if ( is_home() && ! is_front_page() ) : ?>
		<header class="page-header"><h1><?php single_post_title(); ?></h1></header>
	<?php elseif ( is_archive() ) : ?>
		<header class="page-header"><h1><?php the_archive_title(); ?></h1><?php the_archive_description( '<div class="archive-description">', '</div>' ); ?></header>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'post-card' ); ?>>
					<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="mono caps"><?php echo esc_html( get_the_date() ); ?></p>
					<div class="entry-summary"><?php the_excerpt(); ?></div>
					<a class="btn btn-line" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'fergs' ); ?></a>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		the_posts_pagination( array(
			'mid_size'  => 1,
			'prev_text' => __( 'Previous', 'fergs' ),
			'next_text' => __( 'Next', 'fergs' ),
		) );
		?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found here yet.', 'fergs' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
