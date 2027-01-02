<?php
/**
 * Private WooCommerce activity log and administrator dashboard.
 *
 * @package FergsPayments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activity table name.
 *
 * @return string
 */
function fergs_activity_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'fergs_activity_log';
}

/**
 * Create or update the activity table.
 */
function fergs_activity_log_install() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( '1' === get_option( 'fergs_activity_log_db_version' ) ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = fergs_activity_log_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		occurred_at datetime NOT NULL,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		actor varchar(100) NOT NULL DEFAULT '',
		event_type varchar(40) NOT NULL,
		object_type varchar(32) NOT NULL DEFAULT '',
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		message text NOT NULL,
		PRIMARY KEY  (id),
		KEY occurred_at (occurred_at),
		KEY event_type (event_type),
		KEY user_id (user_id),
		KEY object_ref (object_type,object_id)
	) $charset;";

	dbDelta( $sql );
	$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	if ( $table !== $found ) {
		error_log( 'Fergs activity log table could not be created.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return;
	}

	update_option( 'fergs_activity_log_db_version', '1', false );
}
add_action( 'admin_init', 'fergs_activity_log_install' );

/**
 * Activity types and their administrator-facing labels.
 *
 * @return array
 */
function fergs_activity_log_event_labels() {
	return array(
		'product_created'      => __( 'Product created', 'fergs-payments' ),
		'product_updated'      => __( 'Product updated', 'fergs-payments' ),
		'order_status_changed' => __( 'Order status changed', 'fergs-payments' ),
		'demo_imported'        => __( 'Demo imported', 'fergs-payments' ),
		'settings_updated'     => __( 'Store settings updated', 'fergs-payments' ),
	);
}

/**
 * Record one event without accepting customer data or setting values.
 *
 * @param string $event_type Event type.
 * @param string $message    Safe, concise description.
 * @param string $object     Related object type.
 * @param int    $object_id  Related object ID.
 * @param bool   $system     Allow a system-attributed event when no store manager initiated it.
 * @return int|false Inserted row ID, or false when ignored/failed.
 */
