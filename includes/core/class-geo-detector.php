<?php
/**
 * Geo Detector – resolves visitor country for consent-mode selection.
 * Falls back to strict (GDPR) mode if detection fails.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Geo_Detector
 */
class Geo_Detector {

	/**
	 * Every consent mode the plugin understands.
	 *
	 * @var string[]
	 */
	const MODES = array(
		'gdpr', 'uk_gdpr', 'ccpa', 'lgpd', 'pipeda', 'appi', 'pdpa_sg', 'pdpa_th',
		'popia', 'au_privacy', 'nz_privacy', 'info_only',
	);

	/** @var string|null Resolved country code. */
	private $country_code = null;

	/** @var bool Has lookup been attempted. */
	private $resolved = false;

	/**
	 * Whether the site owner enabled geolocation (off by default).
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) get_option( 'gccm_geo_enabled', false );
	}

	/**
	 * Get the visitor's ISO-3166-1 alpha-2 country code.
	 *
	 * Returns null without looking anything up when geolocation is disabled.
	 * Otherwise tries (in order):
	 *  1. Cached value for this request.
	 *  2. CF-IPCountry header (Cloudflare).
	 *  3. X-Country-Code header (some WAFs / CDNs).
	 *  4. Cached ip-api.com result (transient).
	 *  5. ip-api.com free geo lookup.
	 *
	 * @return string|null Two-letter country code or null.
	 */
	public function get_country_code() {
		if ( $this->resolved ) {
			return $this->country_code;
		}

		$this->resolved = true;

		if ( ! $this->is_enabled() ) {
			return null;
		}

		// 1. Cloudflare header.
		if ( isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
			$cc = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $cc ) ) {
				$this->country_code = $cc;
				return $this->country_code;
			}
		}

		// 2. Generic CDN header.
		if ( isset( $_SERVER['HTTP_X_COUNTRY_CODE'] ) ) {
			$cc = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_COUNTRY_CODE'] ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $cc ) ) {
				$this->country_code = $cc;
				return $this->country_code;
			}
		}

		$ip = $this->get_client_ip();
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}

		// 3. Cached API response (transient keyed by hashed IP).
		$use_cache = (bool) get_option( 'gccm_cache_geo', true );
		$cache_key = 'gccm_geo_' . md5( $ip );
		if ( $use_cache ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached ) {
				$this->country_code = $cached ? $cached : null;
				return $this->country_code;
			}
		}

		// 4. Remote lookup.
		$cc = $this->remote_lookup( $ip );
		if ( $use_cache ) {
			$hours = min( 168, max( 1, (int) get_option( 'gccm_geo_cache_hours', 24 ) ) );
			set_transient( $cache_key, $cc ? $cc : '', $hours * HOUR_IN_SECONDS );
		}
		$this->country_code = $cc;
		return $this->country_code;
	}

	/**
	 * Consent mode for the current visitor.
	 *
	 * Geolocation off: the Compliance page's default mode ("hybrid" needs geolocation, so it means GDPR).
	 * Geolocation on: the Geo Rules page's region rules, or its fallback mode when the country is unknown.
	 *
	 * @return string Consent mode slug.
	 */
	public function resolve_mode() {
		if ( ! $this->is_enabled() ) {
			return $this->valid_mode( get_option( 'gccm_default_consent_mode', 'gdpr' ), 'gdpr' );
		}
		return $this->get_consent_mode_for_country( $this->get_country_code() );
	}

	/**
	 * Map a country code to the appropriate consent mode.
	 *
	 * @param string|null $cc Country code.
	 * @return string Consent mode slug.
	 */
	public function get_consent_mode_for_country( $cc ) {
		if ( null === $cc ) {
			// Geo failed → fall back to strict mode.
			return $this->valid_mode( get_option( 'gccm_geo_fallback_mode', 'gdpr' ), 'gdpr' );
		}

		$cc = strtoupper( $cc );

		// EU member states.
		$eu_countries = array(
			'AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR',
			'DE','GR','HU','IE','IT','LV','LT','LU','MT','NL',
			'PL','PT','RO','SK','SI','ES','SE',
		);

		// EEA additions.
		$eea_countries = array_merge( $eu_countries, array( 'IS', 'LI', 'NO' ) );

		if ( in_array( $cc, $eea_countries, true ) ) {
			return $this->valid_mode( get_option( 'gccm_geo_eu_mode', 'gdpr' ), 'gdpr' );
		}

		$region_options = array(
			'GB' => array( 'gccm_geo_uk_mode', 'uk_gdpr' ),
			'BR' => array( 'gccm_geo_br_mode', 'lgpd' ),
			// Headers and ip-api's countryCode field only identify the US, not the state,
			// so the "California (US)" rule applies to all US visitors.
			'US' => array( 'gccm_geo_us_ca_mode', 'ccpa' ),
		);
		if ( isset( $region_options[ $cc ] ) ) {
			list( $option, $default ) = $region_options[ $cc ];
			return $this->valid_mode( get_option( $option, $default ), $default );
		}

		$fixed = array(
			'CA' => 'pipeda',
			'JP' => 'appi',
			'SG' => 'pdpa_sg',
			'TH' => 'pdpa_th',
			'ZA' => 'popia',
			'AU' => 'au_privacy',
			'NZ' => 'nz_privacy',
		);
		if ( isset( $fixed[ $cc ] ) ) {
			return $fixed[ $cc ];
		}

		return $this->valid_mode( get_option( 'gccm_geo_default_mode', 'gdpr' ), 'gdpr' );
	}

	/**
	 * Return $mode if it is a known consent mode, else $fallback.
	 *
	 * @param mixed  $mode     Stored mode.
	 * @param string $fallback Mode to use when $mode is unknown.
	 * @return string
	 */
	private function valid_mode( $mode, $fallback ) {
		$mode = sanitize_key( (string) $mode );
		return in_array( $mode, self::MODES, true ) ? $mode : $fallback;
	}

	/**
	 * Attempt a remote geo-IP lookup via ip-api.com (free tier, no key needed).
	 *
	 * The free tier is only served over plain HTTP; the readme's External Services
	 * section documents this and what is sent.
	 *
	 * @param string $ip IP address.
	 * @return string|null Two-letter country code or null on failure.
	 */
	private function remote_lookup( $ip ) {
		$url      = 'http://ip-api.com/json/' . rawurlencode( $ip ) . '?fields=countryCode&lang=en';
		$response = wp_safe_remote_get( $url, array(
			'timeout'    => 3,
			'user-agent' => 'VikookieConsent/' . GCCM_VERSION,
		) );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $data['countryCode'] ) && preg_match( '/^[A-Z]{2}$/', strtoupper( $data['countryCode'] ) ) ) {
			return strtoupper( $data['countryCode'] );
		}

		return null;
	}

	/**
	 * Get the client IP.
	 *
	 * Uses REMOTE_ADDR unless the site owner opts in to proxy headers with the
	 * 'gccm_trusted_ip_headers' filter, because those headers can be set by anyone.
	 *
	 * @return string
	 */
	private function get_client_ip() {
		/**
		 * Filters the $_SERVER keys checked (in order) for the visitor IP.
		 * Add e.g. 'HTTP_CF_CONNECTING_IP' only when the site is behind that proxy.
		 *
		 * @since 1.0.1
		 * @param string[] $headers Server keys.
		 */
		$headers = (array) apply_filters( 'gccm_trusted_ip_headers', array( 'REMOTE_ADDR' ) );

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
				$ip  = trim( $ips[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '0.0.0.0';
	}
}
