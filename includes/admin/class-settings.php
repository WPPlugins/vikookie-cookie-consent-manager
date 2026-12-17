<?php
/**
 * Admin Settings – registers all settings and handles the admin AJAX actions.
 *
 * @package GlobalCookieConsentManager\Admin
 */

namespace GCCM\Admin;

use GCCM\Core\Installer;
use GCCM\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Settings
 */
class Settings {

	/** Banner positions offered on the Banner Design page. */
	const POSITIONS = array( 'bottom_bar', 'top_bar', 'floating_box', 'center_modal', 'fullscreen' );

	/** Banner themes offered on the Banner Design page. */
	const THEMES = array( 'light', 'dark', 'minimal', 'glassmorphism' );

	/** Default consent modes offered on the Compliance page. */
	const DEFAULT_MODES = array( 'gdpr', 'ccpa', 'hybrid', 'info_only' );

	/** Modes offered on the Geo Rules page. */
	const GEO_MODES = array( 'gdpr', 'uk_gdpr', 'lgpd', 'pipeda', 'ccpa', 'info_only' );

	/** Google Consent Mode signals with a configurable default. */
	const GCM_SIGNALS = array( 'analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization', 'functionality_storage', 'personalization_storage', 'security_storage' );

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_gccm_save_banner_settings',    array( $this, 'ajax_save_banner' ) );
		add_action( 'wp_ajax_gccm_save_category',           array( $this, 'ajax_save_single_category' ) );
		add_action( 'wp_ajax_gccm_delete_category',         array( $this, 'ajax_delete_category' ) );
		add_action( 'wp_ajax_gccm_export_consents',         array( $this, 'ajax_export_consents' ) );
		add_action( 'wp_ajax_gccm_delete_consent_logs',     array( $this, 'ajax_delete_consent_logs' ) );
		add_action( 'wp_ajax_gccm_delete_single_consent',   array( $this, 'ajax_delete_single_consent' ) );
		add_action( 'wp_ajax_gccm_save_compliance',         array( $this, 'ajax_save_compliance' ) );
		add_action( 'wp_ajax_gccm_save_geo',                array( $this, 'ajax_save_geo' ) );
		add_action( 'wp_ajax_gccm_save_gcm',                array( $this, 'ajax_save_gcm' ) );
		add_action( 'wp_ajax_gccm_save_general_settings',   array( $this, 'ajax_save_general' ) );
		add_action( 'wp_ajax_gccm_save_script_category',    array( $this, 'ajax_save_script_category' ) );
		add_action( 'wp_ajax_gccm_export_settings',         array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_gccm_import_settings',         array( $this, 'ajax_import_settings' ) );
		add_action( 'wp_ajax_gccm_reset_plugin',            array( $this, 'ajax_reset_plugin' ) );
	}

	/**
	 * Every setting the admin pages save, with its sanitizer.
	 * Also the allowlist for settings export and import.
	 *
	 * @return array option name => callable sanitizer.
	 */
	private function get_setting_schema() {
		$bool = function ( $value ) {
			return empty( $value ) ? 0 : 1;
		};
		$days = function ( $value ) {
			return min( 3650, max( 1, absint( $value ) ) );
		};
		$one_of = function ( array $allowed, $default ) {
			return function ( $value ) use ( $allowed, $default ) {
				$value = sanitize_key( (string) $value );
				return in_array( $value, $allowed, true ) ? $value : $default;
			};
		};

		$schema = array(
			// Banner Design.
			'gccm_banner_position'          => $one_of( self::POSITIONS, 'bottom_bar' ),
			'gccm_banner_theme'             => $one_of( self::THEMES, 'light' ),
			'gccm_primary_color'            => function ( $value ) {
				$color = sanitize_hex_color( (string) $value );
				return $color ? $color : '#2563eb';
			},
			'gccm_banner_title'             => 'sanitize_text_field',
			'gccm_banner_description'       => 'sanitize_textarea_field',
			'gccm_accept_all_text'          => 'sanitize_text_field',
			'gccm_reject_all_text'          => 'sanitize_text_field',
			'gccm_preferences_text'         => 'sanitize_text_field',
			'gccm_privacy_url'              => 'esc_url_raw',
			'gccm_logo_url'                 => 'esc_url_raw',
			// Compliance.
			'gccm_default_consent_mode'     => $one_of( self::DEFAULT_MODES, 'gdpr' ),
			'gccm_block_scripts'            => $bool,
			'gccm_ccpa_enabled'             => $bool,
			'gccm_ccpa_link_text'           => 'sanitize_text_field',
			'gccm_policy_version'           => 'sanitize_text_field',
			'gccm_log_retention_days'       => $days,
			'gccm_consent_expiry_days'      => $days,
			// Geo Rules.
			'gccm_geo_enabled'              => $bool,
			'gccm_geo_fallback_mode'        => $one_of( self::GEO_MODES, 'gdpr' ),
			'gccm_geo_eu_mode'              => $one_of( self::GEO_MODES, 'gdpr' ),
			'gccm_geo_uk_mode'              => $one_of( self::GEO_MODES, 'uk_gdpr' ),
			'gccm_geo_us_ca_mode'           => $one_of( self::GEO_MODES, 'ccpa' ),
			'gccm_geo_br_mode'              => $one_of( self::GEO_MODES, 'lgpd' ),
			'gccm_geo_default_mode'         => $one_of( self::GEO_MODES, 'gdpr' ),
			// Consent Mode.
			'gccm_gcm_v2_enabled'           => $bool,
			// Settings.
			'gccm_plugin_enabled'           => $bool,
			'gccm_exclude_admins'           => $bool,
			'gccm_excluded_pages'           => array( $this, 'sanitize_excluded_pages' ),
			'gccm_store_logs'               => $bool,
			'gccm_store_ip_hash'            => $bool,
			'gccm_cache_geo'                => $bool,
			'gccm_geo_cache_hours'          => function ( $value ) {
				return min( 168, max( 1, absint( $value ) ) );
			},
			'gccm_remove_data_on_uninstall' => $bool,
			// Categories.
			'gccm_categories'               => array( $this, 'sanitize_categories' ),
		);

		foreach ( self::GCM_SIGNALS as $signal ) {
			$schema[ 'gccm_gcm_default_' . $signal ] = $one_of( array( 'granted', 'denied' ), 'security_storage' === $signal ? 'granted' : 'denied' );
		}

		return $schema;
	}

