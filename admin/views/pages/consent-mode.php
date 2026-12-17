<?php
/**
 * Admin view – Google Consent Mode v2
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

$gccm_gcm_enabled = (bool) get_option( 'gccm_gcm_v2_enabled', true );

$gccm_signals = [
	'analytics_storage'     => [ 'label' => 'analytics_storage',     'desc' => __( 'Enables storage for analytics (e.g. Google Analytics).', 'vikookie-cookie-consent-manager' ),          'default' => 'denied' ],
	'ad_storage'            => [ 'label' => 'ad_storage',            'desc' => __( 'Enables storage for advertising (e.g. Google Ads).', 'vikookie-cookie-consent-manager' ),              'default' => 'denied' ],
	'ad_user_data'          => [ 'label' => 'ad_user_data',          'desc' => __( 'Consent for sending user data to Google for advertising.', 'vikookie-cookie-consent-manager' ),        'default' => 'denied' ],
	'ad_personalization'    => [ 'label' => 'ad_personalization',    'desc' => __( 'Enables personalised advertising.', 'vikookie-cookie-consent-manager' ),                              'default' => 'denied' ],
	'functionality_storage' => [ 'label' => 'functionality_storage', 'desc' => __( 'Enables storage for functional features.', 'vikookie-cookie-consent-manager' ),                       'default' => 'denied' ],
	'personalization_storage'=> [ 'label' => 'personalization_storage','desc' => __( 'Enables storage for personalisation.', 'vikookie-cookie-consent-manager' ),                        'default' => 'denied' ],
	'security_storage'      => [ 'label' => 'security_storage',      'desc' => __( 'Enables storage for security purposes (always granted recommended).', 'vikookie-cookie-consent-manager' ), 'default' => 'granted' ],
];
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Google Consent Mode v2', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--info">
		<p>
			<?php esc_html_e( 'Google Consent Mode v2 (GCM v2) allows Google tags to adapt their behaviour based on consent signals. Enabling this injects the required gtag() calls before any Google tag fires.', 'vikookie-cookie-consent-manager' ); ?>
			<a href="https://developers.google.com/tag-platform/security/guides/consent?hl=en" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google Documentation →', 'vikookie-cookie-consent-manager' ); ?></a>
		</p>
	</div>

	<form id="gccm-gcm-form" data-gccm-ajax-form="gccm_save_gcm">
		<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'GCM v2 Configuration', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Enable GCM v2', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_gcm" value="1" <?php checked( $gccm_gcm_enabled ); ?>>
							<?php esc_html_e( 'Inject GCM v2 default denied signals before GTM/gtag loads', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Required since March 2024 for Google Ads conversion modelling in EU/UK.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="gccm-card">
			<div class="gccm-card__header">
				<h2><?php esc_html_e( 'Default Signal States', 'vikookie-cookie-consent-manager' ); ?></h2>
			</div>
			<p class="description" style="padding:0 16px 10px;">
				<?php esc_html_e( 'These are the signals injected before consent. All should be "denied" for GDPR compliance.', 'vikookie-cookie-consent-manager' ); ?>
			</p>
			<table class="form-table">
				<?php foreach ( $gccm_signals as $gccm_key => $gccm_info ) :
					$gccm_val = get_option( 'gccm_gcm_default_' . $gccm_key, $gccm_info['default'] );
				?>
					<tr>
						<th><label for="gcm_<?php echo esc_attr( $gccm_key ); ?>"><?php echo esc_html( $gccm_info['label'] ); ?></label></th>
						<td>
							<select name="gcm_default_<?php echo esc_attr( $gccm_key ); ?>" id="gcm_<?php echo esc_attr( $gccm_key ); ?>">
								<option value="denied" <?php selected( $gccm_val, 'denied' ); ?>><?php esc_html_e( 'denied', 'vikookie-cookie-consent-manager' ); ?></option>
								<option value="granted" <?php selected( $gccm_val, 'granted' ); ?>><?php esc_html_e( 'granted', 'vikookie-cookie-consent-manager' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html( $gccm_info['desc'] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save GCM Settings', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</p>
	</form>
</div>
