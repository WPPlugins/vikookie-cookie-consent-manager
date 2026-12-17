<?php
/**
 * Cron Manager – registers custom schedules and cron callbacks.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cron_Manager
 */
class Cron_Manager {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'cron_schedules', array( $this, 'add_schedules' ) );
		add_action( 'gccm_cookie_scan',  array( $this, 'run_cookie_scan' ) );
		add_action( 'gccm_cleanup_logs', array( $this, 'run_cleanup' ) );
	}

	/**
	 * Register additional WP-Cron recurrence intervals.
	 *
	 * @param array $schedules Existing cron schedules.
	 * @return array
	 */
	public function add_schedules( $schedules ) {
		$schedules['weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Once Weekly', 'vikookie-cookie-consent-manager' ),
		);
		$schedules['monthly'] = array(
			'interval' => MONTH_IN_SECONDS,
			'display'  => __( 'Once Monthly', 'vikookie-cookie-consent-manager' ),
		);
		return $schedules;
	}

	/**
	 * Cron callback: run the cookie scanner on the homepage.
	 */
	public function run_cookie_scan() {
		$scanner = gccm()->get( 'scanner' );
		if ( $scanner ) {
			$scanner->run_scan( home_url( '/' ) );
		}
	}

	/**
	 * Cron callback: purge old consent and audit records.
	 */
	public function run_cleanup() {
		$consent = gccm()->get( 'consent' );
		if ( $consent ) {
			$consent->purge_old_records();
		}

		$audit = gccm()->get( 'audit' );
		if ( $audit ) {
			$audit->purge_old_logs();
		}
	}
}
