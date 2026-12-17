<?php
/**
 * Admin view – Compliance Settings
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

$gccm_consent_mode    = get_option( 'gccm_default_consent_mode', 'gdpr' );
$gccm_block_scripts   = (bool) get_option( 'gccm_block_scripts', true );
$gccm_ccpa_enabled    = (bool) get_option( 'gccm_ccpa_enabled', false );
$gccm_ccpa_link_text  = get_option( 'gccm_ccpa_link_text', __( 'Do Not Sell or Share My Personal Information', 'vikookie-cookie-consent-manager' ) );
$gccm_policy_version  = get_option( 'gccm_policy_version', '1.0' );
$gccm_privacy_url     = get_option( 'gccm_privacy_url', get_privacy_policy_url() );
$gccm_retention_days  = (int) get_option( 'gccm_log_retention_days', 365 );
$gccm_expiry_days     = (int) get_option( 'gccm_consent_expiry_days', 180 );
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Compliance Settings', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--warning">
		<p>
			<strong><?php esc_html_e( 'Legal Disclaimer:', 'vikookie-cookie-consent-manager' ); ?></strong>
			<?php esc_html_e( 'This plugin provides tools to help you comply with privacy regulations. It does not constitute legal advice and does not guarantee legal compliance. Consult qualified legal counsel for your specific situation.', 'vikookie-cookie-consent-manager' ); ?>
		</p>
	</div>

	<form id="gccm-compliance-form" data-gccm-ajax-form="gccm_save_compliance">
		<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Consent Model', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><label for="consent_mode"><?php esc_html_e( 'Default Consent Mode', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<select name="consent_mode" id="consent_mode">
							<option value="gdpr" <?php selected( $gccm_consent_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR (Prior consent required – opt-in)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="ccpa" <?php selected( $gccm_consent_mode, 'ccpa' ); ?>><?php esc_html_e( 'CCPA (Opt-out model)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="hybrid" <?php selected( $gccm_consent_mode, 'hybrid' ); ?>><?php esc_html_e( 'Hybrid (Auto-detect by region)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_consent_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only (No blocking)', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'GDPR mode is recommended for most sites. Use Hybrid if you have visitors from multiple regulated jurisdictions.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Block Scripts', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="block_scripts" value="1" <?php checked( $gccm_block_scripts ); ?>>
							<?php esc_html_e( 'Block non-essential scripts until consent is given', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Recommended for GDPR compliance. This intercepts known tracking scripts in your page HTML.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'CCPA Settings', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Show CCPA Bar', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="ccpa_enabled" value="1" <?php checked( $gccm_ccpa_enabled ); ?>>
							<?php esc_html_e( 'Show "Do Not Sell or Share My Personal Information" link', 'vikookie-cookie-consent-manager' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th><label for="ccpa_link_text"><?php esc_html_e( 'Link Text', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="text" id="ccpa_link_text" name="ccpa_link_text" class="large-text"
							value="<?php echo esc_attr( $gccm_ccpa_link_text ); ?>">
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Policy & Versioning', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><label for="policy_version"><?php esc_html_e( 'Policy Version', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="text" id="policy_version" name="policy_version" class="regular-text"
							value="<?php echo esc_attr( $gccm_policy_version ); ?>">
						<p class="description"><?php esc_html_e( 'Increment this number to force existing visitors to re-consent after a policy change.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="privacy_policy_url"><?php esc_html_e( 'Privacy Policy URL', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="url" id="privacy_policy_url" name="privacy_policy_url" class="large-text"
							value="<?php echo esc_url( $gccm_privacy_url ); ?>">
					</td>
				</tr>
				<tr>
					<th><label for="retention_days"><?php esc_html_e( 'Consent Retention (days)', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="number" id="retention_days" name="retention_days" min="1" max="3650" class="small-text"
							value="<?php echo esc_attr( $gccm_retention_days ); ?>">
						<p class="description"><?php esc_html_e( 'Consent records older than this many days are automatically deleted. 365 days recommended.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="cookie_expiry_days"><?php esc_html_e( 'Cookie Expiry (days)', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<input type="number" id="cookie_expiry_days" name="cookie_expiry_days" min="1" max="3650" class="small-text"
							value="<?php echo esc_attr( $gccm_expiry_days ); ?>">
						<p class="description"><?php esc_html_e( 'After this many days, the banner will re-appear. Shorter periods are more privacy-friendly.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save Compliance Settings', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</p>
	</form>
</div>
