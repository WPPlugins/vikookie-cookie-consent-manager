<?php
/**
 * Cookie Scanner – crawls pages via HTTP, detects cookies and third-party scripts.
 * Never runs on frontend page requests.
 *
 * @package GlobalCookieConsentManager\Scanner
 */

namespace GCCM\Scanner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cookie_Scanner
 */
class Cookie_Scanner {

	/**
	 * Database of well-known cookies and their categories.
	 *
	 * @var array cookie_name_pattern => category
	 */
	private $known_cookies = array(
		// Essential.
		'PHPSESSID'              => 'essential',
		'wordpress_logged_in_'   => 'essential',
		'wordpress_sec_'         => 'essential',
		'wp-settings-'           => 'essential',
		'XSRF-TOKEN'             => 'essential',
		'_csrf'                  => 'essential',

		// Analytics.
		'_ga'                    => 'analytics',
		'_gid'                   => 'analytics',
		'_gat'                   => 'analytics',
		'_gtag'                  => 'analytics',
		'_hjSessionUser'         => 'analytics',
		'_hjSession'             => 'analytics',
		'_hjid'                  => 'analytics',
		'MUID'                   => 'analytics', // Microsoft Clarity
		'_clsk'                  => 'analytics', // Clarity
		'_clck'                  => 'analytics', // Clarity

		// Marketing.
		'_fbp'                   => 'marketing',
		'_fbc'                   => 'marketing',
		'fr'                     => 'marketing', // Facebook
		'IDE'                    => 'marketing', // Google Ads
		'NID'                    => 'marketing', // Google
		'DSID'                   => 'marketing', // DoubleClick
		'__utmz'                 => 'marketing',
		'__utma'                 => 'marketing',
		'_ttp'                   => 'marketing', // TikTok
		'_pin_unauth'            => 'marketing', // Pinterest
		'AnalyticsSyncHistory'   => 'marketing', // LinkedIn
		'UserMatchHistory'       => 'marketing', // LinkedIn
		'bcookie'                => 'marketing', // LinkedIn
		'bscookie'               => 'marketing', // LinkedIn
		'lidc'                   => 'marketing', // LinkedIn

		// Functional.
		'language'               => 'functional',
		'locale'                 => 'functional',
		'viewed_cookie_policy'   => 'functional',
	);

	/**
	 * Constructor – hook ajax actions for admin manual scans.
	 */
	public function __construct() {
		add_action( 'wp_ajax_gccm_run_scan', array( $this, 'ajax_run_scan' ) );
	}

	/**
	 * AJAX handler – run a manual scan.
	 */
	public function ajax_run_scan() {
		check_ajax_referer( 'gccm_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'vikookie-cookie-consent-manager' ) ) );
		}

		$url     = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : home_url( '/' );
		$allowed = $this->validate_scan_url( $url );

		if ( is_wp_error( $allowed ) ) {
			wp_send_json_error( array( 'message' => $allowed->get_error_message() ) );
		}

		$results = $this->run_scan( $url );

		if ( false === $results ) {
			wp_send_json_error( array( 'message' => __( 'Scan failed. Please try again.', 'vikookie-cookie-consent-manager' ) ) );
		}

		wp_send_json_success( array(
			'cookies' => count( $results['cookies'] ),
			'scripts' => count( $results['scripts'] ),
		) );
	}

