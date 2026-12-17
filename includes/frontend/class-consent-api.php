<?php
/**
 * Frontend Consent API (JS bridge helpers)
 *
 * @package GlobalCookieConsentManager
 */

namespace GCCM\Frontend;

use GCCM\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Class Consent_Api
 *
 * Registers additional AJAX endpoints used by the banner JS and provides
 * the public PHP API for theme/plugin developers.
 */
class Consent_Api {

	/**
	 * Constructor – wire up hooks.
	 */
	public function __construct() {
		add_action( 'wp_ajax_gccm_get_config', [ $this, 'ajax_get_config' ] );
		add_action( 'wp_ajax_nopriv_gccm_get_config', [ $this, 'ajax_get_config' ] );
	}

	/**
	 * Return banner configuration as JSON (used by SPAs / cached pages).
	 */
	public function ajax_get_config() {
		check_ajax_referer( 'gccm_nonce', 'nonce' );

		$opts = Options::get_instance();
		$geo  = gccm()->get( 'geo' );

		wp_send_json_success( [
			'banner'     => $opts->get_banner_config(),
			'categories' => $opts->get_categories(),
			'mode'       => $geo ? $geo->resolve_mode() : $opts->get( 'default_consent_mode', 'gdpr' ),
			'version'    => GCCM_VERSION,
		] );
	}

	/**
	 * Public helper: check whether a category has consent on the server side
	 * (useful for server-side rendering decisions).
	 *
	 * @param string $category  Category slug.
	 * @param string $uuid      Consent UUID from cookie.
	 * @return bool
	 */
	public static function has_consent( string $category, string $uuid = '' ): bool {
		if ( ! $uuid ) {
			$uuid = sanitize_text_field( wp_unslash( $_COOKIE['gccm_uuid'] ?? '' ) );
		}

		if ( ! $uuid || ! preg_match( '/^[0-9a-f\-]{36}$/', $uuid ) ) {
			return false;
		}

		global $wpdb;
		$cache_key = 'gccm_consent_' . md5( $uuid );
		$row       = wp_cache_get( $cache_key );
		if ( false === $row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$row = $wpdb->get_row( $wpdb->prepare(
				"SELECT categories_accepted FROM {$wpdb->prefix}gccm_consents WHERE uuid = %s ORDER BY created_at DESC LIMIT 1",
				$uuid
			) );
			wp_cache_set( $cache_key, $row, '', 300 );
		}

		if ( ! $row ) {
			return false;
		}

		$accepted = json_decode( $row->categories_accepted, true );
		return is_array( $accepted ) && in_array( $category, $accepted, true );
	}
}
