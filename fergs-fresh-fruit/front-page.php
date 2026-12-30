<?php
/**
 * Front page: hero, this week's products, gallery, how it works, delivery
 * coverage, care tips, reviews, questions and a closing call to action.
 *
 * @package Fergs
 */

get_header();
$shop_url = fergs_shop_url();
?>

<section class="hero" id="top">
	<div class="hero-bg" aria-hidden="true">
		<img class="on" src="<?php echo esc_url( FERGS_URI . '/assets/images/photo1.jpg' ); ?>" alt="">
		<img src="<?php echo esc_url( FERGS_URI . '/assets/images/photo2.jpg' ); ?>" alt="">
		<img src="<?php echo esc_url( FERGS_URI . '/assets/images/photo3.jpg' ); ?>" alt="">
	</div>
	<div class="wrap hero-inner">
		<span class="mono caps"><?php echo esc_html( fergs_option( 'hero_eyebrow' ) ); ?></span>
		<h1><?php echo wp_kses_post( fergs_option( 'hero_title' ) ); ?></h1>
		<p class="lead"><?php echo esc_html( fergs_option( 'hero_lead' ) ); ?></p>
		<div class="hero-cta">
			<a class="btn fill" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop the harvest', 'fergs' ); ?></a>
			<a class="btn" href="#how"><?php esc_html_e( 'How it works', 'fergs' ); ?></a>
		</div>
		<ul class="hero-trust">
			<li><?php esc_html_e( 'Picked to order', 'fergs' ); ?></li>
			<li><?php esc_html_e( 'All 16 regions', 'fergs' ); ?></li>
			<li><?php esc_html_e( 'Cash or Mobile Money on delivery', 'fergs' ); ?></li>
		</ul>
	</div>
</section>

<section id="fruit" class="section products-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'The harvest, <i>this week</i>', 'fergs' ) ); ?></h2>
		<span class="mono caps"><?php esc_html_e( 'Prices per fruit · Updated weekly', 'fergs' ); ?></span>

		<?php
		$products = fergs_home_products( 6 );
		if ( $products ) {
			fergs_render_products( $products, 3 );
		} else {
			echo '<p class="empty-shop">';
			if ( class_exists( 'WooCommerce' ) && current_user_can( 'edit_products' ) ) {
				printf(
					/* translators: 1: new product link, 2: demo import link */
					wp_kses_post( __( 'No products yet. <a href="%1$s">Add your first product</a> or run the <a href="%2$s">one-click demo import</a>.', 'fergs' ) ),
					esc_url( admin_url( 'post-new.php?post_type=product' ) ),
					esc_url( admin_url( 'themes.php?page=fergs-demo' ) )
				);
			} else {
				esc_html_e( 'New fruit is on its way. Check back soon.', 'fergs' );
			}
			echo '</p>';
		}
		if ( $products ) {
			echo '<p class="section-link"><a class="btn btn-line" href="' . esc_url( $shop_url ) . '">' . esc_html__( 'See the whole shop', 'fergs' ) . ' &rarr;</a></p>';
		}
		?>
	</div>
</section>

<section id="gallery" class="section gallery-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'From <i>the farm</i>', 'fergs' ) ); ?></h2>
		<span class="mono caps"><?php esc_html_e( 'Tap a photo to look closer', 'fergs' ); ?></span>
		<div class="gallery-grid">
			<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
				<a class="shot" href="<?php echo esc_url( FERGS_URI . '/assets/images/photo' . $i . '.jpg' ); ?>">
					<img src="<?php echo esc_url( FERGS_URI . '/assets/images/photo' . $i . '.jpg' ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %d: photo number */ __( 'Photo from the farm, %d', 'fergs' ), $i ) ); ?>" loading="lazy">
				</a>
			<?php endfor; ?>
		</div>
	</div>
</section>

<section id="how" class="section how-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'From the tree to <i>your table</i>', 'fergs' ) ); ?></h2>
		<div class="grid cols-4">
			<div><span class="mono o">01</span><h3><?php esc_html_e( 'Pick what you want', 'fergs' ); ?></h3><p><?php esc_html_e( 'Choose coconuts, mangoes and oranges by the piece or the kilo, or a bottle from the blender. Mixed boxes are welcome.', 'fergs' ); ?></p></div>
			<div><span class="mono o">02</span><h3><?php esc_html_e( 'Check out in a minute', 'fergs' ); ?></h3><p><?php esc_html_e( 'Add your details and pay with Mobile Money (MTN MoMo, Telecel Cash, AirtelTigo Money) or a card.', 'fergs' ); ?></p></div>
			<div><span class="mono o">03</span><h3><?php esc_html_e( 'We pick and pack', 'fergs' ); ?></h3><p><?php esc_html_e( 'Your fruit is cut and packed the same morning it comes to you. Orders close Thursday evening for the weekend.', 'fergs' ); ?></p></div>
			<div><span class="mono o">04</span><h3><?php esc_html_e( 'Follow it to your door', 'fergs' ); ?></h3><p><?php esc_html_e( 'Track every order from your account. Around Accra we deliver at the weekend; the other regions travel by courier.', 'fergs' ); ?></p></div>
		</div>
	</div>
