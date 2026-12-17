<?php
/**
 * Admin view – Import / Export
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Import / Export', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-grid gccm-grid--2col">

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Export Settings', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body">
				<p><?php esc_html_e( 'Export all plugin settings (banner, categories, compliance, geo rules, GCM) as a JSON file. You can import this on another site.', 'vikookie-cookie-consent-manager' ); ?></p>
				<button type="button" class="button button-primary" id="gccm-export-settings"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>">
					⬇ <?php esc_html_e( 'Export Settings JSON', 'vikookie-cookie-consent-manager' ); ?>
				</button>
			</div>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Import Settings', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body">
				<p><?php esc_html_e( 'Import settings from a previously exported JSON file. This will overwrite current settings.', 'vikookie-cookie-consent-manager' ); ?></p>
				<p class="description" style="color:#c0392b;"><?php esc_html_e( 'Warning: This cannot be undone. Export your current settings first.', 'vikookie-cookie-consent-manager' ); ?></p>
				<input type="file" id="gccm-import-file" accept=".json" style="margin:10px 0;display:block;">
				<button type="button" class="button button-primary" id="gccm-import-settings"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>">
					⬆ <?php esc_html_e( 'Import Settings', 'vikookie-cookie-consent-manager' ); ?>
				</button>
				<div id="gccm-import-result" style="margin-top:10px;"></div>
			</div>
		</div>

	</div>

	<div class="gccm-card">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Export Consent Logs', 'vikookie-cookie-consent-manager' ); ?></h2>
		</div>
		<div class="gccm-card__body">
			<p><?php esc_html_e( 'Download all stored consent records as a CSV file. Useful for audit purposes.', 'vikookie-cookie-consent-manager' ); ?></p>
			<div class="gccm-grid gccm-grid--2col" style="max-width:600px;">
				<div>
					<label for="export-date-from"><?php esc_html_e( 'From Date', 'vikookie-cookie-consent-manager' ); ?></label>
					<input type="date" id="export-date-from" class="regular-text">
				</div>
				<div>
					<label for="export-date-to"><?php esc_html_e( 'To Date', 'vikookie-cookie-consent-manager' ); ?></label>
					<input type="date" id="export-date-to" class="regular-text" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
				</div>
			</div>
			<br>
			<button type="button" class="button button-primary" id="gccm-export-csv"
				data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>">
				⬇ <?php esc_html_e( 'Export Consent CSV', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</div>
	</div>

	<div class="gccm-card">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Reset Plugin', 'vikookie-cookie-consent-manager' ); ?></h2>
		</div>
		<div class="gccm-card__body">
			<p class="description" style="color:#c0392b;">
				<?php esc_html_e( 'This will delete ALL plugin settings and consent records permanently.', 'vikookie-cookie-consent-manager' ); ?>
			</p>
			<button type="button" class="button gccm-btn-danger" id="gccm-reset-plugin"
				data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>"
				data-confirm="<?php esc_attr_e( 'Are you absolutely sure? This will delete all settings and consent records. Type RESET to confirm.', 'vikookie-cookie-consent-manager' ); ?>">
				⚠ <?php esc_html_e( 'Reset All Data', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</div>
	</div>

	<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>
</div>
