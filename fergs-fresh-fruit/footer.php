<?php
/**
 * Site footer.
 *
 * @package Fergs
 */

?>
</main>

<footer class="site-footer">
	<div class="wrap footer-grid">
		<div class="footer-brand">
			<?php fergs_site_logo(); ?>
			<p><?php echo esc_html( fergs_option( 'footer_blurb' ) ); ?></p>
			<ul class="pay-badges" aria-label="<?php esc_attr_e( 'Payment methods', 'fergs' ); ?>">
				<li>MTN MoMo</li>
				<li>Telecel Cash</li>
				<li>AirtelTigo Money</li>
				<li>Visa</li>
				<li>Mastercard</li>
			</ul>
		</div>

		<div>
			<h3><?php esc_html_e( 'Contact', 'fergs' ); ?></h3>
			<p>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', fergs_option( 'phone' ) ) ); ?>"><?php echo esc_html( fergs_option( 'phone' ) ); ?></a><br>
				<a href="mailto:<?php echo esc_attr( fergs_option( 'email' ) ); ?>"><?php echo esc_html( fergs_option( 'email' ) ); ?></a>
			</p>
			<p><a class="btn btn-small btn-line" href="<?php echo esc_url( fergs_wa_link( __( 'Hello Ferg’s! I have a question.', 'fergs' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Chat on WhatsApp', 'fergs' ); ?></a></p>
		</div>

		<div>
			<h3><?php esc_html_e( 'Shop', 'fergs' ); ?></h3>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer',
				'container'      => false,
				'fallback_cb'    => 'fergs_footer_menu',
				'depth'          => 1,
			) );
			?>
		</div>
	</div>

	<div class="wrap copyright">
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> &middot; Ghana</p>
	</div>
</footer>

<a class="wa-float" href="<?php echo esc_url( fergs_wa_link( __( 'Hello Ferg’s! I have a question.', 'fergs' ) ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Chat with us on WhatsApp', 'fergs' ); ?>">
	<?php echo fergs_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput — static SVG. ?>
</a>

<?php wp_footer(); ?>
</body>
</html>