	/**
	 * Validate that a scan URL is safe to request (SSRF protection).
	 * Only allows URLs on the same site.
	 *
	 * @param string $url URL to validate.
	 * @return true|\WP_Error
	 */
	private function validate_scan_url( $url ) {
		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			return new \WP_Error( 'invalid_url', __( 'Invalid URL.', 'vikookie-cookie-consent-manager' ) );
		}

		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$req_host  = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! $req_host ) {
			return new \WP_Error( 'invalid_url', __( 'Could not parse URL host.', 'vikookie-cookie-consent-manager' ) );
		}

		// Block private/loopback IPs.
		$ip = gethostbyname( $req_host );
		if ( $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
				return new \WP_Error( 'ssrf_blocked', __( 'Scanning private or reserved IP addresses is not allowed.', 'vikookie-cookie-consent-manager' ) );
			}
		}

		// Restrict to same host as the WordPress site.
		$req_host  = strtolower( $req_host );
		$site_host = strtolower( $site_host );
		if ( $req_host !== $site_host && substr( $req_host, -( strlen( $site_host ) + 1 ) ) !== '.' . $site_host ) {
			return new \WP_Error(
				'ssrf_blocked',
				sprintf(
					/* translators: %s: allowed site host */
					__( 'You can only scan URLs on your own site (%s).', 'vikookie-cookie-consent-manager' ),
					$site_host
				)
			);
		}

		return true;
	}

	/**
	 * Run a scan of the given URL.
	 *
	 * @param string $url URL to scan.
	 * @return array|false Results array or false on failure.
	 */
	public function run_scan( $url ) {
		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			return false;
		}

		// Use wp_remote_get to fetch the page HTML.
		$response = wp_remote_get( $url, array(
			'timeout'    => 15,
			'user-agent' => 'VikookieConsent-Scanner/' . GCCM_VERSION . ' (WordPress; ' . home_url() . ')',
			'cookies'    => array(),
		) );

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body    = wp_remote_retrieve_body( $response );
		$headers = wp_remote_retrieve_headers( $response );

		$cookies = $this->extract_cookies_from_headers( $headers, $url );
		$scripts = $this->extract_scripts_from_html( $body, $url );

		$this->store_results( $url, $cookies, $scripts );
		$this->detect_and_store_scripts( $scripts );

		return compact( 'cookies', 'scripts' );
	}

	/**
	 * Extract Set-Cookie headers from the HTTP response.
	 *
	 * @param \Requests_Utility_CaseInsensitiveDictionary|array $headers Response headers.
	 * @param string                                            $url     Scanned URL.
	 * @return array
	 */
	private function extract_cookies_from_headers( $headers, $url ) {
		$cookies     = array();
		$set_cookie  = array();

		// The headers object is case-insensitive and array-accessible. Its getAll() returns
		// every header, not one, so read the key directly. Several Set-Cookie headers
		// come back as an array, a single one as a string.
		if ( ( is_array( $headers ) || $headers instanceof \ArrayAccess ) && isset( $headers['set-cookie'] ) ) {
			$set_cookie = (array) $headers['set-cookie'];
		}

		foreach ( $set_cookie as $raw ) {
			if ( ! is_string( $raw ) ) {
				continue;
			}
			$parts       = explode( ';', $raw );
			$name_value  = explode( '=', array_shift( $parts ), 2 );
			$name        = trim( $name_value[0] );
			$duration    = '';
			$path_val    = '/';
			$domain_val  = wp_parse_url( $url, PHP_URL_HOST );

			foreach ( $parts as $attr ) {
				$attr = trim( $attr );
				if ( stripos( $attr, 'max-age=' ) === 0 ) {
					$seconds  = (int) substr( $attr, 8 );
					$duration = $this->format_duration( $seconds );
				} elseif ( stripos( $attr, 'expires=' ) === 0 ) {
					$exp_time = strtotime( substr( $attr, 8 ) );
					if ( $exp_time ) {
						$duration = $this->format_duration( $exp_time - time() );
					}
				} elseif ( stripos( $attr, 'path=' ) === 0 ) {
					$path_val = substr( $attr, 5 );
				} elseif ( stripos( $attr, 'domain=' ) === 0 ) {
					$domain_val = substr( $attr, 7 );
				}
			}

			if ( $name ) {
				$cookies[] = array(
					'name'        => sanitize_text_field( $name ),
					'domain'      => sanitize_text_field( $domain_val ),
					'path'        => sanitize_text_field( $path_val ),
					'duration'    => sanitize_text_field( $duration ),
					'category'    => $this->classify_cookie( $name ),
					'third_party' => $this->is_third_party( $domain_val ),
				);
			}
		}

		return $cookies;
	}

	/**
	 * Parse script src attributes from HTML.
	 *
	 * @param string $html Page HTML.
	 * @param string $url  Page URL (for third-party detection).
	 * @return array
	 */
	private function extract_scripts_from_html( $html, $url ) {
		if ( ! $html ) {
			return array();
		}

		$scripts = array();
		$pattern = '/<script[^>]+\bsrc=["\']([^"\']+)["\'][^>]*>/i';

		if ( preg_match_all( $pattern, $html, $matches ) ) {
			foreach ( $matches[1] as $src ) {
				$src       = sanitize_url( $src );
				$is_third  = $this->is_third_party( wp_parse_url( $src, PHP_URL_HOST ) );
				$scripts[] = array(
					'src'         => $src,
					'third_party' => $is_third,
					'category'    => $this->classify_script( $src ),
				);
			}
		}

		return array_unique( $scripts, SORT_REGULAR );
	}

	/**
	 * Persist scan summary to the database.
	 */
	private function store_results( $url, array $cookies, array $scripts ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'gccm_scans',
			array(
				'url'           => esc_url_raw( $url ),
				'cookies_found' => count( $cookies ),
				'scripts_found' => count( $scripts ),
				'status'        => 'success',
				'scanned_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%d', '%s', '%s' )
		);
		update_option( 'gccm_last_scan', current_time( 'mysql' ) );
	}

	/**
	 * Store newly detected third-party scripts.
	 */
	private function detect_and_store_scripts( array $scripts ) {
		global $wpdb;
		foreach ( $scripts as $script ) {
			if ( empty( $script['src'] ) ) continue;
			$domain = wp_parse_url( $script['src'], PHP_URL_HOST ) ?: '';
			$name   = basename( wp_parse_url( $script['src'], PHP_URL_PATH ) ?: '' ) ?: $domain;
			$wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				"INSERT INTO {$wpdb->prefix}gccm_detected_scripts
					(name, domain, type, detected_category, first_seen)
				VALUES (%s, %s, %s, %s, %s)
				ON DUPLICATE KEY UPDATE detected_category = VALUES(detected_category)",
				sanitize_text_field( $name ),
				sanitize_text_field( $domain ),
				'script',
				sanitize_key( $script['category'] ?? 'unknown' ),
				current_time( 'mysql' )
			) );
		}
	}

	/**
	 * Classify a cookie name against the known cookie list.
	 *
	 * @param string $name Cookie name.
	 * @return string Category slug.
	 */
	public function classify_cookie( $name ) {
		foreach ( $this->known_cookies as $pattern => $category ) {
			if ( strpos( $name, $pattern ) === 0 || $name === $pattern ) {
				return $category;
			}
		}
		return 'unknown';
	}

	/**
	 * Classify a script URL.
	 *
	 * @param string $src Script src.
	 * @return string Category slug.
	 */
	private function classify_script( $src ) {
		foreach ( \GCCM\Frontend\Script_Blocker::get_known_scripts( $src ) as $pattern => $cat ) {
			if ( false !== strpos( $src, $pattern ) ) {
				return $cat;
			}
		}
		return 'unknown';
	}

	/**
	 * Determine whether a domain is third-party relative to the site.
	 *
	 * @param string $domain Domain to check.
	 * @return bool
	 */
	private function is_third_party( $domain ) {
		if ( ! $domain ) {
			return false;
		}
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$domain    = ltrim( strtolower( $domain ), '.' );
		$site_host = strtolower( $site_host );

		return $domain !== $site_host && substr( $domain, -( strlen( $site_host ) + 1 ) ) !== '.' . $site_host;
	}

	/**
	 * Format a duration in seconds into a human-readable string.
	 *
	 * @param int $seconds Duration in seconds.
	 * @return string
	 */
	private function format_duration( $seconds ) {
		if ( $seconds <= 0 ) {
			return __( 'Session', 'vikookie-cookie-consent-manager' );
		}
		if ( $seconds < DAY_IN_SECONDS ) {
			return sprintf(
				/* translators: %d: number of hours */
				_n( '%d hour', '%d hours', round( $seconds / HOUR_IN_SECONDS ), 'vikookie-cookie-consent-manager' ),
				round( $seconds / HOUR_IN_SECONDS )
			);
		}
		if ( $seconds < YEAR_IN_SECONDS ) {
			return sprintf(
				/* translators: %d: number of days */
				_n( '%d day', '%d days', round( $seconds / DAY_IN_SECONDS ), 'vikookie-cookie-consent-manager' ),
				round( $seconds / DAY_IN_SECONDS )
			);
		}
		return sprintf(
			/* translators: %d: number of years */
			_n( '%d year', '%d years', round( $seconds / YEAR_IN_SECONDS ), 'vikookie-cookie-consent-manager' ),
			round( $seconds / YEAR_IN_SECONDS )
		);
	}
}
