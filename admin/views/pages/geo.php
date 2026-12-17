<?php
/**
 * Admin view – Geo Rules
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

$gccm_geo_enabled     = (bool) get_option( 'gccm_geo_enabled', false );
$gccm_fallback_mode   = get_option( 'gccm_geo_fallback_mode', 'gdpr' );
$gccm_eu_mode         = get_option( 'gccm_geo_eu_mode', 'gdpr' );
$gccm_uk_mode         = get_option( 'gccm_geo_uk_mode', 'uk_gdpr' );
$gccm_us_ca_mode      = get_option( 'gccm_geo_us_ca_mode', 'ccpa' );
$gccm_br_mode         = get_option( 'gccm_geo_br_mode', 'lgpd' );
$gccm_default_mode    = get_option( 'gccm_geo_default_mode', 'gdpr' );
?>

<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Geo Rules', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<form id="gccm-geo-form" data-gccm-ajax-form="gccm_save_geo">
		<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Geolocation Detection', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Enable Geolocation', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_geo" value="1" <?php checked( $gccm_geo_enabled ); ?>>
							<?php esc_html_e( 'Automatically detect visitor country and apply the correct consent mode', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Uses Cloudflare country headers when available. Otherwise the visitor\'s IP address is sent to the third-party service ip-api.com over plain HTTP. Its free tier is for non-commercial use only; check its terms and your privacy policy before enabling.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="geo_fallback_mode"><?php esc_html_e( 'Fallback Mode', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td>
						<select name="geo_fallback_mode" id="geo_fallback_mode">
							<option value="gdpr" <?php selected( $gccm_fallback_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR (strict – recommended)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="ccpa" <?php selected( $gccm_fallback_mode, 'ccpa' ); ?>><?php esc_html_e( 'CCPA (opt-out)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_fallback_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Applied when geolocation is unavailable or country is unknown.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Region Rules', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'EU / EEA Visitors', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<select name="geo_eu_mode">
							<option value="gdpr" <?php selected( $gccm_eu_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR (opt-in)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_eu_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'United Kingdom', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<select name="geo_uk_mode">
							<option value="uk_gdpr" <?php selected( $gccm_uk_mode, 'uk_gdpr' ); ?>><?php esc_html_e( 'UK GDPR (opt-in)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="gdpr" <?php selected( $gccm_uk_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_uk_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'United States', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<select name="geo_us_ca_mode">
							<option value="ccpa" <?php selected( $gccm_us_ca_mode, 'ccpa' ); ?>><?php esc_html_e( 'CCPA (opt-out)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="gdpr" <?php selected( $gccm_us_ca_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR (opt-in)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_us_ca_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Brazil', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<select name="geo_br_mode">
							<option value="lgpd" <?php selected( $gccm_br_mode, 'lgpd' ); ?>><?php esc_html_e( 'LGPD (opt-in)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="gdpr" <?php selected( $gccm_br_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_br_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Other Countries', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<select name="geo_default_mode">
							<option value="gdpr" <?php selected( $gccm_default_mode, 'gdpr' ); ?>><?php esc_html_e( 'GDPR (strict)', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="ccpa" <?php selected( $gccm_default_mode, 'ccpa' ); ?>><?php esc_html_e( 'CCPA', 'vikookie-cookie-consent-manager' ); ?></option>
							<option value="info_only" <?php selected( $gccm_default_mode, 'info_only' ); ?>><?php esc_html_e( 'Information Only', 'vikookie-cookie-consent-manager' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save Geo Rules', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</p>
	</form>
</div>
