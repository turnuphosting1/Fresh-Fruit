<?php
/**
 * One-click demo importer (Appearance → Ferg's Demo Import).
 *
 * Creates the shop's products, categories, photos, pages, menus, store settings,
 * shipping zone, reviews and two sample orders — everything the demo shows.
 * Safe to run twice: products are matched by SKU and pages/settings are reused.
 *
 * @package Fergs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page.
 */
function fergs_demo_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$imported = get_option( 'fergs_demo_imported' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Ferg’s Demo Import', 'fergs' ); ?></h1>
		<p style="max-width:70ch"><?php esc_html_e( 'One click sets up the shop the way the demo looks: five products with photos and categories, the Home / Shop / Delivery / Questions / About pages, menus, Ghana store settings (GHS), a Ghana shipping zone, three product reviews and two sample orders.', 'fergs' ); ?></p>
		<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce first, then come back here.', 'fergs' ); ?></p></div>
		<?php else : ?>
			<div class="card" style="max-width:640px;padding:20px 24px">
				<h2 style="margin-top:0"><?php esc_html_e( 'Import the demo', 'fergs' ); ?></h2>
				<p><?php esc_html_e( 'Existing products with the same SKU, and existing pages, are kept — nothing is deleted.', 'fergs' ); ?></p>
				<p><button type="button" class="button button-primary button-hero" id="fergs-demo-run"><?php esc_html_e( 'Import demo content', 'fergs' ); ?></button></p>
				<div id="fergs-demo-result" class="fergs-demo-out" aria-live="polite"><?php
				if ( $imported ) {
					echo esc_html( sprintf( /* translators: %s: date and time */ __( 'Last imported: %s', 'fergs' ), wp_date( 'j M Y, H:i', (int) $imported ) ) );
				}
				?></div>
			</div>
			<p style="margin-top:18px"><?php
			printf(
				/* translators: %s: customizer link */
				esc_html__( 'Phone, WhatsApp, email, announcement bar and hero copy can be edited in the %s.', 'fergs' ),
				'<a href="' . esc_url( admin_url( 'customize.php' ) ) . '">' . esc_html__( 'Customizer', 'fergs' ) . '</a>'
			);
			?></p>
		<?php endif; ?>
	</div>
	<style>
		.fergs-demo-out{margin-top:14px;font-size:14px;line-height:1.6}
		.fergs-demo-out.ok{color:#1e7a34}
		.fergs-demo-out.bad{color:#b32d2e}
		.fergs-demo-out .button{margin-top:10px}
	</style>
	<?php
}

/**
 * Register the admin page + its script.
 */
function fergs_demo_admin() {
	add_theme_page( __( 'Ferg’s Demo Import', 'fergs' ), __( 'Ferg’s Demo Import', 'fergs' ), 'edit_theme_options', 'fergs-demo', 'fergs_demo_page' );
}
add_action( 'admin_menu', 'fergs_demo_admin' );

/**
 * Load the import button script on the theme's importer screen only.
 *
 * @param string $hook Current admin page.
 */
function fergs_demo_assets( $hook ) {
	if ( 'appearance_page_fergs-demo' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'fergs-importer', FERGS_URI . '/assets/js/importer.js', array(), FERGS_VERSION, true );
	wp_localize_script( 'fergs-importer', 'fergsDemo', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'fergs_demo' ),
	) );
}
add_action( 'admin_enqueue_scripts', 'fergs_demo_assets' );

/**
 * AJAX entry point for the import button.
 */
function fergs_demo_ajax() {
	check_ajax_referer( 'fergs_demo', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to import the demo.', 'fergs' ) ), 403 );
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error( array( 'message' => __( 'WooCommerce is not active yet. Install and activate it first.', 'fergs' ) ) );
	}
	$result = fergs_demo_import();
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}
	$result['home'] = home_url( '/' );
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_fergs_demo_import', 'fergs_demo_ajax' );