function fergs_activity_log_record( $event_type, $message, $object = '', $object_id = 0, $system = false ) {
	global $wpdb;

	$labels = fergs_activity_log_event_labels();
	if ( ! isset( $labels[ $event_type ] ) ) {
		return false;
	}

	$user_id = get_current_user_id();
	$actor   = '';
	if ( $user_id ) {
		$user = get_userdata( $user_id );
		if ( $user && ( user_can( $user, 'manage_options' ) || user_can( $user, 'manage_woocommerce' ) ) ) {
			$actor = $user->user_login;
		} elseif ( $system ) {
			$user_id = 0;
			$actor   = __( 'WooCommerce system', 'fergs-payments' );
		} else {
			return false;
		}
	} elseif ( $system ) {
		$actor = __( 'WooCommerce system', 'fergs-payments' );
	} else {
		return false;
	}

	$result = $wpdb->insert(
		fergs_activity_log_table(),
		array(
			'occurred_at' => current_time( 'mysql', true ),
			'user_id'     => absint( $user_id ),
			'actor'       => sanitize_text_field( $actor ),
			'event_type'  => $event_type,
			'object_type' => sanitize_key( $object ),
			'object_id'   => absint( $object_id ),
			'message'     => wp_html_excerpt( sanitize_text_field( $message ), 240, '...' ),
		),
		array( '%s', '%d', '%s', '%s', '%s', '%d', '%s' )
	);

	if ( false === $result ) {
		error_log( 'Fergs activity log entry could not be saved.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return false;
	}

	return (int) $wpdb->insert_id;
}

/**
 * Skip individual product entries created by the all-in-one demo import.
 *
 * @return bool
 */
function fergs_activity_log_is_demo_import() {
	return function_exists( 'wp_doing_ajax' )
		&& wp_doing_ajax()
		&& isset( $_REQUEST['action'] )
		&& is_string( $_REQUEST['action'] )
		&& 'fergs_demo_import' === sanitize_key( wp_unslash( $_REQUEST['action'] ) );
}

/**
 * Log product creation and edits made in the administration area.
 *
 * @param int $product_id Product ID.
 */
function fergs_activity_log_product_created( $product_id ) {
	if ( is_admin() && current_user_can( 'edit_products' ) && ! fergs_activity_log_is_demo_import() ) {
		fergs_activity_log_record( 'product_created', 'A product was created.', 'product', $product_id );
	}
}
add_action( 'woocommerce_new_product', 'fergs_activity_log_product_created' );

/**
 * Log product edits made in the administration area.
 *
 * @param int $product_id Product ID.
 */
function fergs_activity_log_product_updated( $product_id ) {
	if ( is_admin() && current_user_can( 'edit_products' ) && ! fergs_activity_log_is_demo_import() ) {
		fergs_activity_log_record( 'product_updated', 'A product was updated.', 'product', $product_id );
	}
}
add_action( 'woocommerce_update_product', 'fergs_activity_log_product_updated' );

/**
 * Log order status transitions without storing customer or payment details.
 *
 * @param int      $order_id Order ID.
 * @param string   $from     Previous status.
 * @param string   $to       New status.
 * @param WC_Order $order    Order.
 */
function fergs_activity_log_order_status( $order_id, $from, $to, $order ) {
	unset( $order );
	if ( fergs_activity_log_is_demo_import() ) {
		return;
	}
	$from   = sanitize_key( $from );
	$to     = sanitize_key( $to );
	$system = ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' );
	fergs_activity_log_record(
		'order_status_changed',
		sprintf(
			/* translators: 1: order ID, 2: previous status, 3: new status. */
			__( 'Order #%1$d status changed from %2$s to %3$s.', 'fergs-payments' ),
			absint( $order_id ),
			$from ? $from : __( 'unknown', 'fergs-payments' ),
			$to ? $to : __( 'unknown', 'fergs-payments' )
		),
		'order',
		$order_id,
		$system
	);
}
add_action( 'woocommerce_order_status_changed', 'fergs_activity_log_order_status', 10, 4 );

/**
 * Log successful demo imports as one event.
 *
 * @param array $result Import result.
 */
function fergs_activity_log_demo_imported( $result ) {
	unset( $result );
	fergs_activity_log_record( 'demo_imported', 'The demo content import completed.', 'demo' );
}
add_action( 'fergs_demo_imported', 'fergs_activity_log_demo_imported' );

/**
 * Find the admin screen that submitted an option update.
 *
 * @return string
 */
function fergs_activity_log_request_page() {
	if ( isset( $_GET['page'] ) && is_string( $_GET['page'] ) ) {
		return sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	if ( isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) && 'fergs_payments_group' === sanitize_key( wp_unslash( $_POST['option_page'] ) ) ) {
		return 'fergs-payments';
	}

	$referer = wp_get_referer();
	$query   = $referer ? wp_parse_url( $referer, PHP_URL_QUERY ) : '';
	if ( $query ) {
		parse_str( $query, $args );
		if ( isset( $args['page'] ) && is_string( $args['page'] ) ) {
			return sanitize_key( $args['page'] );
		}
	}

	return '';
}

/**
 * Log payment/store setting changes by option name only; never inspect values.
 *
 * @param string $option Option name.
 */
function fergs_activity_log_setting_changed( $option ) {
	if ( ! is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$option = sanitize_key( $option );
	$page   = fergs_activity_log_request_page();
	$stores = array(
		'woocommerce_currency',
		'woocommerce_default_country',
		'woocommerce_store_address',
		'woocommerce_store_address_2',
		'woocommerce_store_city',
		'woocommerce_store_postcode',
		'woocommerce_allowed_countries',
		'woocommerce_ship_to_countries',
		'woocommerce_calc_taxes',
		'woocommerce_enable_guest_checkout',
		'woocommerce_enable_signup_and_login_from_checkout',
		'woocommerce_manage_stock',
		'woocommerce_hold_stock_minutes',
	);

	if ( 'fergs-payments' === $page && 'fergs_payments' === $option ) {
		$message = __( 'Ferg’s payment configuration changed; credential values are not recorded.', 'fergs-payments' );
	} elseif ( 'wc-settings' === $page && preg_match( '/^woocommerce_[a-z0-9_]+_settings$/', $option ) ) {
		$message = sprintf(
			/* translators: %s: WooCommerce settings option name. */
			__( 'WooCommerce payment or store settings changed (%s); values are not recorded.', 'fergs-payments' ),
			$option
		);
	} elseif ( 'wc-settings' === $page && in_array( $option, $stores, true ) ) {
		$message = sprintf(
			/* translators: %s: WooCommerce setting name. */
			__( 'WooCommerce store setting changed (%s); values are not recorded.', 'fergs-payments' ),
			$option
		);
	} else {
		return;
	}

	fergs_activity_log_record( 'settings_updated', $message, 'settings' );
}
add_action( 'updated_option', 'fergs_activity_log_setting_changed', 10, 1 );
add_action( 'added_option', 'fergs_activity_log_setting_changed', 10, 1 );
add_action( 'deleted_option', 'fergs_activity_log_setting_changed', 10, 1 );

/**
 * Log a Customizer save without recording entered values.
 */
function fergs_activity_log_customizer_saved( $manager ) {
	unset( $manager );
	if ( current_user_can( 'manage_options' ) ) {
		fergs_activity_log_record( 'settings_updated', 'Storefront customizer settings were saved; values are not recorded.', 'settings' );
	}
}
add_action( 'customize_save_after', 'fergs_activity_log_customizer_saved', 10, 1 );

/**
 * Register the owner-only activity page.
 */
function fergs_activity_log_admin_menu() {
	$title = __( 'Store Activity', 'fergs-payments' );
	if ( class_exists( 'WooCommerce' ) ) {
		add_submenu_page( 'woocommerce', $title, $title, 'manage_options', 'fergs-activity-log', 'fergs_activity_log_admin_page' );
	} else {
		add_management_page( $title, $title, 'manage_options', 'fergs-activity-log', 'fergs_activity_log_admin_page' );
	}
}
add_action( 'admin_menu', 'fergs_activity_log_admin_menu', 99 );

/**
 * Build a safe WHERE clause and parameters for activity queries.
 *
 * @param string $event Event filter.
 * @param int    $actor Actor user ID.
 * @param string $search Search phrase.
 * @return array
 */
function fergs_activity_log_query_conditions( $event, $actor, $search ) {
	global $wpdb;
	$where  = array( '1=1' );
	$values = array();

	if ( $event ) {
		$where[]  = 'event_type = %s';
		$values[] = $event;
	}
	if ( $actor ) {
		$where[]  = 'user_id = %d';
		$values[] = $actor;
	}
	if ( $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$match    = '(actor LIKE %s OR message LIKE %s OR object_type LIKE %s';
		$values[] = $like;
		$values[] = $like;
		$values[] = $like;
		if ( preg_match( '/^\d+$/', $search ) ) {
			$match   .= ' OR object_id = %d';
			$values[] = absint( $search );
		}
		$where[] = $match . ')';
	}

	return array( implode( ' AND ', $where ), $values );
}

/**
 * Surface activity-table read failures without exposing database details.
 *
 * @return bool True when a query failed.
 */
function fergs_activity_log_report_query_error() {
	global $wpdb;
	if ( empty( $wpdb->last_error ) ) {
		return false;
	}

	error_log( 'Fergs activity log query failed.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Activity could not be loaded. Check the site database and error log.', 'fergs-payments' ) . '</p></div>';
	return true;
}

/**
 * Render the owner-only activity dashboard.
 */
function fergs_activity_log_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to view store activity.', 'fergs-payments' ) );
	}

	global $wpdb;
	$table  = fergs_activity_log_table();
	$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	if ( $table !== $exists ) {
		echo '<div class="wrap"><h1>' . esc_html__( 'Store Activity', 'fergs-payments' ) . '</h1><div class="notice notice-error"><p>' . esc_html__( 'The activity log table is unavailable. Check the site database and error log.', 'fergs-payments' ) . '</p></div></div>';
		return;
	}

	$labels = fergs_activity_log_event_labels();
	$event  = isset( $_GET['event_type'] ) && is_string( $_GET['event_type'] ) ? sanitize_key( wp_unslash( $_GET['event_type'] ) ) : '';
	if ( ! isset( $labels[ $event ] ) ) {
		$event = '';
	}
	$actor  = isset( $_GET['actor'] ) && is_scalar( $_GET['actor'] ) ? absint( $_GET['actor'] ) : 0;
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$search = wp_html_excerpt( $search, 100, '' );
	$paged  = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$limit  = 20;
	$since  = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );

	$total = $wpdb->get_var( "SELECT COUNT(*) FROM $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	$total  = (int) $total;
	$recent = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE occurred_at >= %s", $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	$recent = (int) $recent;
	$orders = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE event_type = %s", 'order_status_changed' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	$orders = (int) $orders;
	$actors = $wpdb->get_results( "SELECT user_id, actor FROM $table WHERE user_id > 0 GROUP BY user_id, actor ORDER BY actor ASC LIMIT 100" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	list( $where, $values ) = fergs_activity_log_query_conditions( $event, $actor, $search );
	$where_sql = " WHERE $where";
	$count_sql = "SELECT COUNT(*) FROM $table$where_sql";
	$count_sql = $values ? $wpdb->prepare( $count_sql, $values ) : $count_sql; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$filtered  = $wpdb->get_var( $count_sql );
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	$filtered = (int) $filtered;
	$pages     = max( 1, (int) ceil( $filtered / $limit ) );
	$paged     = min( $paged, $pages );
	$offset    = ( $paged - 1 ) * $limit;
	$list_sql  = "SELECT occurred_at, user_id, actor, event_type, object_type, object_id, message FROM $table$where_sql ORDER BY occurred_at DESC, id DESC LIMIT %d OFFSET %d";
	$list_args = array_merge( $values, array( $limit, $offset ) );
	$rows      = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	if ( fergs_activity_log_report_query_error() ) {
		return;
	}
	$parent    = class_exists( 'WooCommerce' ) ? 'admin.php' : 'tools.php';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Store Activity', 'fergs-payments' ); ?></h1>
		<p><?php esc_html_e( 'Owner-only history of store administration and key order events. Payment credentials, customer details and setting values are never recorded.', 'fergs-payments' ); ?></p>
		<style>
			.fergs-activity-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin:20px 0}
			.fergs-activity-summary .card{margin:0;padding:16px 18px}
			.fergs-activity-summary strong{display:block;font-size:24px;line-height:1.25}
			.fergs-activity-summary span{color:#646970}
			.fergs-activity-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:16px 0}
			.fergs-activity-filters input[type=search]{min-width:220px}
			.fergs-activity-pagination{margin-top:18px}
			.fergs-activity-pagination .page-numbers{display:inline-block;padding:6px 10px;background:#fff;border:1px solid #c3c4c7;text-decoration:none}
			.fergs-activity-pagination .current{background:#2271b1;color:#fff}
			@media(max-width:600px){.fergs-activity-filters input[type=search]{min-width:0;width:100%}}
		</style>
		<div class="fergs-activity-summary">
			<div class="card"><strong><?php echo esc_html( number_format_i18n( $total ) ); ?></strong><span><?php esc_html_e( 'Events recorded', 'fergs-payments' ); ?></span></div>
			<div class="card"><strong><?php echo esc_html( number_format_i18n( $recent ) ); ?></strong><span><?php esc_html_e( 'Events in the last 7 days', 'fergs-payments' ); ?></span></div>
			<div class="card"><strong><?php echo esc_html( number_format_i18n( $orders ) ); ?></strong><span><?php esc_html_e( 'Order status changes', 'fergs-payments' ); ?></span></div>
		</div>
		<form class="fergs-activity-filters" method="get" action="<?php echo esc_url( admin_url( $parent ) ); ?>" role="search">
			<input type="hidden" name="page" value="fergs-activity-log">
			<label class="screen-reader-text" for="fergs-activity-search"><?php esc_html_e( 'Search activity', 'fergs-payments' ); ?></label>
			<input id="fergs-activity-search" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search activity or record ID', 'fergs-payments' ); ?>">
			<label class="screen-reader-text" for="fergs-activity-event"><?php esc_html_e( 'Filter by event', 'fergs-payments' ); ?></label>
			<select id="fergs-activity-event" name="event_type">
				<option value=""><?php esc_html_e( 'All event types', 'fergs-payments' ); ?></option>
				<?php foreach ( $labels as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $event, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="fergs-activity-actor"><?php esc_html_e( 'Filter by user', 'fergs-payments' ); ?></label>
			<select id="fergs-activity-actor" name="actor">
				<option value="0"><?php esc_html_e( 'All users', 'fergs-payments' ); ?></option>
				<?php foreach ( $actors as $user ) : ?>
					<option value="<?php echo esc_attr( $user->user_id ); ?>" <?php selected( $actor, (int) $user->user_id ); ?>><?php echo esc_html( $user->actor ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="button button-primary" type="submit"><?php esc_html_e( 'Filter', 'fergs-payments' ); ?></button>
			<a class="button" href="<?php echo esc_url( admin_url( $parent . '?page=fergs-activity-log' ) ); ?>"><?php esc_html_e( 'Clear filters', 'fergs-payments' ); ?></a>
		</form>
		<p><?php echo esc_html( sprintf( /* translators: 1: filtered count, 2: total count. */ __( 'Showing %1$s of %2$s events.', 'fergs-payments' ), number_format_i18n( $filtered ), number_format_i18n( $total ) ) ); ?></p>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Time', 'fergs-payments' ); ?></th>
				<th scope="col"><?php esc_html_e( 'User', 'fergs-payments' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Event', 'fergs-payments' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Activity', 'fergs-payments' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Related record', 'fergs-payments' ); ?></th>
			</tr></thead>
			<tbody>
				<?php if ( $rows ) : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php $display_time = get_date_from_gmt( $row->occurred_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ); ?>
						<tr>
							<td><?php echo esc_html( $display_time ? $display_time : $row->occurred_at ); ?></td>
							<td><?php echo esc_html( $row->actor ); ?></td>
							<td><?php echo esc_html( isset( $labels[ $row->event_type ] ) ? $labels[ $row->event_type ] : $row->event_type ); ?></td>
							<td><?php echo esc_html( $row->message ); ?></td>
							<td><?php echo esc_html( $row->object_type ? ucfirst( $row->object_type ) . ( $row->object_id ? ' #' . $row->object_id : '' ) : '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No activity matches these filters.', 'fergs-payments' ); ?></td></tr>
				<?php endif; ?>
			</tbody>
		</table>
		<?php if ( $pages > 1 ) : ?>
			<?php
			$big      = 999999999;
			$base_url = esc_url_raw( add_query_arg( 'paged', $big, remove_query_arg( 'paged' ) ) );
			$base_url = str_replace( (string) $big, '%#%', $base_url );
			$links    = paginate_links( array(
				'base'      => $base_url,
				'current'   => $paged,
				'total'     => $pages,
				'type'      => 'list',
				'prev_text' => __( 'Previous', 'fergs-payments' ),
				'next_text' => __( 'Next', 'fergs-payments' ),
			) );
			?>
			<nav class="fergs-activity-pagination" aria-label="<?php esc_attr_e( 'Activity pages', 'fergs-payments' ); ?>"><?php echo wp_kses_post( $links ); ?></nav>
		<?php endif; ?>
	</div>
	<?php
}
