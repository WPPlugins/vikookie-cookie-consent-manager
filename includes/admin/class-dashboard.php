<?php
/**
 * Admin Dashboard Page
 *
 * @package GlobalCookieConsentManager
 */

namespace GCCM\Admin;

use GCCM\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Class Dashboard
 */
class Dashboard {

	/**
	 * Render the dashboard page.
	 */
	public function render() {
		$gccm_stats       = $this->get_stats();
		$gccm_plugin_info = $this->get_plugin_info();
		include GCCM_PLUGIN_DIR . 'admin/views/pages/dashboard.php';
	}

	/**
	 * Get consent statistics.
	 *
	 * @return array
	 */
	private function get_stats() {
		global $wpdb;

		$consents_table = esc_sql( $wpdb->prefix . 'gccm_consents' );
		$scripts_table  = esc_sql( $wpdb->prefix . 'gccm_detected_scripts' );
		$scans_table    = esc_sql( $wpdb->prefix . 'gccm_scans' );

		// Read the cache before casting: (int) false is 0, which would hide a cache miss.
		$total = wp_cache_get( 'gccm_total_consents', 'gccm' );
		if ( false === $total ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$consents_table}`" );
			wp_cache_set( 'gccm_total_consents', $total, 'gccm', 60 );
		}

		$today = wp_cache_get( 'gccm_consents_today', 'gccm' );
		if ( false === $today ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$consents_table}` WHERE created_at >= %s", current_time( 'Y-m-d' ) . ' 00:00:00' ) );
			wp_cache_set( 'gccm_consents_today', $today, 'gccm', 60 );
		}

		$scanned = wp_cache_get( 'gccm_scripts_scanned', 'gccm' );
		if ( false === $scanned ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$scanned = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$scripts_table}`" );
			wp_cache_set( 'gccm_scripts_scanned', $scanned, 'gccm', 60 );
		}

		$last_scan = wp_cache_get( 'gccm_last_scan_date', 'gccm' );
		if ( false === $last_scan ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$last_scan = (string) $wpdb->get_var( "SELECT MAX(scanned_at) FROM `{$scans_table}`" );
			wp_cache_set( 'gccm_last_scan_date', $last_scan, 'gccm', 60 );
		}

		$total   = (int) $total;
		$today   = (int) $today;
		$scanned = (int) $scanned;

		$cats = count( Options::get_instance()->get_categories() );

		return compact( 'total', 'today', 'scanned', 'last_scan', 'cats' );
	}

	/**
	 * Get plugin status info.
	 *
	 * @return array
	 */
	private function get_plugin_info() {
		return array(
			'version'   => GCCM_VERSION,
			'mode'      => strtoupper( (string) get_option( 'gccm_default_consent_mode', 'gdpr' ) ),
			'geo'       => get_option( 'gccm_geo_enabled' ) ? __( 'Enabled', 'vikookie-cookie-consent-manager' ) : __( 'Disabled', 'vikookie-cookie-consent-manager' ),
			'gcm'       => get_option( 'gccm_gcm_v2_enabled' ) ? __( 'Enabled', 'vikookie-cookie-consent-manager' ) : __( 'Disabled', 'vikookie-cookie-consent-manager' ),
			'geo_ok'    => (bool) get_option( 'gccm_geo_enabled' ),
			'gcm_ok'    => (bool) get_option( 'gccm_gcm_v2_enabled' ),
			'last_scan' => get_option( 'gccm_last_scan', __( 'Never', 'vikookie-cookie-consent-manager' ) ),
		);
	}
}
