<?php
/**
 * Uninstall: capabilities are always removed. Content and booking tables are only removed when the site owner
 * explicitly enabled "delete all data" (option zxes_delete_data), so a reinstall never loses bookings by accident.
 *
 * @package Zeplanix\Estate
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall removes the own tables and options, only when the owner chose to delete all data.

require_once __DIR__ . '/includes/capabilities.php';
zxes_revoke_caps();
delete_option( 'zxes_stripe' ); // Payment keys never outlive the plugin, also when the data is kept.
if ( '1' === get_option( 'zxes_delete_data' ) ) {
	global $wpdb;
	foreach ( array( 'inventory', 'holds', 'bookings', 'booking_lines', 'events', 'booking_log', 'ical_feeds', 'portals', 'portal_sessions', 'arrival_forms', 'portal_limits', 'gv_purchases', 'vouchers', 'gv_ledger', 'gv_reservations', 'pay_plans', 'refunds', 'mobile_revisions', 'mobile_actions' ) as $zxes_t ) {
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'zxes_' . $zxes_t ) );
	}
	/* All Estate content (properties, projects, accommodations, unit types, requests, valuations, alerts, offices). */
	$zxes_types = array( 'zxes_property', 'zxes_project', 'zxes_accommodation', 'zxes_unit_type', 'zxes_request', 'zxes_valuation', 'zxes_alert', 'zxes_office' );
	foreach ( $zxes_types as $zxes_pt ) {
		foreach ( get_posts( array( 'post_type' => $zxes_pt, 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $zxes_id ) {
			wp_delete_post( $zxes_id, true );
		}
	}
	foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_zxes_demo' ) ) as $zxes_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- uninstall only: removes the demo photos once.
		wp_delete_attachment( $zxes_id, true );
	}
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'zxesp\\_%' OR option_name LIKE 'zxes\\_%' OR option_name LIKE '\\_transient\\_zxes\\_%' OR option_name LIKE '\\_transient\\_timeout\\_zxes\\_%'" );
}
wp_clear_scheduled_hook( 'zxes_alerts_daily' );
wp_clear_scheduled_hook( 'zxes_inventory_daily' );
wp_clear_scheduled_hook( 'zxes_booking_hourly' );
wp_clear_scheduled_hook( 'zxes_ical_cron' );

wp_clear_scheduled_hook( 'zxes_portal_hourly' );
wp_clear_scheduled_hook( 'zxes_gv_hourly' );
remove_role( 'zxes_reception' );
remove_role( 'zxes_cleaning' );
global $wpdb;
// Access secrets never survive removal, even when the owner retains booking data.
foreach ( array( 'portals', 'portal_sessions', 'portal_limits' ) as $zxes_t ) {
 $zxes_private_table = $wpdb->prefix . 'zxes_' . $zxes_t;
 if ( $zxes_private_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $zxes_private_table ) ) ) ) { $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $zxes_private_table ) ); }
}

$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => '_zxes_portal_accommodations' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- uninstall only: removes the plugin user meta once.
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => '_zxes_cleaning_accommodations' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- uninstall only: removes the plugin user meta once.
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'zxes_stay_notice_hidden' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- uninstall only: removes the hidden-notice flag (1.0.6) once.
wp_cache_flush_group( 'user_meta' );
