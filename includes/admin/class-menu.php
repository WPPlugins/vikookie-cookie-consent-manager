<?php
/**
 * Admin Menu – registers the top-level menu and all submenus.
 *
 * @package GlobalCookieConsentManager\Admin
 */

namespace GCCM\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Menu
 */
class Menu {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu',    array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'install_error_notice' ) );
	}

	/**
	 * Explain a failed table install, on the Plugins screen and the plugin's own screens only.
	 */
	public function install_error_notice() {
		$errors = get_option( 'gccm_install_error' );
		if ( ! $errors || ! is_array( $errors ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ( 'plugins' !== $screen->id && false === strpos( $screen->id, 'gccm' ) ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html(
			sprintf(
				/* translators: %s: comma-separated list of database table names */
				__( 'Vikookie – Cookie Consent Manager could not create these database tables: %s. Consent logging and the cookie scanner will not work until they exist. The plugin retries automatically; you can also deactivate and reactivate it.', 'vikookie-cookie-consent-manager' ),
				implode( ', ', array_keys( $errors ) )
			)
		);
		echo '</p>';
		$details = array_filter( $errors );
		if ( $details ) {
			echo '<p>' . esc_html__( 'Database error:', 'vikookie-cookie-consent-manager' ) . ' <code>' . esc_html( (string) reset( $details ) ) . '</code></p>';
		}
		echo '</div>';
	}

	/**
	 * Register all menu pages.
	 */
	public function register_menus() {
		// Top-level menu.
		add_menu_page(
			__( 'Cookie Consent', 'vikookie-cookie-consent-manager' ),
			__( 'Cookie Consent', 'vikookie-cookie-consent-manager' ),
			'manage_options',
			'gccm',
			array( $this, 'render_dashboard' ),
			'dashicons-privacy',
			80
		);

		// Submenus.
		$submenus = array(
			array(
				'parent' => 'gccm',
				'title'  => __( 'Dashboard', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Dashboard', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm',
				'cb'     => array( $this, 'render_dashboard' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Banner Design', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Banner Design', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-banner',
				'cb'     => array( $this, 'render_banner_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Consent Categories', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Categories', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-categories',
				'cb'     => array( $this, 'render_categories_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Script Manager', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Script Manager', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-scripts',
				'cb'     => array( $this, 'render_scripts_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Cookie Scanner', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Cookie Scanner', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-scanner',
				'cb'     => array( $this, 'render_scanner_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Consent Logs', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Consent Logs', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-logs',
				'cb'     => array( $this, 'render_logs_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Compliance Settings', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Compliance', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-compliance',
				'cb'     => array( $this, 'render_compliance_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Geo Rules', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Geo Rules', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-geo',
				'cb'     => array( $this, 'render_geo_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Google Consent Mode', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Consent Mode', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-consent-mode',
				'cb'     => array( $this, 'render_gcm_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Import / Export', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Import / Export', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-import-export',
				'cb'     => array( $this, 'render_import_export_page' ),
			),
			array(
				'parent' => 'gccm',
				'title'  => __( 'Settings', 'vikookie-cookie-consent-manager' ),
				'menu'   => __( 'Settings', 'vikookie-cookie-consent-manager' ),
				'slug'   => 'gccm-settings',
				'cb'     => array( $this, 'render_settings_page' ),
			),
		);

		foreach ( $submenus as $page ) {
			add_submenu_page(
				$page['parent'],
				$page['title'],
				$page['menu'],
				'manage_options',
				$page['slug'],
				$page['cb']
			);
		}
	}

	/**
	 * Enqueue admin CSS and JS on plugin pages.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'gccm' ) ) {
			return;
		}

		wp_enqueue_style(
			'gccm-admin',
			GCCM_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			GCCM_VERSION
		);

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_script(
			'gccm-admin',
			GCCM_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			GCCM_VERSION,
			true
		);

		wp_localize_script( 'gccm-admin', 'gccmAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'gccm_admin_nonce' ),
			'siteUrl' => home_url( '/' ),
			'i18n'    => array(
				'scanning'    => __( 'Scanning…', 'vikookie-cookie-consent-manager' ),
				'scanSuccess' => __( 'Scan complete!', 'vikookie-cookie-consent-manager' ),
				'scanError'   => __( 'Scan failed. Please try again.', 'vikookie-cookie-consent-manager' ),
				'confirmDel'  => __( 'Are you sure you want to delete these records? This cannot be undone.', 'vikookie-cookie-consent-manager' ),
				'saving'      => __( 'Saving…', 'vikookie-cookie-consent-manager' ),
				'saved'       => __( 'Settings saved!', 'vikookie-cookie-consent-manager' ),
				'error'       => __( 'Something went wrong. Please try again.', 'vikookie-cookie-consent-manager' ),
				'save'        => __( 'Save', 'vikookie-cookie-consent-manager' ),
				'needNameSlug' => __( 'Name and slug are required.', 'vikookie-cookie-consent-manager' ),
				'badSlug'     => __( 'Slug may only contain lowercase letters, numbers, hyphens and underscores.', 'vikookie-cookie-consent-manager' ),
				'confirmCatDel' => __( 'Delete this category? This cannot be undone.', 'vikookie-cookie-consent-manager' ),
				'confirmRowDel' => __( 'Delete this consent record?', 'vikookie-cookie-consent-manager' ),
				'addCategory' => __( 'Add Category', 'vikookie-cookie-consent-manager' ),
				'editCategory' => __( 'Edit Category', 'vikookie-cookie-consent-manager' ),
				'enterUrl'    => __( 'Please enter a URL.', 'vikookie-cookie-consent-manager' ),
				/* translators: 1: number of cookies, 2: number of scripts */
				'scanResult'  => __( 'Scan complete — found %1$s cookies and %2$s scripts.', 'vikookie-cookie-consent-manager' ),
				'noFile'      => __( 'Please select a JSON file.', 'vikookie-cookie-consent-manager' ),
				'exportFail'  => __( 'Export failed.', 'vikookie-cookie-consent-manager' ),
			),
		) );
	}

	/** --- Page render methods (delegates to view files) --- */

	public function render_dashboard() {
		$dashboard = new Dashboard();
		$dashboard->render();
	}

	public function render_banner_page() {
		$this->render_view( 'banner' );
	}

	public function render_categories_page() {
		$this->render_view( 'categories' );
	}

	public function render_scripts_page() {
		$this->render_view( 'scripts' );
	}

	public function render_scanner_page() {
		( new Scanner_Page() )->render();
	}

	public function render_logs_page() {
		( new Consent_Logs_Page() )->render();
	}

	public function render_compliance_page() {
		$this->render_view( 'compliance' );
	}

	public function render_geo_page() {
		$this->render_view( 'geo' );
	}

	public function render_gcm_page() {
		$this->render_view( 'consent-mode' );
	}

	public function render_import_export_page() {
		$this->render_view( 'import-export' );
	}

	public function render_settings_page() {
		$this->render_view( 'settings' );
	}

	/**
	 * Include an admin view file.
	 *
	 * @param string $view View file slug (without .php).
	 */
	private function render_view( $view ) {
		$file = GCCM_PLUGIN_DIR . 'admin/views/pages/' . sanitize_file_name( $view ) . '.php';
		if ( file_exists( $file ) ) {
			require $file;
		} else {
			echo '<div class="wrap"><h1>' . esc_html__( 'Page not found', 'vikookie-cookie-consent-manager' ) . '</h1></div>';
		}
	}
}
