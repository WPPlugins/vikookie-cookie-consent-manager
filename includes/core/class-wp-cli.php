<?php
/**
 * WP-CLI Commands
 *
 * @package GlobalCookieConsentManager
 */

namespace GCCM\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class WP_CLI_Commands
 *
 * Provides WP-CLI commands for the Vikookie – Cookie Consent Manager plugin.
 *
 * ## EXAMPLES
 *
 *     # Run a cookie scan on the homepage
 *     $ wp gccm scan
 *
 *     # Export consent logs to CSV (saved to uploads/vikookie-cookie-consent-manager/)
 *     $ wp gccm export-consents
 *
 *     # Show plugin status
 *     $ wp gccm status
 */
class WP_CLI_Commands extends \WP_CLI_Command {

	/**
	 * Display plugin status.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp gccm status
	 *
	 * @subcommand status
	 */
	public function status() {
		$opts = Options::get_instance();

		$items = [
			[ 'Setting' => 'Plugin Version', 'Value' => GCCM_VERSION ],
			[ 'Setting' => 'Consent Mode', 'Value' => $opts->get( 'default_consent_mode', 'gdpr' ) ],
			[ 'Setting' => 'Geo Enabled', 'Value' => $opts->get( 'geo_enabled', false ) ? 'Yes' : 'No' ],
			[ 'Setting' => 'GCM v2 Enabled', 'Value' => $opts->get( 'gcm_v2_enabled', true ) ? 'Yes' : 'No' ],
			[ 'Setting' => 'Last Scan', 'Value' => get_option( 'gccm_last_scan', 'Never' ) ],
		];

		global $wpdb;
		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}gccm_consents" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$items[] = [ 'Setting' => 'Total Consents', 'Value' => $total ];

		\WP_CLI\Utils\format_items( 'table', $items, [ 'Setting', 'Value' ] );
	}

	/**
	 * Run a cookie scan on a URL.
	 *
	 * ## OPTIONS
	 *
	 * [<url>]
	 * : The URL to scan. Defaults to home URL.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp gccm scan
	 *     $ wp gccm scan https://example.com/contact
	 *
	 * @subcommand scan
	 */
	public function scan( $args, $assoc_args ) {
		// A positional argument: --url is a WP-CLI global option and never reaches the command.
		$url = esc_url_raw( $args[0] ?? home_url( '/' ) );
		\WP_CLI::log( 'Scanning: ' . $url );

		$scanner = new \GCCM\Scanner\Cookie_Scanner();
		$result  = $scanner->run_scan( $url );

		if ( false === $result ) {
			\WP_CLI::error( 'Scan failed. Check that the URL is reachable.' );
		}
		\WP_CLI::success( sprintf( 'Scan complete. Found %d cookies, %d scripts.', count( $result['cookies'] ), count( $result['scripts'] ) ) );
	}

	/**
	 * Export consent logs to CSV.
	 *
	 * The CSV is always saved inside the WordPress uploads directory under
	 * uploads/vikookie-cookie-consent-manager/ to prevent writing to arbitrary filesystem
	 * paths. Use the --filename option to choose a custom filename.
	 *
	 * ## OPTIONS
	 *
	 * [--filename=<filename>]
	 * : Output filename (basename only, no path). Defaults to
	 *   gccm-consents-{date}-{random}.csv so the file URL cannot be guessed.
	 *   The file is always saved to {uploads}/vikookie-cookie-consent-manager/{filename}.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp gccm export-consents
	 *     $ wp gccm export-consents --filename=backup-2025.csv
	 *
	 * @subcommand export-consents
	 */
	public function export_consents( $args, $assoc_args ) {
		$upload_dir = wp_upload_dir();
		$export_dir = trailingslashit( $upload_dir['basedir'] ) . 'vikookie-cookie-consent-manager/';
		$filename   = isset( $assoc_args['filename'] )
			? sanitize_file_name( wp_basename( $assoc_args['filename'] ) )
			: 'gccm-consents-' . gmdate( 'Y-m-d' ) . '-' . wp_generate_password( 12, false ) . '.csv';

		// Ensure the filename has a .csv extension for safety.
		if ( '.csv' !== strtolower( substr( $filename, -4 ) ) ) {
			$filename .= '.csv';
		}

		$manager = new Consent_Manager();
		$csv     = $manager->export_csv();
		if ( '' === $csv ) {
			\WP_CLI::warning( 'There are no consent records to export.' );
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! WP_Filesystem() ) {
			\WP_CLI::error( 'Could not initialise the WordPress filesystem.' );
		}
		global $wp_filesystem;

		if ( ! wp_mkdir_p( $export_dir ) ) {
			\WP_CLI::error( 'Could not create the export folder: ' . $export_dir );
		}

		// Stop the folder from being listed or its files being served directly.
		if ( ! $wp_filesystem->exists( $export_dir . 'index.php' ) ) {
			$wp_filesystem->put_contents( $export_dir . 'index.php', "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
		}
		if ( ! $wp_filesystem->exists( $export_dir . '.htaccess' ) ) {
			$wp_filesystem->put_contents(
				$export_dir . '.htaccess',
				"<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n",
				FS_CHMOD_FILE
			);
		}

		$file = $export_dir . $filename;
		if ( ! $wp_filesystem->put_contents( $file, $csv, FS_CHMOD_FILE ) ) {
			\WP_CLI::error( 'Could not write to file: ' . $file );
		}
		\WP_CLI::success( 'Consents exported to: ' . $file );
	}

	/**
	 * Purge old consent records.
	 *
	 * ## OPTIONS
	 *
	 * [--days=<days>]
	 * : Delete records older than this many days. Defaults to setting value.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp gccm purge-consents --days=365
	 *
	 * @subcommand purge-consents
	 */
	public function purge_consents( $args, $assoc_args ) {
		$days = isset( $assoc_args['days'] ) ? absint( $assoc_args['days'] ) : null;
		if ( 0 === $days ) {
			\WP_CLI::error( '--days must be a positive number.' );
		}
		$manager = new Consent_Manager();
		$deleted = $manager->purge_old_records( $days );
		\WP_CLI::success( sprintf( 'Purged %d old consent records.', $deleted ) );
	}

	/**
	 * Reset all plugin data.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp gccm reset --yes
	 *
	 * @subcommand reset
	 */
	public function reset( $args, $assoc_args ) {
		\WP_CLI::confirm( 'This will delete ALL plugin settings and consent records. Are you sure?', $assoc_args );

		Installer::delete_all_data();
		Installer::activate();

		\WP_CLI::success( 'Plugin data reset successfully.' );
	}
}
