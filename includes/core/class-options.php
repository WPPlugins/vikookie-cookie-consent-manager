<?php
/**
 * Centralised options helper with caching.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Options
 */
class Options {

	/** @var Options|null Singleton instance. */
	private static $instance = null;

	/** @var array In-memory cache. */
	private $cache = array();

	/**
	 * Get singleton instance.
	 *
	 * @return Options
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor – hook into option changes to bust cache.
	 */
	public function __construct() {
		add_action( 'updated_option', array( $this, 'bust_cache' ), 10, 1 );
		add_action( 'added_option',   array( $this, 'bust_cache' ), 10, 1 );
	}

	/**
	 * Get an option value, with in-memory caching.
	 *
	 * @param string $key     Option key (without 'gccm_' prefix).
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get( $key, $default = false ) {
		$option_name = 'gccm_' . $key;

		if ( ! array_key_exists( $option_name, $this->cache ) ) {
			$this->cache[ $option_name ] = get_option( $option_name, $default );
		}

		return $this->cache[ $option_name ];
	}

	/**
	 * Update an option value.
	 *
	 * @param string $key   Option key (without 'gccm_' prefix).
	 * @param mixed  $value New value.
	 * @return bool
	 */
	public function set( $key, $value ) {
		$option_name = 'gccm_' . $key;
		$result      = update_option( $option_name, $value );
		unset( $this->cache[ $option_name ] );
		return $result;
	}

	/**
	 * Bust specific key from cache when option is updated.
	 *
	 * @param string $option_name Full option name.
	 */
	public function bust_cache( $option_name ) {
		unset( $this->cache[ $option_name ] );
	}

	/**
	 * Get categories as slug-keyed associative array.
	 * Handles both the legacy numeric-indexed format and the keyed format.
	 *
	 * @return array
	 */
	public function get_categories() {
		$raw = get_option( 'gccm_categories', array() );
		if ( empty( $raw ) || ! is_array( $raw ) ) {
			return array();
		}

		// Already slug-keyed (string keys = non-sequential numeric check).
		if ( ! isset( $raw[0] ) ) {
			return $raw;
		}

		// Legacy numeric array – convert to slug-keyed.
		$keyed = array();
		foreach ( $raw as $cat ) {
			if ( isset( $cat['id'] ) ) {
				$slug           = $cat['id'];
				$keyed[ $slug ] = array(
					'name'        => $cat['name']        ?? $slug,
					'description' => $cat['description'] ?? '',
					'required'    => ! empty( $cat['required'] ),
					'default'     => ! empty( $cat['enabled'] ),
				);
			}
		}
		return $keyed;
	}

	/**
	 * Get all banner-related settings as a structured array.
	 *
	 * @return array
	 */
	public function get_banner_config() {
		return array(
			'position'         => $this->get( 'banner_position', 'bottom_bar' ),
			'theme'            => $this->get( 'banner_theme', 'light' ),
			'primary_color'    => $this->get( 'primary_color', '#2563eb' ),
			'title'            => $this->get( 'banner_title', '' ),
			'description'      => $this->get( 'banner_description', '' ),
			'accept_all_text'  => $this->get( 'accept_all_text', __( 'Accept All', 'vikookie-cookie-consent-manager' ) ),
			'reject_all_text'  => $this->get( 'reject_all_text', __( 'Reject All', 'vikookie-cookie-consent-manager' ) ),
			'preferences_text' => $this->get( 'preferences_text', __( 'Manage Preferences', 'vikookie-cookie-consent-manager' ) ),
			'logo_url'         => $this->get( 'logo_url', '' ),
			'privacy_url'      => $this->get( 'privacy_url', get_privacy_policy_url() ),
			'show_powered_by'  => (bool) $this->get( 'show_powered_by', false ),
		);
	}

	/**
	 * Get consent-mode / geo config.
	 *
	 * @return array
	 */
	public function get_consent_config() {
		return array(
			'mode'               => $this->get( 'default_consent_mode', 'gdpr' ),
			'block_scripts'      => (bool) $this->get( 'block_scripts', true ),
			'ccpa_enabled'       => (bool) $this->get( 'ccpa_enabled', false ),
			'ccpa_link_text'     => $this->get( 'ccpa_link_text', __( 'Do Not Sell or Share My Personal Information', 'vikookie-cookie-consent-manager' ) ),
			'policy_version'     => $this->get( 'policy_version', '1.0' ),
			'privacy_policy_url' => $this->get( 'privacy_url', get_privacy_policy_url() ),
			'retention_days'     => (int) $this->get( 'log_retention_days', 365 ),
			'cookie_expiry_days' => (int) $this->get( 'consent_expiry_days', 180 ),
		);
	}
}
