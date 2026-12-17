<?php
/**
 * Audit Logger – records admin actions and system events.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Audit_Logger
 */
class Audit_Logger {

	/**
	 * Constructor – hook into plugin events automatically.
	 */
	public function __construct() {
		add_action( 'gccm_after_consent_save', array( $this, 'log_consent_saved' ), 10, 3 );
		add_action( 'gccm_consent_withdrawn',  array( $this, 'log_consent_withdrawn' ), 10, 1 );
		add_action( 'update_option',           array( $this, 'maybe_log_settings_change' ), 10, 3 );
	}

	/**
	 * Log an event.
	 * 
	 * @param string     $event_type Short slug, e.g. 'consent_saved'.
	 * @param array|null $data       Arbitrary data to serialise.
	 */
	public function log( $event_type, $data = null ) {
		global $wpdb;

		$user_id = get_current_user_id();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'gccm_audit_logs',
			array(
				'event_type' => sanitize_key( $event_type ),
				'event_data' => $data ? wp_json_encode( $data ) : null,
				'user_id'    => $user_id > 0 ? $user_id : null,
				'ip_hash'    => $this->hash_ip(),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%s', '%s' )
		);
	}

	/**
	 * Log consent saved event.
	 *
	 * @param string $uuid       Consent UUID.
	 * @param array  $categories Accepted categories.
	 * @param string $mode       Consent mode.
	 */
	public function log_consent_saved( $uuid, $categories, $mode ) {
		if ( ! get_option( 'gccm_store_logs', 1 ) ) {
			return;
		}
		$this->log( 'consent_saved', array(
			'uuid'       => $uuid,
			'categories' => $categories,
			'mode'       => $mode,
		) );
	}

	/**
	 * Log consent withdrawal.
	 *
	 * @param string $uuid Consent UUID.
	 */
	public function log_consent_withdrawn( $uuid ) {
		$this->log( 'consent_withdrawn', array( 'uuid' => $uuid ) );
	}

	/**
	 * Log settings change when gccm_* options are updated.
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Old value.
	 * @param mixed  $new_value New value.
	 */
	public function maybe_log_settings_change( $option, $old_value, $new_value ) {
		if ( 0 !== strpos( $option, 'gccm_' ) ) {
			return;
		}
		if ( $old_value === $new_value ) {
			return;
		}
		$this->log( 'settings_changed', array( 'option' => $option ) );
	}

	/**
	 * Retrieve audit log entries for the admin page.
	 *
	 * @param int $limit  Max rows.
	 * @param int $offset Pagination offset.
	 * @return array
	 */
	public function get_logs( $limit = 50, $offset = 0 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}gccm_audit_logs ORDER BY created_at DESC LIMIT %d OFFSET %d",
				absint( $limit ),
				absint( $offset )
			)
		);
	}

	/**
	 * Delete audit logs older than retention period.
	 *
	 * @return int Rows deleted.
	 */
	public function purge_old_logs() {
		global $wpdb;
		$days = (int) get_option( 'gccm_log_retention_days', 365 );
		if ( $days <= 0 ) {
			return 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}gccm_audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days
			)
		);
	}

	/**
	 * Hash the current request IP, only when Settings → "Store IP Hashes" is on.
	 *
	 * @return string|null
	 */
	private function hash_ip() {
		if ( ! get_option( 'gccm_store_ip_hash', false ) ) {
			return null;
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return $ip ? wp_hash( $ip ) : null;
	}
}
