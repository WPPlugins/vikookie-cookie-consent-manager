<?php
/**
 * Admin Dashboard page.
 *
 * @package GlobalCookieConsentManager
 * @var array $gccm_stats       Stats from Dashboard::get_stats().
 * @var array $gccm_plugin_info Plugin status info from Dashboard::get_plugin_info().
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

// Ensure variables exist even if called outside Dashboard::render().
$gccm_stats       = isset( $gccm_stats )       ? $gccm_stats       : array();
$gccm_plugin_info = isset( $gccm_plugin_info ) ? $gccm_plugin_info : array();

$gccm_total    = isset( $gccm_stats['total'] )     ? (int) $gccm_stats['total']    : 0;
$gccm_today    = isset( $gccm_stats['today'] )     ? (int) $gccm_stats['today']    : 0;
$gccm_cats     = isset( $gccm_stats['cats'] )      ? (int) $gccm_stats['cats']     : 0;
$gccm_scanned  = isset( $gccm_stats['scanned'] )   ? (int) $gccm_stats['scanned']  : 0;
$gccm_last_scan = isset( $gccm_stats['last_scan'] ) ? $gccm_stats['last_scan']      : '';
?>
<div class="wrap gccm-admin-wrap">
	<div class="gccm-admin-header">
		<span class="dashicons dashicons-privacy" aria-hidden="true"></span>
		<h1><?php esc_html_e( 'Cookie Consent – Dashboard', 'vikookie-cookie-consent-manager' ); ?></h1>
	</div>

	<!-- Stats -->
	<div class="gccm-card gccm-card--stats" style="border-radius:0 0 10px 10px;">
		<div class="gccm-stat">
			<div class="gccm-stat__value"><?php echo esc_html( number_format_i18n( $gccm_total ) ); ?></div>
			<div class="gccm-stat__label"><?php esc_html_e( 'Total Consent Records', 'vikookie-cookie-consent-manager' ); ?></div>
		</div>
		<div class="gccm-stat">
			<div class="gccm-stat__value"><?php echo esc_html( number_format_i18n( $gccm_today ) ); ?></div>
			<div class="gccm-stat__label"><?php esc_html_e( 'Consents Today', 'vikookie-cookie-consent-manager' ); ?></div>
		</div>
		<div class="gccm-stat">
			<div class="gccm-stat__value"><?php echo esc_html( $gccm_cats ); ?></div>
			<div class="gccm-stat__label"><?php esc_html_e( 'Consent Categories', 'vikookie-cookie-consent-manager' ); ?></div>
		</div>
		<div class="gccm-stat">
			<div class="gccm-stat__value"><?php echo esc_html( number_format_i18n( $gccm_scanned ) ); ?></div>
			<div class="gccm-stat__label"><?php esc_html_e( 'Scripts Detected', 'vikookie-cookie-consent-manager' ); ?></div>
		</div>
	</div>

	<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-top:20px;">

		<!-- Quick links -->
		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2 class="gccm-card__title"><?php esc_html_e( 'Quick Actions', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gccm-banner' ) ); ?>" class="button button-primary" style="text-align:center;">
					<?php esc_html_e( 'Customise Banner', 'vikookie-cookie-consent-manager' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gccm-scanner' ) ); ?>" class="button" style="text-align:center;">
					<?php esc_html_e( 'Run Cookie Scan', 'vikookie-cookie-consent-manager' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gccm-categories' ) ); ?>" class="button" style="text-align:center;">
					<?php esc_html_e( 'Manage Categories', 'vikookie-cookie-consent-manager' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=gccm-logs' ) ); ?>" class="button" style="text-align:center;">
					<?php esc_html_e( 'View Consent Logs', 'vikookie-cookie-consent-manager' ); ?>
				</a>
			</div>
		</div>

		<!-- Status -->
		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2 class="gccm-card__title"><?php esc_html_e( 'Plugin Status', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<div class="gccm-card__body">
				<table style="font-size:13px;width:100%;">
					<tr>
						<td><?php esc_html_e( 'Version', 'vikookie-cookie-consent-manager' ); ?></td>
						<td><strong><?php echo esc_html( isset( $gccm_plugin_info['version'] ) ? $gccm_plugin_info['version'] : GCCM_VERSION ); ?></strong></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Consent Mode', 'vikookie-cookie-consent-manager' ); ?></td>
						<td><span class="gccm-status gccm-status--info"><?php echo esc_html( isset( $gccm_plugin_info['mode'] ) ? $gccm_plugin_info['mode'] : '' ); ?></span></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Geo Detection', 'vikookie-cookie-consent-manager' ); ?></td>
						<td><span class="gccm-status <?php echo esc_attr( ! empty( $gccm_plugin_info['geo_ok'] ) ? 'gccm-status--ok' : 'gccm-status--warn' ); ?>">
							<?php echo esc_html( isset( $gccm_plugin_info['geo'] ) ? $gccm_plugin_info['geo'] : '' ); ?>
						</span></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'GCM v2', 'vikookie-cookie-consent-manager' ); ?></td>
						<td><span class="gccm-status <?php echo esc_attr( ! empty( $gccm_plugin_info['gcm_ok'] ) ? 'gccm-status--ok' : 'gccm-status--warn' ); ?>">
							<?php echo esc_html( isset( $gccm_plugin_info['gcm'] ) ? $gccm_plugin_info['gcm'] : '' ); ?>
						</span></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Last Scan', 'vikookie-cookie-consent-manager' ); ?></td>
						<td><?php echo $gccm_last_scan ? esc_html( date_i18n( get_option( 'date_format' ), strtotime( $gccm_last_scan ) ) ) : esc_html__( 'Never', 'vikookie-cookie-consent-manager' ); ?></td>
					</tr>
				</table>

				<hr style="margin:16px 0;">
				<p style="font-size:12px;color:#64748b;">
					<?php esc_html_e( 'DISCLAIMER: This plugin provides tools to help with cookie consent management. It does not constitute legal advice. Consult a qualified lawyer for compliance with applicable privacy laws.', 'vikookie-cookie-consent-manager' ); ?>
				</p>
			</div>
		</div>

	</div>
</div>
