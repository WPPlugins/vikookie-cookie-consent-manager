<?php
/**
 * Installer – handles activation, deactivation, DB creation.
 *
 * @package GlobalCookieConsentManager\Core
 */

namespace GCCM\Core;

defined( 'ABSPATH' ) || exit;

class Installer {

	public static function activate() {
		$tables_ok = self::create_tables();
		self::seed_default_categories();
		self::set_default_options();
		self::schedule_cron();
		// Record the DB version only once every table exists, so a failed install is retried.
		if ( $tables_ok ) {
			update_option( 'gccm_db_version', GCCM_DB_VERSION );
		}
		update_option( 'gccm_activated', current_time( 'mysql' ) );
		do_action( 'gccm_activated' );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'gccm_cookie_scan' );
		wp_clear_scheduled_hook( 'gccm_cleanup_logs' );
		do_action( 'gccm_deactivated' );
	}

	/**
	 * Delete every table, option and transient the plugin owns.
	 * Used by the "Reset All Data" admin action and `wp gccm reset`;
	 * deleting the plugin runs uninstall.php instead.
	 */
	public static function delete_all_data() {
		self::drop_tables();
		self::delete_options();
		self::delete_transients();
		wp_clear_scheduled_hook( 'gccm_cookie_scan' );
		wp_clear_scheduled_hook( 'gccm_cleanup_logs' );
		do_action( 'gccm_data_deleted' );
	}

	/**
	 * Create / upgrade DB tables.
	 * Column names are consistent with all PHP class references.
	 *
	 * Written in the format dbDelta() requires (lowercase types, two spaces after
	 * PRIMARY KEY). Every index stays within 767 bytes in utf8mb4 (191 characters),
	 * the limit of older InnoDB row formats. Date columns use the WordPress core
	 * default instead of CURRENT_TIMESTAMP; the plugin always writes them itself.
	 *
	 * @return bool True if every table exists afterwards.
	 */
	public static function create_tables() {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Keep database errors out of the page (activation must print nothing);
		// a failure is detected below and reported by an admin notice instead.
		$suppress = $wpdb->suppress_errors( true );

		$tables = array();

		// ── Consent records ─────────────────────────────────────
		$tables['gccm_consents'] = "CREATE TABLE {$wpdb->prefix}gccm_consents (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uuid varchar(64) NOT NULL,
			ip_hash varchar(64) DEFAULT NULL,
			country_code varchar(10) DEFAULT NULL,
			consent_mode varchar(20) NOT NULL DEFAULT 'gdpr',
			categories_accepted longtext NOT NULL,
			policy_version varchar(20) DEFAULT '1.0',
			plugin_version varchar(20) NOT NULL DEFAULT '1.0.0',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY uuid (uuid),
			KEY country_code (country_code),
			KEY created_at (created_at)
		) $charset;";

		// ── Scanner scan history ─────────────────────────────────
		$tables['gccm_scans'] = "CREATE TABLE {$wpdb->prefix}gccm_scans (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url text NOT NULL,
			cookies_found int(11) NOT NULL DEFAULT 0,
			scripts_found int(11) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'success',
			scanned_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY scanned_at (scanned_at)
		) $charset;";

		// ── Detected scripts ─────────────────────────────────────
		// The unique key uses column prefixes: 100 + 91 = 191 characters (764 bytes in utf8mb4).
		$tables['gccm_detected_scripts'] = "CREATE TABLE {$wpdb->prefix}gccm_detected_scripts (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL DEFAULT '',
			domain varchar(255) NOT NULL DEFAULT '',
			type varchar(20) NOT NULL DEFAULT 'script',
			detected_category varchar(50) NOT NULL DEFAULT 'unknown',
			assigned_category varchar(50) DEFAULT NULL,
			first_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY domain_name (domain(100),name(91)),
			KEY detected_category (detected_category)
		) $charset;";

		// ── Audit log ────────────────────────────────────────────
		$tables['gccm_audit_logs'] = "CREATE TABLE {$wpdb->prefix}gccm_audit_logs (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_type varchar(50) NOT NULL,
			event_data longtext DEFAULT NULL,
			user_id bigint(20) unsigned DEFAULT NULL,
			ip_hash varchar(64) DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY created_at (created_at)
		) $charset;";

		$missing = array();
		foreach ( $tables as $name => $sql ) {
			dbDelta( $sql );
			$error = $wpdb->last_error; // Read before the next query resets it.
			$table = $wpdb->prefix . $name;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
				$missing[ $table ] = $error;
			}
		}

		$wpdb->suppress_errors( $suppress );

		if ( $missing ) {
			update_option( 'gccm_install_error', $missing, false );
			return false;
		}
		delete_option( 'gccm_install_error' );
		return true;
	}

	private static function drop_tables() {
		global $wpdb;
		foreach ( array( 'gccm_consents', 'gccm_scans', 'gccm_detected_scripts', 'gccm_audit_logs' ) as $t ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $t ) . '`' );
		}
	}

	private static function seed_default_categories() {
		if ( get_option( 'gccm_categories' ) ) return;

		$cats = array(
			'essential'  => array( 'name' => 'Essential',  'description' => 'Required for the website to function and cannot be disabled.', 'required' => true,  'default' => true  ),
			'functional' => array( 'name' => 'Functional', 'description' => 'Enable personalised features like language preferences.',      'required' => false, 'default' => false ),
			'analytics'  => array( 'name' => 'Analytics',  'description' => 'Help us understand how visitors interact with our website.',    'required' => false, 'default' => false ),
			'marketing'  => array( 'name' => 'Marketing',  'description' => 'Deliver personalised advertisements and track campaigns.',      'required' => false, 'default' => false ),
		);
		update_option( 'gccm_categories', $cats );
	}

	private static function set_default_options() {
		$defaults = array(
			'gccm_banner_position'     => 'bottom_bar',
			'gccm_banner_theme'        => 'light',
			'gccm_primary_color'       => '#2563eb',
			'gccm_banner_title'        => 'We value your privacy',
			'gccm_banner_description'  => 'We use cookies to enhance your browsing experience, serve personalised content, and analyse our traffic.',
			'gccm_accept_all_text'     => 'Accept All',
			'gccm_reject_all_text'     => 'Reject All',
			'gccm_preferences_text'    => 'Manage Preferences',
			'gccm_default_consent_mode'=> 'gdpr',
			'gccm_block_scripts'       => 1,
			'gccm_geo_enabled'         => 0,
			'gccm_gcm_v2_enabled'      => 1,
			'gccm_policy_version'      => '1.0',
			'gccm_consent_expiry_days' => 180,
			'gccm_log_retention_days'  => 365,
			'gccm_plugin_enabled'      => 1,
			'gccm_exclude_admins'      => 1,
			'gccm_store_logs'          => 1,
			'gccm_remove_data_on_uninstall' => 0,
		);
		foreach ( $defaults as $key => $val ) {
			if ( false === get_option( $key ) ) {
				update_option( $key, $val );
			}
		}
	}

	private static function schedule_cron() {
		if ( ! wp_next_scheduled( 'gccm_cookie_scan' ) ) {
			wp_schedule_event( time(), 'weekly', 'gccm_cookie_scan' );
		}
		if ( ! wp_next_scheduled( 'gccm_cleanup_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'gccm_cleanup_logs' );
		}
	}

	private static function delete_options() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'gccm_' ) . '%' ) );
		// The rows were removed directly, so drop the cached copies of autoloaded options.
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	private static function delete_transients() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_gccm_' ) . '%', $wpdb->esc_like( '_transient_timeout_gccm_' ) . '%' ) );
	}

	/**
	 * Bring tables and options up to date after the plugin files are updated
	 * (activation hooks do not run on updates).
	 */
	public static function maybe_upgrade() {
		$installed = get_option( 'gccm_db_version', '0' );
		if ( ! version_compare( $installed, GCCM_DB_VERSION, '<' ) ) {
			return;
		}
		// After a failed install, retry at most once an hour rather than on every request.
		if ( get_transient( 'gccm_install_retry' ) ) {
			return;
		}
		if ( ! self::create_tables() ) {
			set_transient( 'gccm_install_retry', 1, HOUR_IN_SECONDS );
			return;
		}

		// 1.0.1: the "remove data on uninstall" choice was stored under a misleading name.
		$legacy = get_option( 'gccm_keep_data_on_uninstall', null );
		if ( null !== $legacy ) {
			update_option( 'gccm_remove_data_on_uninstall', (int) $legacy );
			delete_option( 'gccm_keep_data_on_uninstall' );
		}

		update_option( 'gccm_db_version', GCCM_DB_VERSION );
	}
}