	/**
	 * Register all settings with the Settings API so each option has a sanitizer.
	 */
	public function register_settings() {
		foreach ( $this->get_setting_schema() as $option => $sanitizer ) {
			register_setting( 'gccm_settings', $option, array( 'sanitize_callback' => $sanitizer ) );
		}
	}

	/**
	 * Verify the admin nonce and capability for an AJAX request; ends the request on failure.
	 */
	private function verify_request() {
		check_ajax_referer( 'gccm_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'vikookie-cookie-consent-manager' ) ), 403 );
		}
	}

	/**
	 * Read a POST field, unslashed and sanitized as plain text.
	 *
	 * @param string $key     Field name.
	 * @param string $default Value when the field is missing.
	 * @return string
	 */
	private function post_text( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() runs first in every caller.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
	}

	/**
	 * Save a list of POST fields through the setting schema.
	 *
	 * @param array $map           POST field => option name.
	 * @param array $checkbox_keys POST fields that are checkboxes (missing means off).
	 */
	private function save_fields( array $map, array $checkbox_keys = array() ) {
		$schema = $this->get_setting_schema();
		foreach ( $map as $field => $option ) {
			$is_checkbox = in_array( $field, $checkbox_keys, true );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify_request() runs first in every caller.
			if ( ! $is_checkbox && ! isset( $_POST[ $field ] ) ) {
				continue;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the schema callback below.
			$raw = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '';
			update_option( $option, call_user_func( $schema[ $option ], $raw ) );
		}
	}

	/**
	 * AJAX: save banner settings.
	 */
	public function ajax_save_banner() {
		$this->verify_request();

		$fields = array(
			'gccm_banner_position', 'gccm_banner_theme', 'gccm_primary_color', 'gccm_banner_title',
			'gccm_banner_description', 'gccm_accept_all_text', 'gccm_reject_all_text',
			'gccm_preferences_text', 'gccm_privacy_url', 'gccm_logo_url',
		);
		$this->save_fields( array_combine( $fields, $fields ) );

		wp_send_json_success( array( 'message' => __( 'Banner settings saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: export consent records as CSV.
	 */
	public function ajax_export_consents() {
		$this->verify_request();

		$consent = gccm()->get( 'consent' );
		$csv     = $consent ? $consent->export_csv( $this->post_text( 'date_from' ), $this->post_text( 'date_to' ) ) : '';

		if ( ! $csv ) {
			wp_send_json_error( array( 'message' => __( 'No records to export.', 'vikookie-cookie-consent-manager' ) ) );
		}

		wp_send_json_success( array( 'csv' => $csv ) );
	}

	/**
	 * AJAX: delete all consent logs.
	 */
	public function ajax_delete_consent_logs() {
		$this->verify_request();

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}gccm_consents" );
		wp_cache_delete( 'gccm_total_consents', 'gccm' );
		wp_cache_delete( 'gccm_consents_today', 'gccm' );

		wp_send_json_success( array( 'message' => __( 'All consent logs deleted.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: save compliance settings.
	 */
	public function ajax_save_compliance() {
		$this->verify_request();

		$this->save_fields(
			array(
				'consent_mode'       => 'gccm_default_consent_mode',
				'block_scripts'      => 'gccm_block_scripts',
				'ccpa_enabled'       => 'gccm_ccpa_enabled',
				'ccpa_link_text'     => 'gccm_ccpa_link_text',
				'policy_version'     => 'gccm_policy_version',
				'privacy_policy_url' => 'gccm_privacy_url',
				'retention_days'     => 'gccm_log_retention_days',
				'cookie_expiry_days' => 'gccm_consent_expiry_days',
			),
			array( 'block_scripts', 'ccpa_enabled' )
		);

		wp_send_json_success( array( 'message' => __( 'Compliance settings saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: save geo settings.
	 */
	public function ajax_save_geo() {
		$this->verify_request();

		$this->save_fields(
			array(
				'enable_geo'        => 'gccm_geo_enabled',
				'geo_fallback_mode' => 'gccm_geo_fallback_mode',
				'geo_eu_mode'       => 'gccm_geo_eu_mode',
				'geo_uk_mode'       => 'gccm_geo_uk_mode',
				'geo_us_ca_mode'    => 'gccm_geo_us_ca_mode',
				'geo_br_mode'       => 'gccm_geo_br_mode',
				'geo_default_mode'  => 'gccm_geo_default_mode',
			),
			array( 'enable_geo' )
		);

		wp_send_json_success( array( 'message' => __( 'Geo settings saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: save Google Consent Mode settings.
	 */
	public function ajax_save_gcm() {
		$this->verify_request();

		$map = array( 'enable_gcm' => 'gccm_gcm_v2_enabled' );
		foreach ( self::GCM_SIGNALS as $signal ) {
			$map[ 'gcm_default_' . $signal ] = 'gccm_gcm_default_' . $signal;
		}
		$this->save_fields( $map, array( 'enable_gcm' ) );

		wp_send_json_success( array( 'message' => __( 'Consent Mode settings saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: save general settings.
	 */
	public function ajax_save_general() {
		$this->verify_request();

		$this->save_fields(
			array(
				'plugin_enabled'      => 'gccm_plugin_enabled',
				'exclude_admins'      => 'gccm_exclude_admins',
				'excluded_pages'      => 'gccm_excluded_pages',
				'store_logs'          => 'gccm_store_logs',
				'store_ip_hash'       => 'gccm_store_ip_hash',
				'cache_geo'           => 'gccm_cache_geo',
				'geo_cache_hours'     => 'gccm_geo_cache_hours',
				'remove_on_uninstall' => 'gccm_remove_data_on_uninstall',
			),
			array( 'plugin_enabled', 'exclude_admins', 'store_logs', 'store_ip_hash', 'cache_geo', 'remove_on_uninstall' )
		);

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: delete a single consent record.
	 */
	public function ajax_delete_single_consent() {
		$this->verify_request();

		$uuid = $this->post_text( 'uuid' );
		if ( ! preg_match( '/^[0-9a-f\-]{36}$/', $uuid ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid UUID.', 'vikookie-cookie-consent-manager' ) ) );
		}

		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'gccm_consents', array( 'uuid' => $uuid ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_send_json_success( array( 'message' => __( 'Record deleted.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: save script category assignment.
	 */
	public function ajax_save_script_category() {
		$this->verify_request();

		$id       = absint( $this->post_text( 'script_id', '0' ) );
		$category = sanitize_key( $this->post_text( 'category' ) );

		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid script ID.', 'vikookie-cookie-consent-manager' ) ) );
		}
		if ( '' !== $category && ! array_key_exists( $category, Options::get_instance()->get_categories() ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown category.', 'vikookie-cookie-consent-manager' ) ) );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'gccm_detected_scripts',
			array( 'assigned_category' => '' === $category ? null : $category ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array( 'message' => __( 'Category saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: export all plugin settings as JSON.
	 */
	public function ajax_export_settings() {
		$this->verify_request();

		$settings = array();
		foreach ( array_keys( $this->get_setting_schema() ) as $option ) {
			$value = get_option( $option, null );
			if ( null !== $value ) {
				$settings[ $option ] = $value;
			}
		}

		$export = array(
			'plugin'      => 'vikookie-cookie-consent-manager',
			'version'     => GCCM_VERSION,
			'exported_at' => current_time( 'c' ),
			'settings'    => $settings,
		);

		wp_send_json_success( array( 'json' => wp_json_encode( $export, JSON_PRETTY_PRINT ) ) );
	}

	/**
	 * AJAX: import plugin settings from JSON.
	 */
	public function ajax_import_settings() {
		$this->verify_request();

		// Decode first, then sanitize each known value: sanitizing the raw JSON text would corrupt it.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified above; every value is sanitized by the schema below.
		$raw  = isset( $_POST['settings_json'] ) ? wp_unslash( $_POST['settings_json'] ) : '';
		$data = is_string( $raw ) && strlen( $raw ) <= 1048576 ? json_decode( $raw, true ) : null;

		if ( ! is_array( $data ) || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid settings file.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$schema   = $this->get_setting_schema();
		$imported = 0;
		foreach ( $data['settings'] as $option => $value ) {
			if ( ! is_string( $option ) || ! isset( $schema[ $option ] ) ) {
				continue; // Unknown keys are ignored.
			}
			update_option( $option, call_user_func( $schema[ $option ], $value ) );
			++$imported;
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: number of settings imported */
				_n( '%d setting imported.', '%d settings imported.', $imported, 'vikookie-cookie-consent-manager' ),
				$imported
			),
		) );
	}

	/**
	 * AJAX: delete all plugin data and restore the defaults.
	 */
	public function ajax_reset_plugin() {
		$this->verify_request();

		Installer::delete_all_data();
		Installer::activate();

		wp_send_json_success( array( 'message' => __( 'All plugin data was deleted and the default settings restored.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: add or update a single category.
	 */
	public function ajax_save_single_category() {
		$this->verify_request();

		$slug      = sanitize_key( $this->post_text( 'slug' ) );
		$name      = $this->post_text( 'name' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$desc      = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$default   = '' !== $this->post_text( 'default' ) && '0' !== $this->post_text( 'default' );
		$edit_slug = sanitize_key( $this->post_text( 'edit_slug' ) );

		if ( ! $slug || ! $name ) {
			wp_send_json_error( array( 'message' => __( 'Name and slug are required.', 'vikookie-cookie-consent-manager' ) ) );
		}

		// Prevent removing essential.
		if ( 'essential' === $edit_slug && 'essential' !== $slug ) {
			wp_send_json_error( array( 'message' => __( 'Cannot change the slug of the Essential category.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$categories = Options::get_instance()->get_categories();

		if ( $edit_slug && isset( $categories[ $edit_slug ] ) ) {
			unset( $categories[ $edit_slug ] );
		} elseif ( isset( $categories[ $slug ] ) ) {
			wp_send_json_error( array( 'message' => __( 'A category with this slug already exists.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$categories[ $slug ] = array(
			'name'        => $name,
			'description' => $desc,
			'default'     => $default,
			'required'    => ( 'essential' === $slug ),
		);

		update_option( 'gccm_categories', $categories );
		wp_send_json_success( array( 'message' => __( 'Category saved.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * AJAX: delete a category.
	 */
	public function ajax_delete_category() {
		$this->verify_request();

		$slug = sanitize_key( $this->post_text( 'slug' ) );

		if ( 'essential' === $slug ) {
			wp_send_json_error( array( 'message' => __( 'The Essential category cannot be deleted.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$categories = Options::get_instance()->get_categories();
		unset( $categories[ $slug ] );
		update_option( 'gccm_categories', $categories );

		wp_send_json_success( array( 'message' => __( 'Category deleted.', 'vikookie-cookie-consent-manager' ) ) );
	}

	/**
	 * Sanitize the Excluded Pages list: one URL path per line (or an array of paths).
	 *
	 * @param mixed $value Textarea string or array.
	 * @return string[]
	 */
	public function sanitize_excluded_pages( $value ) {
		$lines = is_array( $value ) ? $value : explode( "\n", (string) $value );
		$paths = array();
		foreach ( $lines as $line ) {
			$line = sanitize_text_field( (string) $line );
			if ( '' !== $line ) {
				$paths[] = $line;
			}
		}
		return array_values( array_unique( $paths ) );
	}

	/**
	 * Sanitize a slug-keyed categories array; Essential is always kept and required.
	 *
	 * @param mixed $value Categories array.
	 * @return array
	 */
	public function sanitize_categories( $value ) {
		$clean = array();
		foreach ( (array) $value as $slug => $cat ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || ! is_array( $cat ) ) {
				continue;
			}
			$clean[ $slug ] = array(
				'name'        => sanitize_text_field( (string) ( $cat['name'] ?? $slug ) ),
				'description' => sanitize_textarea_field( (string) ( $cat['description'] ?? '' ) ),
				'required'    => 'essential' === $slug,
				'default'     => 'essential' === $slug || ! empty( $cat['default'] ),
			);
		}
		if ( ! isset( $clean['essential'] ) ) {
			$clean = array(
				'essential' => array(
					'name'        => 'Essential',
					'description' => 'Required for the website to function and cannot be disabled.',
					'required'    => true,
					'default'     => true,
				),
			) + $clean;
		}
		return $clean;
	}
}
