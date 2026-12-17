<?php
/**
 * Admin Scanner Page
 *
 * @package GlobalCookieConsentManager
 */

namespace GCCM\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Scanner_Page
 */
class Scanner_Page {

	/**
	 * Render the scanner page.
	 */
	public function render() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$gccm_scans = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}gccm_scans ORDER BY scanned_at DESC LIMIT 20" );
		include GCCM_PLUGIN_DIR . 'admin/views/pages/scanner.php';
	}
}
