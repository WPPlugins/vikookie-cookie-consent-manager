<?php
/**
 * Admin view – Cookie Scanner
 *
 * @package GlobalCookieConsentManager
 * @var array $gccm_scans Recent scan history rows.
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

$gccm_site_url = get_home_url();
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Cookie Scanner', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--warning">
		<p>
			<strong><?php esc_html_e( 'Important:', 'vikookie-cookie-consent-manager' ); ?></strong>
			<?php esc_html_e( 'The scanner detects scripts and cookies found in page source code. It cannot detect cookies set by client-side JavaScript after page load. Always verify results manually.', 'vikookie-cookie-consent-manager' ); ?>
		</p>
	</div>

	<div class="gccm-grid gccm-grid--2col">
		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Scan a Page', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body">
				<table class="form-table">
					<tr>
						<th><label for="gccm-scan-url"><?php esc_html_e( 'Page URL', 'vikookie-cookie-consent-manager' ); ?></label></th>
						<td>
							<input type="url" id="gccm-scan-url" class="large-text"
								value="<?php echo esc_url( $gccm_site_url ); ?>"
								placeholder="<?php echo esc_attr( $gccm_site_url ); ?>">
							<p class="description"><?php esc_html_e( 'Enter the full URL of any page on your site.', 'vikookie-cookie-consent-manager' ); ?></p>
						</td>
					</tr>
				</table>
				<div class="gccm-scanner-actions">
					<button type="button" class="button button-primary button-large" id="gccm-run-scan">
						🔍 <?php esc_html_e( 'Run Scan', 'vikookie-cookie-consent-manager' ); ?>
					</button>
					<span class="gccm-scan-progress" id="gccm-scan-progress" style="display:none;">
						<span class="spinner is-active"></span>
						<?php esc_html_e( 'Scanning…', 'vikookie-cookie-consent-manager' ); ?>
					</span>
				</div>
				<div id="gccm-scan-results" style="display:none;margin-top:20px;"></div>
			</div>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Scheduled Scans', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body">
				<?php
				$gccm_next = wp_next_scheduled( 'gccm_cookie_scan' );
				?>
				<p>
					<strong><?php esc_html_e( 'Next scheduled scan:', 'vikookie-cookie-consent-manager' ); ?></strong>
					<?php echo $gccm_next ? esc_html( human_time_diff( $gccm_next ) . ' ' . __( 'from now', 'vikookie-cookie-consent-manager' ) ) : esc_html__( 'Not scheduled', 'vikookie-cookie-consent-manager' ); ?>
				</p>
				<p class="description"><?php esc_html_e( 'Automatic scans run weekly via WP-Cron and scan your homepage automatically.', 'vikookie-cookie-consent-manager' ); ?></p>
			</div>
		</div>
	</div>

	<div class="gccm-card">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Recent Scans', 'vikookie-cookie-consent-manager' ); ?></h2>
		</div>
		<?php if ( empty( $gccm_scans ) ) : ?>
			<p style="padding:20px;"><?php esc_html_e( 'No scans run yet.', 'vikookie-cookie-consent-manager' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'URL', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Cookies Found', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Scripts Found', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Date', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Status', 'vikookie-cookie-consent-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $gccm_scans as $gccm_scan ) : ?>
						<tr>
							<td><?php echo esc_html( $gccm_scan->url ); ?></td>
							<td><?php echo (int) $gccm_scan->cookies_found; ?></td>
							<td><?php echo (int) $gccm_scan->scripts_found; ?></td>
							<td><?php echo esc_html( $gccm_scan->scanned_at ); ?></td>
							<td>
								<span class="gccm-badge gccm-badge--<?php echo esc_attr( ( 'success' === $gccm_scan->status ) ? 'success' : 'danger' ); ?>">
									<?php echo esc_html( $gccm_scan->status ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>
</div>