/**
 * The five demo products.
 *
 * @return array
 */
function fergs_demo_products() {
	return array(
		array(
			'sku'   => 'FERGS-COCONUT', 'slug' => 'coconut', 'name' => 'Coconut', 'price' => '12', 'cat' => 'fruit', 'image' => 'photo1.jpg', 'featured' => true,
			'tag'   => 'Sweet water, soft jelly flesh',
			'short' => 'Cut green the morning it leaves the farm, so the water is still sweet and cool. GH₵ 12 each.',
			'benefit' => 'Coconut water provides fluid and naturally contains electrolytes such as potassium.',
			'long'  => 'Cut green the morning it leaves the farm, so the water is still sweet and cool. Drink it straight, or scoop the soft flesh out with a spoon. Clean, faintly floral water · Soft young flesh.',
		),
		array(
			'sku'   => 'FERGS-MANGO', 'slug' => 'mango', 'name' => 'Mango', 'price' => '15', 'cat' => 'fruit', 'image' => 'photo2.jpg', 'featured' => true,
			'tag'   => 'Dense, golden, properly ripe',
			'short' => 'Picked at the point where the skin gives slightly under your thumb. GH₵ 15 per kg.',
			'benefit' => 'Mango naturally contains vitamins A and C and dietary fiber.',
			'long'  => 'Picked at the point where the skin gives slightly under your thumb. Fibre-light flesh, so it slices clean for the table instead of turning to strings. Honeyed, low-fibre, faintly resinous.',
		),
		array(
			'sku'   => 'FERGS-ORANGE', 'slug' => 'orange', 'name' => 'Orange', 'price' => '10', 'cat' => 'fruit', 'image' => 'photo3.jpg', 'featured' => true,
			'tag'   => 'Thin skin, heavy with juice',
			'short' => 'Heavy for their size, which is how you know they are full. GH₵ 10 per kg.',
			'benefit' => 'Oranges naturally contain vitamin C and dietary fiber.',
			'long'  => 'Heavy for their size, which is how you know they are full. Peel them for the table or press a glass in the morning — one fruit gives most of a cup. Bright, sharp-sweet, very juicy.',
		),
		array(
			'sku'   => 'FERGS-SUNRISE', 'slug' => 'sunrise-juice', 'name' => 'Sunrise Juice', 'price' => '20', 'cat' => 'blender', 'image' => 'photo4.jpg', 'featured' => false,
			'tag'   => 'Mango and orange, blended together',
			'short' => 'Ripe mango and sweet orange blended the morning it is delivered. 500ml bottle, GH₵ 20.',
			'benefit' => 'Mango and orange naturally contain vitamin C; straining leaves less fiber than whole fruit.',
			'long'  => 'Ripe mango and sweet orange blended the morning it is delivered. Nothing from concentrate, no sugar, no water — just the fruit, strained once so it drinks smooth. Bright, pulpy, naturally sweet · 500ml bottle.',
		),
		array(
			'sku'   => 'FERGS-SMOOTHIE', 'slug' => 'coconut-mango-smoothie', 'name' => 'Coconut Mango Smoothie', 'price' => '25', 'cat' => 'blender', 'image' => 'photo5.jpg', 'featured' => false,
			'tag'   => 'Coconut flesh and ripe mango, thick and cold',
			'short' => 'Soft coconut flesh scraped by hand and blended with ripe mango until it pours thick. 500ml bottle, GH₵ 25.',
			'benefit' => 'Whole mango and coconut flesh contribute dietary fiber; mango also contains vitamins A and C.',
			'long'  => 'Soft coconut flesh scraped by hand and blended with ripe mango until it pours thick. Filling enough for breakfast, and it keeps its texture for a day. Creamy, honeyed, faintly coconut · 500ml bottle.',
		),
	);
}

/**
 * Copy a bundled photo into the media library (reused on repeat imports).
 *
 * @param string $filename File in assets/images.
 * @param string $title    Attachment title.
 * @return int Attachment ID (0 on failure).
 */
