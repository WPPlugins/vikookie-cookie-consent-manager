<?php
/**
 * Admin Consent Logs Page
 *
 * @package GlobalCookieConsentManager
 */

namespace GCCM\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Consent_Logs_Page
 */
class Consent_Logs_Page {

	/**
	 * Render the consent logs page.
	 */
	public function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination parameter.
		$gccm_page     = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$gccm_per_page = 50;
		$gccm_manager  = gccm()->get( 'consent' );
		$gccm_results  = $gccm_manager ? $gccm_manager->get_consents( array(
			'page'     => $gccm_page,
			'per_page' => $gccm_per_page,
		) ) : array();
		$gccm_total    = (int) ( $gccm_results['total'] ?? 0 );
		$gccm_consents = $gccm_results['items'] ?? array();
		$gccm_pages    = (int) ceil( $gccm_total / $gccm_per_page );
		include GCCM_PLUGIN_DIR . 'admin/views/pages/logs.php';
	}
}
