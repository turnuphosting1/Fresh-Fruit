<?php
/**
 * Single blog post.
 *
 * @package Fergs
 */

get_header();
?>
<div class="wrap page-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'page-entry' ); ?>>
			<header class="entry-header">
				<p class="mono caps"><?php echo esc_html( get_the_date() ); ?></p>
				<h1 class="entry-title"><?php the_title(); ?></h1>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="entry-thumb"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="entry-content"><?php the_content(); wp_link_pages(); ?></div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</div>
<?php
get_footer();
