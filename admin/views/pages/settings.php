<?php
/**
 * Admin view – General Settings
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

$gccm_plugin_enabled    = (bool) get_option( 'gccm_plugin_enabled', true );
$gccm_exclude_admins    = (bool) get_option( 'gccm_exclude_admins', true );
$gccm_excluded_pages    = (array) get_option( 'gccm_excluded_pages', [] );
$gccm_store_logs        = (bool) get_option( 'gccm_store_logs', true );
$gccm_store_ip_hash     = (bool) get_option( 'gccm_store_ip_hash', false );
$gccm_cache_geo         = (bool) get_option( 'gccm_cache_geo', true );
$gccm_geo_cache_hours   = (int)  get_option( 'gccm_geo_cache_hours', 24 );
$gccm_remove_uninstall  = (bool) get_option( 'gccm_remove_data_on_uninstall', false );
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Settings', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<form id="gccm-general-settings-form" data-gccm-ajax-form="gccm_save_general_settings">
		<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'General', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr> 
					<th><?php esc_html_e( 'Enable Plugin', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="plugin_enabled" value="1" <?php checked( $gccm_plugin_enabled ); ?>>
							<?php esc_html_e( 'Show consent banner on frontend', 'vikookie-cookie-consent-manager' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Exclude Admin Users', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="exclude_admins" value="1" <?php checked( $gccm_exclude_admins ); ?>>
							<?php esc_html_e( 'Do not show banner to logged-in administrators', 'vikookie-cookie-consent-manager' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="excluded_pages"><?php esc_html_e( 'Excluded Pages', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<textarea id="excluded_pages" name="excluded_pages" class="large-text" rows="4"
							placeholder="/checkout&#10;/cart"><?php echo esc_textarea( implode( "\n", $gccm_excluded_pages ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One URL path per line. Banner will not show on these pages.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Logging & Storage', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Store Consent Logs', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="store_logs" value="1" <?php checked( $gccm_store_logs ); ?>>
							<?php esc_html_e( 'Store anonymised consent records in the database', 'vikookie-cookie-consent-manager' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Store IP Hashes', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="store_ip_hash" value="1" <?php checked( $gccm_store_ip_hash ); ?>>
							<?php esc_html_e( 'Store a salted hash of the visitor IP address with each consent record and audit log entry', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'The hash is keyed with this site\'s secret salts, so the IP address cannot be read back from it. A hashed IP can still count as personal data; consult your legal counsel before enabling.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Performance', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Cache Geo Lookups', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="cache_geo" value="1" <?php checked( $gccm_cache_geo ); ?>>
							<?php esc_html_e( 'Cache geolocation results in transients (recommended)', 'vikookie-cookie-consent-manager' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="geo_cache_hours"><?php esc_html_e( 'Geo Cache Duration (hours)', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="number" id="geo_cache_hours" name="geo_cache_hours" min="1" max="168" class="small-text"
							value="<?php echo esc_attr( $gccm_geo_cache_hours ); ?>">
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Plugin Data', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Remove Data on Uninstall', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="remove_on_uninstall" value="1" <?php checked( $gccm_remove_uninstall ); ?>>
							<?php esc_html_e( 'Delete all plugin data (settings, tables, logs) when plugin is deleted', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Warning: This is irreversible. Leave unchecked if you may reinstall the plugin.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save Settings', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</p>
	</form>

	<div class="gccm-card">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Debug Information', 'vikookie-cookie-consent-manager' ); ?></h2>
		</div>
		<table class="widefat" style="font-family:monospace;font-size:12px;">
			<tr><td><?php esc_html_e( 'Plugin Version', 'vikookie-cookie-consent-manager' ); ?></td><td><?php echo esc_html( GCCM_VERSION ); ?></td></tr>
			<tr><td><?php esc_html_e( 'WordPress Version', 'vikookie-cookie-consent-manager' ); ?></td><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
			<tr><td><?php esc_html_e( 'PHP Version', 'vikookie-cookie-consent-manager' ); ?></td><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
			<tr><td><?php esc_html_e( 'DB Version', 'vikookie-cookie-consent-manager' ); ?></td><td><?php echo esc_html( get_option( 'gccm_db_version', 'unknown' ) ); ?></td></tr>
			<tr><td><?php esc_html_e( 'WP Memory Limit', 'vikookie-cookie-consent-manager' ); ?></td><td><?php echo esc_html( WP_MEMORY_LIMIT ); ?></td></tr>
		</table>
	</div>
</div>