function fergs_demo_image( $filename, $title ) {
	$saved = get_option( 'fergs_demo_media', array() );
	if ( is_array( $saved ) && ! empty( $saved[ $filename ] ) && get_post( (int) $saved[ $filename ] ) ) {
		return (int) $saved[ $filename ];
	}
	$source = FERGS_DIR . '/assets/images/' . $filename;
	if ( ! file_exists( $source ) ) {
		return 0;
	}
	$upload = wp_upload_bits( $filename, null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents — local theme file.
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$type = wp_check_filetype( $upload['file'] );
	$id   = wp_insert_attachment( array(
		'post_mime_type' => $type['type'],
		'post_title'     => $title,
		'post_content'   => '',
		'post_status'    => 'inherit',
	), $upload['file'] );
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );

	$saved            = is_array( $saved ) ? $saved : array();
	$saved[ $filename ] = $id;
	update_option( 'fergs_demo_media', $saved );
	return (int) $id;
}

/**
 * Demo pages (slug => title + content).
 *
 * @return array
 */
function fergs_demo_pages() {
	$regions = array( 'Greater Accra', 'Ahafo', 'Ashanti', 'Bono', 'Bono East', 'Central', 'Eastern', 'North East', 'Northern', 'Oti', 'Savannah', 'Upper East', 'Upper West', 'Volta', 'Western', 'Western North' );
	$rows    = '';
	foreach ( $regions as $r ) {
		$rows .= '<tr><td>' . esc_html( $r ) . '</td><td>' . ( 'Greater Accra' === $r ? esc_html__( 'Door delivery in Accra and nearby towns, Saturday or Sunday', 'fergs' ) : esc_html__( 'Courier — fee and day confirmed on WhatsApp', 'fergs' ) ) . '</td></tr>';
	}

	return array(
		'delivery' => array(
			'title'   => __( 'Delivery & Coverage', 'fergs' ),
			'content' => '<p>' . esc_html__( 'We deliver to all 16 regions of Ghana. Around Accra we bring your box to your door ourselves on Saturday or Sunday; everywhere else your fruit travels by courier, and we confirm the courier fee and the delivery day with you on WhatsApp before anything is picked.', 'fergs' ) . '</p>'
				. '<h2>' . esc_html__( 'The 16 regions', 'fergs' ) . '</h2>'
				. '<table><thead><tr><th>' . esc_html__( 'Region', 'fergs' ) . '</th><th>' . esc_html__( 'How it arrives', 'fergs' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>'
				. '<h2>' . esc_html__( 'Ordering and cut-off', 'fergs' ) . '</h2>'
				. '<p>' . esc_html__( 'Orders close Thursday evening for weekend delivery. Pay with Mobile Money (MTN MoMo, Telecel Cash, AirtelTigo Money) or a debit/credit card at checkout.', 'fergs' ) . '</p>',
		),
		'about'    => array(
			'title'   => __( 'About', 'fergs' ),
			'content' => '<p>' . esc_html__( 'Ferg’s started with a simple frustration: the fruit in the market was either picked too early or sitting too long. So we grow our own and sell only what is ready that week.', 'fergs' ) . '</p>'
				. '<p>' . esc_html__( 'We are new at this and we say so. There is no warehouse behind the website — just a few trees, careful picking, and a short list of customers we deliver to ourselves.', 'fergs' ) . '</p>'
				. '<p>' . esc_html__( 'If something arrives bruised or under-ripe, tell us and we replace it. That is the whole promise.', 'fergs' ) . '</p>'
				. '<h2>' . esc_html__( 'Where we grow', 'fergs' ) . '</h2><p>' . esc_html__( 'Greater Accra, Ghana.', 'fergs' ) . '</p>',
		),
		'questions' => array(
			'title'   => __( 'Questions', 'fergs' ),
			'content' => '<details class="line"><summary>' . esc_html__( 'When do I need to order?', 'fergs' ) . '</summary><p>' . esc_html__( 'By Thursday evening for weekend delivery.', 'fergs' ) . '</p></details>'
				. '<details class="line"><summary>' . esc_html__( 'Where do you deliver?', 'fergs' ) . '</summary><p>' . esc_html__( 'Every region in Ghana — door delivery in Accra and nearby towns, courier to the other regions with the fee and day confirmed on WhatsApp.', 'fergs' ) . '</p></details>'
				. '<details class="line"><summary>' . esc_html__( 'How do I pay?', 'fergs' ) . '</summary><p>' . esc_html__( 'Mobile Money (MTN MoMo, Telecel Cash, AirtelTigo Money) or a debit/credit card through Stripe at checkout.', 'fergs' ) . '</p></details>'
				. '<details class="line"><summary>' . esc_html__( 'How is the delivery fee set?', 'fergs' ) . '</summary><p>' . esc_html__( 'We confirm the fee with you on WhatsApp when we confirm your order, before anything is picked.', 'fergs' ) . '</p></details>'
				. '<details class="line"><summary>' . esc_html__( 'What if something is bruised or under-ripe?', 'fergs' ) . '</summary><p>' . esc_html__( 'Tell us and we replace it.', 'fergs' ) . '</p></details>',
		),
		'contact'  => array(
			'title'   => __( 'Contact', 'fergs' ),
			'content' => '<p>' . esc_html__( 'WhatsApp is the fastest way to reach us — tap the green button in the corner, or message the number below.', 'fergs' ) . '</p>'
				. '<p>' . esc_html__( 'Phone / WhatsApp: +233 54 428 0950', 'fergs' ) . '<br>' . esc_html__( 'Email: hello@fergsfreshfruit.com', 'fergs' ) . '</p>',
		),
	);
}

/**
 * Import everything. Returns a summary array, or WP_Error.
 *
 * @return array|WP_Error
 */
function fergs_demo_import() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return new WP_Error( 'fergs_no_wc', __( 'WooCommerce is not active.', 'fergs' ) );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	// Keep the inbox quiet while the demo data is created.
	add_filter( 'pre_wp_mail', '__return_true' );

	$out = array( 'products' => 0, 'pages' => 0, 'reviews' => 0, 'orders' => 0 );

	/* ---------- 1. Store settings ---------- */
	update_option( 'blogname', "Ferg's Fresh Fruit" );
	update_option( 'blogdescription', 'Coconut, mango, orange & blended drinks — delivered across Ghana' );
	$options = array(
		'woocommerce_currency'                    => 'GHS',
		'woocommerce_default_country'             => 'GH',
		'woocommerce_currency_pos'                => 'left',
		'woocommerce_price_thousand_sep'          => ',',
		'woocommerce_price_decimal_sep'           => '.',
		'woocommerce_price_num_decimals'          => 2,
		'woocommerce_weight_unit'                 => 'kg',
		'woocommerce_calc_taxes'                  => 'no',
		'woocommerce_enable_guest_checkout'       => 'yes',
		'woocommerce_enable_checkout_login_reminder' => 'yes',
		'woocommerce_allowed_countries'           => 'specific',
		'woocommerce_specific_allowed_countries'  => array( 'GH' ),
		'woocommerce_ship_to_countries'           => '',
		'woocommerce_enable_reviews'              => 'yes',
		'woocommerce_enable_review_rating'        => 'yes',
		'woocommerce_review_rating_required'      => 'no',
		'woocommerce_enable_ajax_add_to_cart'     => 'yes',
		'woocommerce_cart_redirect_after_add'     => 'no',
		'woocommerce_coming_soon'                 => 'no',
		'woocommerce_store_coming_soon'           => 'no',
	);
	foreach ( $options as $name => $value ) {
		update_option( $name, $value );
	}
	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules();
	}

	/* ---------- 2. Product categories ---------- */
	$cat_ids = array();
	$cats    = array(
		'fruit'   => array( __( 'Fruit', 'fergs' ), __( 'Coconut, mango and orange — picked to order.', 'fergs' ) ),
		'blender' => array( __( 'From the blender', 'fergs' ), __( 'Juices and smoothies blended the same morning.', 'fergs' ) ),
	);
	foreach ( $cats as $slug => $cat ) {
		$term = term_exists( $slug, 'product_cat' );
		if ( ! $term ) {
			$term = wp_insert_term( $cat[0], 'product_cat', array( 'slug' => $slug, 'description' => $cat[1] ) );
		}
		if ( is_wp_error( $term ) ) {
			return $term;
		}
		$cat_ids[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}

	/* ---------- 3. Products ---------- */
	$map = array();
	$legacy_benefits = array(
		'FERGS-COCONUT' => 'Coconut water naturally contains potassium and other electrolytes.',
		'FERGS-MANGO' => 'Mango naturally provides vitamin C and dietary fiber.',
		'FERGS-ORANGE' => 'Oranges naturally provide vitamin C and dietary fiber.',
		'FERGS-SUNRISE' => 'Made with mango and orange, which naturally contain vitamin C.',
		'FERGS-SMOOTHIE' => 'Whole mango and coconut flesh provide naturally occurring dietary fiber.',
	);
	foreach ( fergs_demo_products() as $def ) {
		$existing = wc_get_product_id_by_sku( $def['sku'] );
		if ( $existing ) {
			$map[ $def['sku'] ] = (int) $existing;
			update_post_meta( (int) $existing, '_fergs_health_benefit', $def['benefit'] );
			$existing_product = wc_get_product( (int) $existing );
			if ( $existing_product instanceof WC_Product ) {
				$changed = false;
				$short   = $existing_product->get_short_description();
				$legacy_benefit = isset( $legacy_benefits[ $def['sku'] ] ) ? $legacy_benefits[ $def['sku'] ] : '';
				if ( false === strpos( $short, $def['benefit'] ) ) {
					if ( $legacy_benefit && false !== strpos( $short, $legacy_benefit ) ) {
						$short   = str_replace( $legacy_benefit, $def['benefit'], $short );
						$changed = true;
					}
					if ( ! $changed && trim( $short ) === trim( $def['short'] ) ) {
						$short   = trim( $short . ' ' . $def['benefit'] );
						$changed = true;
					}
					if ( $changed ) {
						$existing_product->set_short_description( $short );
					}
				}
				$long = $existing_product->get_description();
				if ( false === strpos( $long, $def['benefit'] ) ) {
					if ( $legacy_benefit && false !== strpos( $long, $legacy_benefit ) ) {
						$long    = str_replace( $legacy_benefit, $def['benefit'], $long );
						$changed = true;
					} elseif ( trim( $long ) === trim( $def['long'] ) ) {
						$long    = trim( $long . ' ' . $def['benefit'] );
						$changed = true;
					}
					if ( $changed ) {
						$existing_product->set_description( $long );
					}
				}
				if ( $changed ) {
					$existing_product->save();
				}
			}
			continue;
		}
		$product = new WC_Product_Simple();
		$product->set_name( $def['name'] );
		$product->set_slug( $def['slug'] );
		$product->set_sku( $def['sku'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_regular_price( $def['price'] );
		$product->set_price( $def['price'] );
		$product->set_short_description( $def['short'] . ' ' . $def['benefit'] );
		$product->set_description( $def['long'] . ' ' . $def['benefit'] );
		$product->set_category_ids( array( $cat_ids[ $def['cat'] ] ) );
		$product->set_featured( ! empty( $def['featured'] ) );
		$product->set_reviews_allowed( true );
		$product->set_menu_order( isset( $map[ $def['sku'] ] ) ? 0 : count( $map ) );
		$image_id = fergs_demo_image( $def['image'], $def['name'] );
		if ( $image_id ) {
			$product->set_image_id( $image_id );
		}
		$id = $product->save();
		if ( ! $id ) {
			return new WP_Error( 'fergs_product', sprintf( /* translators: %s: product name */ __( 'Could not create %s.', 'fergs' ), $def['name'] ) );
		}
		$map[ $def['sku'] ] = (int) $id;
		update_post_meta( $id, '_fergs_health_benefit', $def['benefit'] );
		$out['products']++;
	}

	/* ---------- 4. Pages ---------- */
	$page_ids = array();
	foreach ( fergs_demo_pages() as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			$page_ids[ $slug ] = (int) $existing->ID;
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $page['title'],
			'post_content' => $page['content'],
		) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$page_ids[ $slug ] = (int) $id;
		$out['pages']++;
	}

	// Static front page.
	$home = get_page_by_path( 'home', OBJECT, 'page' );
	if ( ! $home ) {
		$home_id = wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_name'   => 'home',
			'post_title'  => __( 'Home', 'fergs' ),
		) );
		$out['pages']++;
	} else {
		$home_id = $home->ID;
	}
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', (int) $home_id );

	// WooCommerce pages: reuse what WooCommerce made, and use the classic shortcodes the theme styles.
	$wc_pages = array(
		'shop'      => array( __( 'Shop', 'fergs' ), '' ),
		'cart'      => array( __( 'Cart', 'fergs' ), '[woocommerce_cart]' ),
		'checkout'  => array( __( 'Checkout', 'fergs' ), '[woocommerce_checkout]' ),
		'myaccount' => array( __( 'My account', 'fergs' ), '[woocommerce_my_account]' ),
	);
	foreach ( $wc_pages as $key => $def ) {
		$option = 'woocommerce_' . $key . '_page_id';
		$pid    = (int) get_option( $option );
		if ( ! $pid || ! get_post( $pid ) ) {
			$pid = wp_insert_post( array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => 'myaccount' === $key ? 'my-account' : $key,
				'post_title'  => $def[0],
				'post_content' => $def[1],
			) );
			update_option( $option, (int) $pid );
			$out['pages']++;
		} elseif ( $key && '' !== $def[1] ) {
			$current = get_post_field( 'post_content', $pid );
			if ( false === strpos( $current, '[' . 'woocommerce_' . ( 'myaccount' === $key ? 'my_account' : $key ) ) ) {
				wp_update_post( array( 'ID' => $pid, 'post_content' => $def[1] ) );
			}
		}
		$page_ids[ $key ] = (int) $pid;
	}

	/* ---------- 5. Menus ---------- */
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$locations = is_array( $locations ) ? $locations : array();

	$primary = wp_get_nav_menu_object( 'Primary' );
	$primary_id = $primary ? (int) $primary->term_id : (int) wp_create_nav_menu( 'Primary' );
	if ( $primary_id && ! wp_get_nav_menu_items( $primary_id ) ) {
		wp_update_nav_menu_item( $primary_id, 0, array( 'menu-item-title' => __( 'Home', 'fergs' ), 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
		$primary_items = array(
			'shop'      => __( 'Shop', 'fergs' ),
			'delivery'  => __( 'Delivery & Coverage', 'fergs' ),
			'questions' => __( 'Questions', 'fergs' ),
			'about'     => __( 'About', 'fergs' ),
			'contact'   => __( 'Contact', 'fergs' ),
		);
		foreach ( $primary_items as $slug => $title ) {
			if ( empty( $page_ids[ $slug ] ) ) {
				continue;
			}
			wp_update_nav_menu_item( $primary_id, 0, array(
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_ids[ $slug ],
				'menu-item-type'      => 'post_type',
				'menu-item-title'     => $title,
				'menu-item-status'    => 'publish',
			) );
		}
	}
	$locations['primary'] = $primary_id;

	$footer = wp_get_nav_menu_object( 'Footer' );
	$footer_id = $footer ? (int) $footer->term_id : (int) wp_create_nav_menu( 'Footer' );
	if ( $footer_id && ! wp_get_nav_menu_items( $footer_id ) ) {
		foreach ( array( 'shop' => __( 'Shop', 'fergs' ), 'cart' => __( 'Cart', 'fergs' ), 'checkout' => __( 'Checkout', 'fergs' ), 'myaccount' => __( 'My account', 'fergs' ) ) as $slug => $title ) {
			if ( empty( $page_ids[ $slug ] ) ) {
				continue;
			}
			wp_update_nav_menu_item( $footer_id, 0, array(
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_ids[ $slug ],
				'menu-item-type'      => 'post_type',
				'menu-item-title'     => $title,
				'menu-item-status'    => 'publish',
			) );
		}
	}
	$locations['footer'] = $footer_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	/* ---------- 6. Shipping zone (Ghana) ---------- */
	if ( class_exists( 'WC_Shipping_Zone' ) ) {
		$exists = false;
		foreach ( WC_Shipping_Zones::get_zones() as $zone_data ) {
			if ( 'Ghana' === $zone_data['zone_name'] ) {
				$exists = true;
				break;
			}
		}
		if ( ! $exists ) {
			$zone = new WC_Shipping_Zone();
			$zone->set_zone_name( 'Ghana' );
			$zone->set_zone_order( 0 );
			$zone->add_location( 'GH', 'country' );
			$zone->save();
			$flat = $zone->add_shipping_method( 'flat_rate' );
			if ( $flat ) {
				update_option( 'woocommerce_flat_rate_' . $flat . '_settings', array(
					'title'      => __( 'Delivery (confirmed on WhatsApp)', 'fergs' ),
					'tax_status' => 'none',
					'cost'       => '0',
				) );
			}
			$zone->add_shipping_method( 'local_pickup' );
		}
	}

	/* ---------- 7. Reviews ---------- */
	$reviews = array(
		array( 'sku' => 'FERGS-MANGO', 'author' => 'Ama', 'email' => 'ama@example.com', 'rating' => 5, 'text' => 'The mangoes actually taste like mangoes. Sweet all the way through, no strings. My kids finished them before I could photograph the box.' ),
		array( 'sku' => 'FERGS-SMOOTHIE', 'author' => 'Kwame', 'email' => 'kwame@example.com', 'rating' => 5, 'text' => 'Ordered the drinks box for Sunday. The smoothie was thick and cold, like it says. Delivery came in the morning exactly when they said.' ),
		array( 'sku' => 'FERGS-COCONUT', 'author' => 'Efua', 'email' => 'efua@example.com', 'rating' => 5, 'text' => 'One coconut was cracked in the bag. I sent one WhatsApp message and a replacement came the same day. That is service.' ),
	);
	foreach ( $reviews as $review ) {
		if ( empty( $map[ $review['sku'] ] ) ) {
			continue;
		}
		$pid = $map[ $review['sku'] ];
		$dup = get_comments( array( 'post_id' => $pid, 'author_email' => $review['email'], 'type' => 'review', 'count' => true ) );
		if ( $dup ) {
			continue;
		}
		$cid = wp_insert_comment( array(
			'comment_post_ID'      => $pid,
			'comment_author'       => $review['author'],
			'comment_author_email' => $review['email'],
			'comment_content'      => $review['text'],
			'comment_approved'     => 1,
			'comment_type'         => 'review',
		) );
		if ( $cid ) {
			update_comment_meta( $cid, 'rating', $review['rating'] );
			update_comment_meta( $cid, 'verified', 0 );
			$out['reviews']++;
		}
	}
	foreach ( $map as $pid ) {
		fergs_demo_refresh_rating( $pid );
	}

	/* ---------- 8. Sample orders (once) ---------- */
	if ( ! get_option( 'fergs_demo_orders' ) ) {
		$order_ids = array();
		$o1 = fergs_demo_order( array( 'FERGS-COCONUT' => 2, 'FERGS-MANGO' => 1 ), 'processing', 'Ama Mensah', '0244000001', 'ama@example.com', 'East Legon', 'Greater Accra', 'Saturday' );
		$o2 = fergs_demo_order( array( 'FERGS-SUNRISE' => 2, 'FERGS-SMOOTHIE' => 1 ), 'completed', 'Kwame Asante', '0201000002', 'kwame@example.com', 'Spintex', 'Greater Accra', 'Sunday' );
		foreach ( array( $o1, $o2 ) as $oid ) {
			if ( $oid ) {
				$order_ids[] = $oid;
				$out['orders']++;
			}
		}
		update_option( 'fergs_demo_orders', $order_ids );
	}

	/* ---------- 9. Done ---------- */
	update_option( 'fergs_demo_imported', time() );
	do_action( 'fergs_demo_imported', $out );
	return $out;
}

/**
 * Recalculate a product's rating meta after demo reviews are inserted.
 *
 * @param int $product_id Product ID.
 */
function fergs_demo_refresh_rating( $product_id ) {
	$comments = get_comments( array( 'post_id' => $product_id, 'status' => 'approve', 'type' => 'review' ) );
	$count    = 0;
	$total    = 0;
	$counts   = array();
	foreach ( $comments as $comment ) {
		$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
		if ( $rating >= 1 && $rating <= 5 ) {
			$count++;
			$total += $rating;
			$counts[ $rating ] = isset( $counts[ $rating ] ) ? $counts[ $rating ] + 1 : 1;
		}
	}
	update_post_meta( $product_id, '_wc_average_rating', $count ? round( $total / $count, 2 ) : 0 );
	update_post_meta( $product_id, '_wc_review_count', $count );
	update_post_meta( $product_id, '_wc_rating_count', $counts );
	if ( class_exists( 'WC_Comments' ) ) {
		WC_Comments::clear_transients( $product_id );
	}
}

/**
 * Create one sample order.
 *
 * @param array  $items   SKU => quantity.
 * @param string $status  Order status.
 * @param string $name    Customer name.
 * @param string $phone   Phone.
 * @param string $email   Email.
 * @param string $address Address / area.
 * @param string $region  Region.
 * @param string $day     Delivery day.
 * @return int Order ID (0 on failure).
 */
function fergs_demo_order( $items, $status, $name, $phone, $email, $address, $region, $day ) {
	$order = wc_create_order( array( 'created_via' => 'fergs-demo' ) );
	if ( is_wp_error( $order ) ) {
		return 0;
	}
	foreach ( $items as $sku => $qty ) {
		$pid = wc_get_product_id_by_sku( $sku );
		if ( $pid ) {
			$order->add_product( wc_get_product( $pid ), $qty );
		}
	}
	$parts = explode( ' ', $name, 2 );
	$order->set_address( array(
		'first_name' => $parts[0],
		'last_name'  => isset( $parts[1] ) ? $parts[1] : '',
		'address_1'  => $address,
		'city'       => $address,
		'country'    => 'GH',
		'phone'      => $phone,
		'email'      => $email,
	), 'billing' );
	$order->set_address( array( 'country' => 'GH' ), 'shipping' );
	$order->update_meta_data( '_fergs_region', $region );
	$order->update_meta_data( '_fergs_day', $day );
	$order->calculate_totals();
	$order->update_status( $status, __( 'Demo order imported by the Ferg’s Fresh Fruit theme.', 'fergs' ) );
	$order->save();
	return (int) $order->get_id();
}

/**
 * WP-CLI: wp fergs-demo
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'fergs-demo', function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			WP_CLI::error( 'WooCommerce is not active.' );
		}
		$result = fergs_demo_import();
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		WP_CLI::success( sprintf( 'Demo imported: %d products, %d new pages, %d reviews, %d sample orders.', $result['products'], $result['pages'], $result['reviews'], $result['orders'] ) );
	} );
}
