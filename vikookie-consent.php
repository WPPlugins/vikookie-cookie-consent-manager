<?php
/**
 * Plugin Name: Vikookie – Cookie Consent Manager
 * Description: A comprehensive, production-ready cookie consent manager that helps your website comply with GDPR, CCPA, UK GDPR, LGPD, PIPEDA, and other global privacy regulations. Includes script blocking, geo-targeting, Google Consent Mode v2, cookie scanning, and a full admin dashboard.
 * Version:     1.0.3
 * Author:      Shubham
 * Author URI:  https://vikral.netlify.app/
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: vikookie-cookie-consent-manager
 * Domain Path: /languages
 * Requires at least: 5.9
 * Requires PHP:      7.4
 *
 * @package GlobalCookieConsentManager
 *
 * DISCLAIMER: This plugin provides tools to help website owners manage cookie consent.
 * It does not constitute legal advice and does not guarantee regulatory compliance.
 * Site owners are responsible for configuring the plugin according to their own
 * legal requirements and consulting qualified legal counsel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'GCCM_VERSION', '1.0.3' );
define( 'GCCM_DB_VERSION', '1.0.2' );
define( 'GCCM_PLUGIN_FILE', __FILE__ );
define( 'GCCM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GCCM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GCCM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'GCCM_MIN_PHP', '7.4' );
define( 'GCCM_MIN_WP', '5.9' );

/**
 * Check minimum requirements before loading.
 */
function gccm_check_requirements() {
	if ( version_compare( PHP_VERSION, GCCM_MIN_PHP, '<' ) ) {
		add_action( 'admin_notices', 'gccm_php_version_notice' );
		return false;
	}
	if ( version_compare( get_bloginfo( 'version' ), GCCM_MIN_WP, '<' ) ) {
		add_action( 'admin_notices', 'gccm_wp_version_notice' );
		return false;
	}
	return true;
}

function gccm_php_version_notice() {
	echo '<div class="notice notice-error"><p>' .
		esc_html( sprintf(
			/* translators: %s: minimum PHP version */
			__( 'Vikookie – Cookie Consent Manager requires PHP %s or higher.', 'vikookie-cookie-consent-manager' ),
			GCCM_MIN_PHP
		) ) .
		'</p></div>';
}

function gccm_wp_version_notice() {
	echo '<div class="notice notice-error"><p>' .
		esc_html( sprintf(
			/* translators: %s: minimum WP version */
			__( 'Vikookie – Cookie Consent Manager requires WordPress %s or higher.', 'vikookie-cookie-consent-manager' ),
			GCCM_MIN_WP
		) ) .
		'</p></div>';
}

if ( ! gccm_check_requirements() ) {
	return;
}

/**
 * Autoloader.
 */
spl_autoload_register( function( $class ) {
	$prefix = 'GCCM\\';
	$len    = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}
	$relative = substr( $class, $len );
	$file = GCCM_PLUGIN_DIR . 'includes/' . str_replace( '\\', '/', strtolower( str_replace( '_', '-', $relative ) ) ) . '.php';
	// Try with class- prefix.
	if ( ! file_exists( $file ) ) {
		$parts    = explode( '/', str_replace( '\\', '/', $relative ) );
		$filename = 'class-' . strtolower( str_replace( '_', '-', array_pop( $parts ) ) ) . '.php';
		$file     = GCCM_PLUGIN_DIR . 'includes/' . ( $parts ? implode( '/', array_map( 'strtolower', $parts ) ) . '/' : '' ) . $filename;
	}
	if ( file_exists( $file ) ) {
		require $file;
	}
} );

/**
 * Main plugin instance.
 *
 * @return GCCM\Core\Plugin
 */
function gccm() {
	return GCCM\Core\Plugin::instance();
}

// Activation / deactivation hooks. Uninstall cleanup lives in uninstall.php.
register_activation_hook( __FILE__, array( 'GCCM\Core\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GCCM\Core\Installer', 'deactivate' ) );

// Boot the plugin.
add_action( 'plugins_loaded', 'gccm', 0 );
