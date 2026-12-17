<?php
/**
 * Uninstall script – runs when the plugin is deleted from WP admin.
 *
 * @package GlobalCookieConsentManager
 */

// Security checks.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Only remove data if the site owner opted in (Settings → Plugin Data).
// Version 1.0.0 stored the same choice under gccm_keep_data_on_uninstall.
$gccm_remove_data = get_option( 'gccm_remove_data_on_uninstall', get_option( 'gccm_keep_data_on_uninstall', 0 ) );
if ( empty( $gccm_remove_data ) ) {
	return;
}

global $wpdb;

// Drop custom tables.
$gccm_tables = [
	$wpdb->prefix . 'gccm_consents',
	$wpdb->prefix . 'gccm_scans',
	$wpdb->prefix . 'gccm_detected_scripts',
	$wpdb->prefix . 'gccm_audit_logs',
];

foreach ( $gccm_tables as $gccm_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $gccm_table ) . '`' );
}

// Delete all plugin options (wildcard to catch every gccm_* key).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'gccm_' ) . '%' ) );

// Delete all plugin transients.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
	$wpdb->esc_like( '_transient_gccm_' ) . '%',
	$wpdb->esc_like( '_transient_timeout_gccm_' ) . '%'
) );

// Remove scheduled events.
wp_clear_scheduled_hook( 'gccm_cookie_scan' );
wp_clear_scheduled_hook( 'gccm_cleanup_logs' );
