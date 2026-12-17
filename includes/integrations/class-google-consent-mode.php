<?php
/**
 * Google Consent Mode v2 integration.
 *
 * Implements the full GCM v2 signal set and integrates with GTM.
 *
 * @package GlobalCookieConsentManager\Integrations
 */

namespace GCCM\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Google_Consent_Mode
 */
class Google_Consent_Mode {

	/**
	 * GCM v2 signal keys.
	 *
	 * @var array
	 */
	const SIGNALS = array(
		'ad_storage',
		'analytics_storage',
		'ad_user_data',
		'ad_personalization',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! (bool) get_option( 'gccm_gcm_v2_enabled', true ) ) {
			return;
		}
		// The default 'denied' signals are injected by Banner::inject_inline_config.
		// Here we expose additional admin helpers and REST endpoints.
		add_filter( 'gccm_js_config_extra', array( $this, 'add_gcm_js_config' ) );
	}

	/**
	 * Add GCM-specific keys to the JS config.
	 *
	 * @param array $config Existing config.
	 * @return array
	 */
	public function add_gcm_js_config( $config ) {
		$config['gcmSignals']    = self::SIGNALS;
		$config['gcmCategoryMap'] = $this->get_category_to_signal_map();
		return $config;
	}

	/**
	 * Map consent categories to GCM v2 signal names.
	 *
	 * Site owners may override via the 'gccm_gcm_category_map' filter.
	 *
	 * @return array category_id → signal[].
	 */
	public function get_category_to_signal_map() {
		$default = array(
			'analytics' => array( 'analytics_storage' ),
			'marketing' => array( 'ad_storage', 'ad_user_data', 'ad_personalization' ),
		);

		/**
		 * Filters the mapping of consent categories to GCM v2 signal names.
		 *
		 * @since 1.0.0
		 * @param array $default Default map.
		 */
		return apply_filters( 'gccm_gcm_category_map', $default );
	}

	/**
	 * Build a GCM update payload from an array of accepted categories.
	 * This is called by the REST API when generating server-side GCM updates.
	 *
	 * @param array $accepted_categories Category IDs the visitor accepted.
	 * @return array Keyed by GCM signal name, value 'granted' or 'denied'.
	 */
	public function build_signal_payload( array $accepted_categories ) {
		$map     = $this->get_category_to_signal_map();
		$payload = array_fill_keys( self::SIGNALS, 'denied' );

		foreach ( $accepted_categories as $cat ) {
			if ( isset( $map[ $cat ] ) ) {
				foreach ( $map[ $cat ] as $signal ) {
					if ( isset( $payload[ $signal ] ) ) {
						$payload[ $signal ] = 'granted';
					}
				}
			}
		}

		return $payload;
	}
}
