<?php
/**
 * Main Plugin bootstrap class.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Loaded components.
	 *
	 * @var array
	 */
	private $components = array();

	/**
	 * Get or create instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Initialise all components.
	 */
	private function init() {
		$this->load_textdomain();
		$this->load_core();

		if ( is_admin() ) {
			$this->load_admin();
		} else {
			$this->load_frontend();
		}

		$this->load_integrations();
		$this->register_rest_api();
		$this->register_cron();
		$this->register_cli();

		/**
		 * Fires after the plugin has fully initialised.
		 *
		 * @since 1.0.0
		 */
		do_action( 'gccm_init', $this );
	}

	/**
	 * Load plugin text domain.
	 *
	 * WordPress automatically loads translations for plugins hosted on WordPress.org
	 * since version 4.6, so no manual call is needed here.
	 */
	private function load_textdomain() {
		// Intentionally empty: WordPress 4.6+ auto-loads translations from
		// WordPress.org language packs when the plugin slug matches the text domain.
	}

	/**
	 * Load core services.
	 */
	private function load_core() {
		\GCCM\Core\Installer::maybe_upgrade();

		$this->components['options']   = \GCCM\Core\Options::get_instance();
		$this->components['geo']       = new \GCCM\Core\Geo_Detector();
		$this->components['consent']   = new \GCCM\Core\Consent_Manager();
		$this->components['audit']     = new \GCCM\Core\Audit_Logger();
	}

	/**
	 * Load admin components.
	 */
	private function load_admin() {
		$this->components['admin_menu']     = new \GCCM\Admin\Menu();
		$this->components['admin_settings'] = new \GCCM\Admin\Settings();
	}

	/**
	 * Load frontend components.
	 */
	private function load_frontend() {
		$this->components['frontend_banner'] = new \GCCM\Frontend\Banner();
		$this->components['script_blocker']  = new \GCCM\Frontend\Script_Blocker();
	}

	/**
	 * Load integration modules.
	 */
	private function load_integrations() {
		// Consent_Api registers admin-ajax handlers, and admin-ajax requests run with is_admin() true,
		// so it is loaded for every request rather than only on the frontend.
		$this->components['consent_api'] = new \GCCM\Frontend\Consent_Api();
		$this->components['gcm_v2']      = new \GCCM\Integrations\Google_Consent_Mode();
		$this->components['scanner']     = new \GCCM\Scanner\Cookie_Scanner();
	}

	/**
	 * Register REST API endpoints.
	 */
	private function register_rest_api() {
		$this->components['rest'] = new \GCCM\Api\Rest_Controller();
	}

	/**
	 * Register WP-Cron events.
	 */
	private function register_cron() {
		new \GCCM\Core\Cron_Manager();
	}

	/**
	 * Register WP-CLI commands.
	 */
	private function register_cli() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			// The file name does not follow the autoloader's class-name convention.
			require_once GCCM_PLUGIN_DIR . 'includes/core/class-wp-cli.php';
			\WP_CLI::add_command( 'gccm', '\GCCM\Core\WP_CLI_Commands' );
		}
	}

	/**
	 * Get a loaded component.
	 *
	 * @param string $key Component key.
	 * @return mixed|null
	 */
	public function get( $key ) {
		return isset( $this->components[ $key ] ) ? $this->components[ $key ] : null;
	}
}
