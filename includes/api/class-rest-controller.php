<?php
/**
 * REST API Controller
 *
 * @package GlobalCookieConsentManager\Api
 */

namespace GCCM\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Class Rest_Controller
 *
 * Security model:
 * - POST /consent         – public (rate-limited by nonce + UUID validation)
 * - GET  /consent/{uuid}  – requires valid nonce OR admin capability
 * - DELETE /consent/{uuid}– requires manage_options
 * - GET  /config          – public (read-only banner config, no PII)
 * - GET  /consents        – requires manage_options
 */
class Rest_Controller { 

	const NAMESPACE = 'gccm/v1';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		// GET /consent/{uuid} – requires admin or the matching nonce.
		register_rest_route( self::NAMESPACE, '/consent/(?P<uuid>[a-f0-9\-]{36})', array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_consent' ),
				'permission_callback' => array( $this, 'can_read_consent' ),
				'args'                => array(
					'uuid' => array(
						'required'          => true,
						'validate_callback' => array( $this, 'validate_uuid' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
			// DELETE /consent/{uuid} – admin only.
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_consent' ),
				'permission_callback' => array( $this, 'admin_permission' ),
				'args'                => array(
					'uuid' => array(
						'required'          => true,
						'validate_callback' => array( $this, 'validate_uuid' ),
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		) );

		// POST /consent – public but nonce-protected.
		register_rest_route( self::NAMESPACE, '/consent', array(
			'methods'             => \WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'save_consent' ),
			'permission_callback' => '__return_true', // nonce checked inside callback
		) );

		// GET /config – public, read-only.
		register_rest_route( self::NAMESPACE, '/config', array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_config' ),
			'permission_callback' => '__return_true',
		) );

		// GET /consents – admin only.
		register_rest_route( self::NAMESPACE, '/consents', array(
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => array( $this, 'list_consents' ),
			'permission_callback' => array( $this, 'admin_permission' ),
		) );
	}

	/* ── Permission callbacks ───────────────────────────────── */

	/**
	 * Consent read: admin OR the visitor who owns the UUID (matched via browser cookie).
	 * A generic valid nonce is no longer sufficient — this prevents any authenticated
	 * user from enumerating other visitors' consent records.
	 */
	public function can_read_consent( $request ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		// Allow access only when the requested UUID matches the visitor's own cookie.
		$requested_uuid = sanitize_text_field( $request->get_param( 'uuid' ) );
		$cookie_uuid    = sanitize_text_field( wp_unslash( $_COOKIE['gccm_uuid'] ?? '' ) );
		if (
			$cookie_uuid &&
			$requested_uuid &&
			hash_equals( $cookie_uuid, $requested_uuid ) &&
			$this->validate_uuid( $cookie_uuid )
		) {
			return true;
		}
		return new \WP_Error( 'gccm_forbidden', __( 'Authentication required.', 'vikookie-cookie-consent-manager' ), array( 'status' => 401 ) );
	}

	public function admin_permission() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return new \WP_Error( 'gccm_forbidden', __( 'Insufficient permissions.', 'vikookie-cookie-consent-manager' ), array( 'status' => 403 ) );
	}

	/* ── Handlers ───────────────────────────────────────────── */

	public function get_consent( $request ) {
		$uuid    = $request->get_param( 'uuid' );
		$consent = gccm()->get( 'consent' );
		$record  = $consent ? $consent->get_consent_by_uuid( $uuid ) : null;

		if ( ! $record ) {
			return new \WP_Error( 'gccm_not_found', __( 'Consent record not found.', 'vikookie-cookie-consent-manager' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( array(
			'uuid'           => $record->uuid,
			'categories'     => json_decode( $record->categories_accepted, true ),
			'mode'           => $record->consent_mode,
			'policy_version' => $record->policy_version,
			'created_at'     => $record->created_at,
		) );
	}

	public function save_consent( $request ) {
		// Verify nonce for public endpoint.
		$nonce = $request->get_header( 'X-WP-Nonce' ) ?: '';
		$params = $request->get_json_params() ?: array();

		// Also accept form-encoded (AJAX fallback).
		if ( empty( $params ) ) {
			$params = $request->get_body_params();
		}

		$nonce      = $nonce ?: ( $params['nonce'] ?? '' );
		$uuid       = sanitize_text_field( $params['uuid'] ?? '' );
		$categories = array_map( 'sanitize_key', (array) ( $params['categories'] ?? array() ) );
		$mode       = sanitize_key( $params['mode'] ?? 'gdpr' );
		if ( ! in_array( $mode, \GCCM\Core\Geo_Detector::MODES, true ) ) {
			$mode = 'gdpr';
		}

		// Rate limiting: require a valid nonce.
		if ( ! wp_verify_nonce( $nonce, 'gccm_nonce' ) && ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error( 'gccm_invalid_nonce', __( 'Security check failed.', 'vikookie-cookie-consent-manager' ), array( 'status' => 403 ) );
		}

		if ( ! $this->validate_uuid( $uuid ) ) {
			return new \WP_Error( 'gccm_invalid_uuid', __( 'Invalid consent identifier.', 'vikookie-cookie-consent-manager' ), array( 'status' => 400 ) );
		}

		// Validate categories against registered list.
		$allowed = array_keys( \GCCM\Core\Options::get_instance()->get_categories() );
		$categories = array_values( array_filter( $categories, function ( $c ) use ( $allowed ) {
			return in_array( $c, $allowed, true );
		} ) );
		if ( ! in_array( 'essential', $categories, true ) ) {
			$categories[] = 'essential';
		}

		$consent = gccm()->get( 'consent' );
		$result  = $consent ? $consent->save_consent( $uuid, $categories, $mode ) : false;

		if ( ! $result ) {
			return new \WP_Error( 'gccm_save_failed', __( 'Could not save consent.', 'vikookie-cookie-consent-manager' ), array( 'status' => 500 ) );
		}

		do_action( 'gccm_after_consent_save', $uuid, $categories, $mode );

		return rest_ensure_response( array( 'success' => true, 'uuid' => $uuid ) );
	}

	public function delete_consent( $request ) {
		global $wpdb;
		$uuid = $request->get_param( 'uuid' );

		$deleted = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'gccm_consents',
			array( 'uuid' => $uuid ),
			array( '%s' )
		);

		if ( false === $deleted ) {
			return new \WP_Error( 'gccm_delete_failed', __( 'Could not delete consent.', 'vikookie-cookie-consent-manager' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'success' => true, 'deleted' => (int) $deleted ) );
	}

	public function get_config() {
		$options = gccm()->get( 'options' );
		// Only return non-sensitive config — no PII, no internal settings.
		return rest_ensure_response( array(
			'banner'     => $options ? $options->get_banner_config() : array(),
			'categories' => \GCCM\Core\Options::get_instance()->get_categories(),
			'mode'       => get_option( 'gccm_default_consent_mode', 'gdpr' ),
			'version'    => GCCM_VERSION,
		) );
	}

	public function list_consents( $request ) {
		$consent = gccm()->get( 'consent' );
		$result  = $consent ? $consent->get_consents( array(
			'per_page' => min( 100, absint( $request->get_param( 'per_page' ) ?: 25 ) ),
			'page'     => max( 1, absint( $request->get_param( 'page' ) ?: 1 ) ),
		) ) : array( 'items' => array(), 'total' => 0 );

		return rest_ensure_response( $result );
	}

	public function validate_uuid( $uuid ) {
		return (bool) preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', (string) $uuid );
	}
}