</section>

<section id="delivery" class="section delivery-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'We come to <i>all 16 regions.</i>', 'fergs' ) ); ?></h2>
		<span class="mono caps"><?php esc_html_e( 'Coverage · Door delivery around Accra · Courier to the rest of Ghana', 'fergs' ); ?></span>
		<p><?php esc_html_e( 'Around Accra we bring your box to your door ourselves on Saturday or Sunday. Everywhere else in Ghana your fruit travels by courier — we confirm the courier fee and the delivery day with you on WhatsApp before anything is picked.', 'fergs' ); ?></p>
		<ul class="regions">
			<?php
			$regions = array(
				'Greater Accra' => __( 'Accra &amp; nearby towns · Door delivery, Sat or Sun', 'fergs' ),
				'Ahafo', 'Ashanti', 'Bono', 'Bono East', 'Central', 'Eastern', 'North East', 'Northern',
				'Oti', 'Savannah', 'Upper East', 'Upper West', 'Volta', 'Western', 'Western North',
			);
			$courier = __( 'Courier · fee &amp; day confirmed on WhatsApp', 'fergs' );
			foreach ( $regions as $name => $note ) :
				if ( is_int( $name ) ) {
					$name = $note;
					$note = $courier;
					$door = false;
				} else {
					$door = true;
				}
				?>
				<li<?php echo $door ? ' class="door"' : ''; ?>><b><?php echo esc_html( $name ); ?></b><span class="mono"><?php echo wp_kses_post( $note ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<p class="mono caps"><?php esc_html_e( 'Choose your region at checkout and we confirm the rest on WhatsApp.', 'fergs' ); ?></p>
	</div>
</section>

<section id="keep" class="section keep-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'Keeping it <i>fresh</i>', 'fergs' ) ); ?></h2>
		<span class="mono caps"><?php esc_html_e( 'Care tips · After delivery', 'fergs' ); ?></span>
		<div class="grid cols-4">
			<article class="tip"><h3><?php esc_html_e( 'Coconut', 'fergs' ); ?></h3><p class="tag"><?php esc_html_e( 'Drink it the day it arrives', 'fergs' ); ?></p><p><?php esc_html_e( 'Green coconut is sweetest fresh. If it has to wait, keep it cold and drink it within a day or two. Once it is open, cover the water and finish it the same day.', 'fergs' ); ?></p></article>
			<article class="tip"><h3><?php esc_html_e( 'Mango', 'fergs' ); ?></h3><p class="tag"><?php esc_html_e( 'Counter first, then the fridge', 'fergs' ); ?></p><p><?php esc_html_e( 'Leave a firm mango at room temperature until the skin gives slightly under your thumb, then move it to the fridge to hold it there. Cut flesh keeps a couple of days, covered, in the fridge.', 'fergs' ); ?></p></article>
			<article class="tip"><h3><?php esc_html_e( 'Orange', 'fergs' ); ?></h3><p class="tag"><?php esc_html_e( 'Cool, loose and airy', 'fergs' ); ?></p><p><?php esc_html_e( 'Oranges keep a week or more in the crisper drawer. Keep them loose or in an open bag — a sealed bag traps moisture and brings mould on faster.', 'fergs' ); ?></p></article>
			<article class="tip"><h3><?php esc_html_e( 'Juice &amp; smoothie', 'fergs' ); ?></h3><p class="tag"><?php esc_html_e( 'No preservatives — keep them cold', 'fergs' ); ?></p><p><?php esc_html_e( 'The juice and smoothie are blended the morning they are delivered, with nothing added to keep them on a shelf. Keep them cold and drink them the same day or the next.', 'fergs' ); ?></p></article>
		</div>
	</div>
</section>

<section id="reviews" class="section reviews-section">
	<div class="wrap">
		<h2><?php echo wp_kses_post( __( 'What customers <i>say</i>', 'fergs' ) ); ?></h2>
		<span class="mono caps"><?php esc_html_e( 'Real orders, real fruit', 'fergs' ); ?></span>
		<div class="grid cols-3">
			<?php
			$reviews = get_comments( array(
				'status'    => 'approve',
				'number'    => 3,
				'post_type' => 'product',
				'type'      => 'review',
			) );
			if ( $reviews ) :
				foreach ( $reviews as $review ) :
					$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
					?>
					<article class="rev">
						<p class="stars" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5', 'fergs' ), $rating ? $rating : 5 ) ); ?>"><?php echo esc_html( str_repeat( '★', $rating ? $rating : 5 ) ); ?></p>
						<p>“<?php echo esc_html( wp_strip_all_tags( $review->comment_content ) ); ?>”</p>
						<p class="mono caps"><?php echo esc_html( $review->comment_author ); ?></p>
					</article>
				<?php
				endforeach;
			else :
				$samples = array(
					array( 'Ama · East Legon', __( 'The mangoes actually taste like mangoes. Sweet all the way through, no strings. My kids finished them before I could photograph the box.', 'fergs' ) ),
					array( 'Kwame · Spintex', __( 'Ordered the drinks box for Sunday. The smoothie was thick and cold, like it says. Delivery came in the morning exactly when they said.', 'fergs' ) ),
					array( 'Efua · Dansoman', __( 'One coconut was cracked in the bag. I sent one WhatsApp message and a replacement came the same day. That is service.', 'fergs' ) ),
				);
				foreach ( $samples as $sample ) :
					?>
					<article class="rev">
						<p class="stars" aria-label="<?php esc_attr_e( '5 out of 5', 'fergs' ); ?>">★★★★★</p>
						<p>“<?php echo esc_html( $sample[1] ); ?>”</p>
						<p class="mono caps"><?php echo esc_html( $sample[0] ); ?></p>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
</section>

<section id="faq" class="section faq-section">
	<div class="wrap">
		<h2><?php esc_html_e( 'Questions', 'fergs' ); ?></h2>
		<details class="line"><summary><?php esc_html_e( 'When do I need to order?', 'fergs' ); ?></summary><p><?php esc_html_e( 'By Thursday evening for weekend delivery.', 'fergs' ); ?></p></details>
		<details class="line"><summary><?php esc_html_e( 'Where do you deliver?', 'fergs' ); ?></summary><p><?php esc_html_e( 'Every region in Ghana. In Accra and nearby towns we deliver to your door on Saturday or Sunday; for the other regions your order travels by courier and we confirm the fee and the delivery day with you on WhatsApp.', 'fergs' ); ?></p></details>
		<details class="line"><summary><?php esc_html_e( 'How do I pay?', 'fergs' ); ?></summary><p><?php esc_html_e( 'Mobile Money (MTN MoMo, Telecel Cash, AirtelTigo Money) or a debit/credit card through Stripe. Both are offered at checkout.', 'fergs' ); ?></p></details>
		<details class="line"><summary><?php esc_html_e( 'How is the delivery fee set?', 'fergs' ); ?></summary><p><?php esc_html_e( 'We confirm the fee with you on WhatsApp when we confirm your order, before anything is picked. Around Accra it is our own door delivery; in the other regions it is the courier’s fee for your area.', 'fergs' ); ?></p></details>
		<details class="line"><summary><?php esc_html_e( 'How do I know when my order is coming?', 'fergs' ); ?></summary><p><?php esc_html_e( 'Every order appears in “My account”, and we confirm the delivery day with you on WhatsApp.', 'fergs' ); ?></p></details>
		<details class="line"><summary><?php esc_html_e( 'What if something is bruised or under-ripe?', 'fergs' ); ?></summary><p><?php esc_html_e( 'Tell us and we replace it.', 'fergs' ); ?></p></details>
	</div>
</section>

<section class="section cta-section">
	<div class="wrap cta-inner">
		<div>
			<span class="mono caps"><?php esc_html_e( 'Ready when you are', 'fergs' ); ?></span>
			<h2><?php echo wp_kses_post( __( 'Fill your box <i>for this week.</i>', 'fergs' ) ); ?></h2>
		</div>
		<div class="cta-actions">
			<a class="btn fill" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop the harvest', 'fergs' ); ?></a>
			<a class="btn btn-line" href="<?php echo esc_url( fergs_wa_link( __( 'Hello Ferg’s! I would like to order some fruit this week.', 'fergs' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Order on WhatsApp', 'fergs' ); ?></a>
		</div>
	</div>
</section>

<?php
get_footer();
