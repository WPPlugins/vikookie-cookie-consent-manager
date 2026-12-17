<?php
/**
 * Consent Manager – stores and retrieves visitor consent records.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Consent_Manager
 */
class Consent_Manager {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_gccm_save_consent',        array( $this, 'ajax_save_consent' ) );
		add_action( 'wp_ajax_nopriv_gccm_save_consent', array( $this, 'ajax_save_consent' ) );
		add_action( 'wp_ajax_gccm_get_consent',         array( $this, 'ajax_get_consent' ) );
		add_action( 'wp_ajax_nopriv_gccm_get_consent',  array( $this, 'ajax_get_consent' ) );
		add_action( 'wp_ajax_gccm_withdraw_consent',    array( $this, 'ajax_withdraw_consent' ) );
		add_action( 'wp_ajax_nopriv_gccm_withdraw_consent', array( $this, 'ajax_withdraw_consent' ) );
	}

	/**
	 * AJAX: save consent record.
	 */
	public function ajax_save_consent() {
		check_ajax_referer( 'gccm_nonce', 'nonce' );

		$uuid       = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';
		$categories = isset( $_POST['categories'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['categories'] ) ) : array();
		$mode       = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'gdpr';

		if ( ! in_array( $mode, Geo_Detector::MODES, true ) ) {
			$mode = 'gdpr';
		}

		// Validate UUID format.
		if ( ! preg_match( '/^[a-f0-9\-]{36}$/', $uuid ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid consent identifier.', 'vikookie-cookie-consent-manager' ) ) );
		}

		// Sanitise categories – only allow known slugs.
		$allowed_categories = $this->get_allowed_category_ids();
		$sanitised = array();
		foreach ( $categories as $cat ) {
			$cat = sanitize_key( $cat );
			if ( in_array( $cat, $allowed_categories, true ) ) {
				$sanitised[] = $cat;
			}
		}

		// Always include essential.
		if ( ! in_array( 'essential', $sanitised, true ) ) {
			$sanitised[] = 'essential';
		}

		$result = $this->save_consent( $uuid, $sanitised, $mode );

		if ( $result ) {
			/**
			 * Fires after consent has been saved.
			 *
			 * @since 1.0.0
			 * @param string $uuid       Consent UUID.
			 * @param array  $sanitised  Accepted category IDs.
			 * @param string $mode       Consent mode (gdpr, ccpa, etc.).
			 */
			do_action( 'gccm_after_consent_save', $uuid, $sanitised, $mode );

			wp_send_json_success( array(
				'message'    => __( 'Consent saved.', 'vikookie-cookie-consent-manager' ),
				'categories_accepted' => $sanitised,
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Could not save consent.', 'vikookie-cookie-consent-manager' ) ) );
		}
	}

	/**
	 * AJAX: retrieve consent record by UUID.
	 */
	public function ajax_get_consent() {
		check_ajax_referer( 'gccm_nonce', 'nonce' );

		$uuid = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';

		if ( ! preg_match( '/^[a-f0-9\-]{36}$/', $uuid ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid consent identifier.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$record = $this->get_consent_by_uuid( $uuid );

		if ( $record ) {
			wp_send_json_success( array(
				'categories_accepted'     => json_decode( $record->categories_accepted, true ),
				'mode'           => $record->consent_mode,
				'policy_version' => $record->policy_version,
				'updated_at'     => $record->updated_at,
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Consent record not found.', 'vikookie-cookie-consent-manager' ) ) );
		}
	}

	/**
	 * AJAX: withdraw / delete consent.
	 */
	public function ajax_withdraw_consent() {
		check_ajax_referer( 'gccm_nonce', 'nonce' );

		$uuid = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';

		if ( ! preg_match( '/^[a-f0-9\-]{36}$/', $uuid ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid consent identifier.', 'vikookie-cookie-consent-manager' ) ) );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$deleted = $wpdb->delete(
			$wpdb->prefix . 'gccm_consents',
			array( 'uuid' => $uuid ),
			array( '%s' )
		);

		if ( false !== $deleted ) {
			do_action( 'gccm_consent_withdrawn', $uuid );
			wp_send_json_success( array( 'message' => __( 'Consent withdrawn.', 'vikookie-cookie-consent-manager' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Could not withdraw consent.', 'vikookie-cookie-consent-manager' ) ) );
		}
	}

	/**
	 * Persist a consent record to the database.
	 *
	 * @param string $uuid       Consent UUID.
	 * @param array  $categories Accepted category IDs.
	 * @param string $mode       Consent mode.
	 * @return bool
	 */
	public function save_consent( $uuid, array $categories, $mode = 'gdpr' ) {
		global $wpdb;

		// Settings → "Store Consent Logs" off: the choice lives only in the visitor's cookie.
		if ( ! get_option( 'gccm_store_logs', 1 ) ) {
			return true;
		}

		/**
		 * Filters consent data before saving.
		 *
		 * @since 1.0.0
		 * @param array  $data Data about to be inserted.
		 */
		$data = apply_filters( 'gccm_before_consent_save', array(
			'uuid'   => sanitize_text_field( $uuid ),
			'ip_hash'        => $this->hash_ip(),
			'country_code'   => $this->get_country_code(),
			'consent_mode'   => sanitize_key( $mode ),
			'categories_accepted'     => wp_json_encode( array_map( 'sanitize_key', $categories ) ),
			'policy_version' => sanitize_text_field( get_option( 'gccm_policy_version', '1.0' ) ),
			'plugin_version' => GCCM_VERSION,
			'updated_at'     => current_time( 'mysql' ),
		) );

		$existing = $this->get_consent_by_uuid( $uuid );

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$result = $wpdb->update(
				$wpdb->prefix . 'gccm_consents',
				$data,
				array( 'uuid' => $uuid ),
				null,
				array( '%s' )
			);
		} else {
			$data['created_at'] = current_time( 'mysql' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$result = $wpdb->insert(
				$wpdb->prefix . 'gccm_consents',
				$data
			);
		}

		return false !== $result;
	}

	/**
	 * Retrieve a consent record by UUID.
	 *
	 * @param string $uuid Consent UUID.
	 * @return object|null
	 */
	public function get_consent_by_uuid( $uuid ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}gccm_consents WHERE uuid = %s LIMIT 1",
				sanitize_text_field( $uuid )
			)
		);
	}

	/**
	 * Get paginated list of consent records for admin.
	 *
	 * @param array $args Query args: page, per_page, search.
	 * @return array { records, total }
	 */
	public function get_consents( array $args = array() ) {
		global $wpdb;

		$defaults = array(
			'page'     => 1,
			'per_page' => 25,
			'search'   => '',
			'orderby'  => 'created_at',
			'order'    => 'DESC',
		);
		$args     = wp_parse_args( $args, $defaults );

		$allowed_orderby = array( 'id', 'created_at', 'updated_at', 'country_code', 'consent_mode' );
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		$limit  = min( 500, max( 1, absint( $args['per_page'] ) ) );
		$offset = ( max( 1, absint( $args['page'] ) ) - 1 ) * $limit;

		// The always-true "1 = %d" gives prepare() a placeholder when there is no search term.
		$where  = '1 = %d';
		$params = array( 1 );

		if ( ! empty( $args['search'] ) ) {
			$where   .= ' AND ( uuid LIKE %s OR country_code LIKE %s )';
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$params[] = $like;
			$params[] = $like;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}gccm_consents WHERE {$where}", ...$params ) );
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, uuid, country_code, consent_mode, policy_version, categories_accepted, created_at, updated_at
				 FROM {$wpdb->prefix}gccm_consents
				 WHERE {$where}
				 ORDER BY {$orderby} {$order}
				 LIMIT %d OFFSET %d",
				...array_merge( $params, array( $limit, $offset ) )
			)
		);
		// phpcs:enable

		return compact( 'items', 'total' );
	}

	/**
	 * Hash the visitor's IP for privacy-preserving storage.
	 *
	 * @return string|null
	 */
	private function hash_ip() {
		if ( ! (bool) get_option( 'gccm_store_ip_hash', false ) ) {
			return null;
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return $ip ? wp_hash( $ip ) : null;
	}

	/**
	 * Get visitor country code via Geo Detector or cached value.
	 *
	 * @return string|null
	 */
	private function get_country_code() {
		$geo = gccm()->get( 'geo' );
		return $geo ? $geo->get_country_code() : null;
	}

	/**
	 * Get list of allowed category IDs.
	 *
	 * @return array
	 */
	private function get_allowed_category_ids() {
		return array_keys( Options::get_instance()->get_categories() );
	}

	/**
	 * Export consent records as CSV string.
	 *
	 * @param string $from Optional start date (Y-m-d), inclusive.
	 * @param string $to   Optional end date (Y-m-d), inclusive.
	 * @return string CSV data.
	 */
	public function export_csv( $from = '', $to = '' ) {
		global $wpdb;

		$from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $from ) ? $from . ' 00:00:00' : '1970-01-01 00:00:00';
		$to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $to ) ? $to . ' 23:59:59' : '9999-12-31 23:59:59';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$records = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT uuid, country_code, consent_mode, categories_accepted, policy_version, created_at, updated_at
				 FROM {$wpdb->prefix}gccm_consents
				 WHERE created_at BETWEEN %s AND %s
				 ORDER BY created_at DESC
				 LIMIT 100000",
				$from,
				$to
			),
			ARRAY_A
		);

		if ( ! $records ) {
			return '';
		}

		$lines   = array();
		$headers = array_keys( $records[0] );
		$lines[] = implode( ',', array_map( array( $this, 'csv_escape' ), $headers ) );
		foreach ( $records as $row ) {
			$lines[] = implode( ',', array_map( array( $this, 'csv_escape' ), $row ) );
		}

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Escape a single value for CSV output.
	 *
	 * @param string $value Raw value.
	 * @return string Quoted and escaped CSV cell.
	 */
	private function csv_escape( $value ) {
		$value = (string) $value;
		// Neutralise spreadsheet formulas (CSV injection) before quoting.
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		$value = str_replace( '"', '""', $value );
		return '"' . $value . '"';
	}

	/**
	 * Delete consent records older than the retention period.
	 *
	 * @param int|null $days Days to keep; defaults to the "Consent Retention" setting.
	 * @return int Number of rows deleted.
	 */
	public function purge_old_records( $days = null ) {
		global $wpdb;
		$days = null === $days ? (int) get_option( 'gccm_log_retention_days', 365 ) : (int) $days;
		if ( $days <= 0 ) {
			return 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}gccm_consents WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days
			)
		);
		return (int) $deleted;
	}
}
