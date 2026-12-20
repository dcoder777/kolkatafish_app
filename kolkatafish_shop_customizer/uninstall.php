<?php
/**
 * Uninstall script for KolkataFish Shop Customizer.
 *
 * Cleans up database tables and options when the plugin is deleted.
 *
 * @package KolkataFish\ShopCustomizer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$table_name = $wpdb->prefix . 'delivery_pincode_rules';

if ( method_exists( $wpdb, 'esc_table' ) ) {
	$escaped = $wpdb->esc_table( $table_name );
	$wpdb->query( "DROP TABLE IF EXISTS {$escaped}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
} else {
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

delete_option( 'kolkatafish_sc_settings' );
delete_option( 'kolkatafish_sc_db_version' );

wp_cache_flush();
