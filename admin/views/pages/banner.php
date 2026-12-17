<?php
/**
 * Admin: Banner Design page.
 *
 * @package GlobalCookieConsentManager
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Insufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }
?>
<div class="wrap gccm-admin-wrap">
	<div class="gccm-admin-header">
		<span class="dashicons dashicons-art" aria-hidden="true"></span>
		<h1><?php esc_html_e( 'Banner Design', 'vikookie-cookie-consent-manager' ); ?></h1>
	</div>

	<div id="gccm-admin-notice" class="gccm-notice-admin" aria-live="polite"></div>

	<div style="display:grid;grid-template-columns:1fr 380px;gap:20px;margin-top:16px;">

		<!-- Settings form -->
		<div class="gccm-card">
			<div class="gccm-card__header"><h2 class="gccm-card__title"><?php esc_html_e( 'Banner Settings', 'vikookie-cookie-consent-manager' ); ?></h2></div>
			<div class="gccm-card__body">
				<form id="gccm-banner-form" data-gccm-ajax-form="gccm_save_banner_settings">
					<?php wp_nonce_field( 'gccm_admin_nonce', '_wpnonce' ); ?>

					<!-- Position -->
					<div class="gccm-form-row">
						<label for="gccm_banner_position"><?php esc_html_e( 'Position', 'vikookie-cookie-consent-manager' ); ?></label>
						<div>
							<select id="gccm_banner_position" name="gccm_banner_position" class="gccm-select">
								<?php
								$gccm_positions = array(
									'bottom_bar'  => __( 'Bottom Bar', 'vikookie-cookie-consent-manager' ),
									'top_bar'     => __( 'Top Bar', 'vikookie-cookie-consent-manager' ),
									'floating_box'=> __( 'Floating Box', 'vikookie-cookie-consent-manager' ),
									'center_modal'=> __( 'Center Modal', 'vikookie-cookie-consent-manager' ),
									'fullscreen'  => __( 'Full-screen Overlay', 'vikookie-cookie-consent-manager' ),
								);
								$gccm_cur = get_option( 'gccm_banner_position', 'bottom_bar' );
								foreach ( $gccm_positions as $gccm_val => $gccm_label ) {
									printf( '<option value="%s"%s>%s</option>', esc_attr( $gccm_val ), selected( $gccm_cur, $gccm_val, false ), esc_html( $gccm_label ) );
								}
								?>
							</select>
						</div>
					</div>

					<!-- Theme -->
					<div class="gccm-form-row">
						<label for="gccm_banner_theme"><?php esc_html_e( 'Theme', 'vikookie-cookie-consent-manager' ); ?></label>
						<div>
							<select id="gccm_banner_theme" name="gccm_banner_theme" class="gccm-select">
								<?php
								$gccm_themes = array(
									'light'           => __( 'Light', 'vikookie-cookie-consent-manager' ),
									'dark'            => __( 'Dark', 'vikookie-cookie-consent-manager' ),
									'minimal'         => __( 'Minimal', 'vikookie-cookie-consent-manager' ),
									'glassmorphism'   => __( 'Glassmorphism', 'vikookie-cookie-consent-manager' ),
								);
								$gccm_cur = get_option( 'gccm_banner_theme', 'light' );
								foreach ( $gccm_themes as $gccm_val => $gccm_label ) {
									printf( '<option value="%s"%s>%s</option>', esc_attr( $gccm_val ), selected( $gccm_cur, $gccm_val, false ), esc_html( $gccm_label ) );
								}
								?>
							</select>
						</div>
					</div>

					<!-- Primary colour -->
					<div class="gccm-form-row">
						<label for="gccm_primary_color"><?php esc_html_e( 'Primary Colour', 'vikookie-cookie-consent-manager' ); ?></label>
						<div class="gccm-color-wrap">
							<input type="text" id="gccm_primary_color" name="gccm_primary_color" value="<?php echo esc_attr( get_option( 'gccm_primary_color', '#2563eb' ) ); ?>" class="gccm-color-input gccm-input">
						</div>
					</div>

					<!-- Title -->
					<div class="gccm-form-row">
						<label for="gccm_banner_title"><?php esc_html_e( 'Banner Title', 'vikookie-cookie-consent-manager' ); ?></label>
						<div>
							<input type="text" id="gccm_banner_title" name="gccm_banner_title" value="<?php echo esc_attr( get_option( 'gccm_banner_title', __( 'We value your privacy', 'vikookie-cookie-consent-manager' ) ) ); ?>" class="gccm-input">
						</div>
					</div>

					<!-- Description -->
					<div class="gccm-form-row">
						<label for="gccm_banner_description"><?php esc_html_e( 'Banner Text', 'vikookie-cookie-consent-manager' ); ?></label>
						<div>
							<textarea id="gccm_banner_description" name="gccm_banner_description" class="gccm-textarea" rows="3"><?php echo esc_textarea( get_option( 'gccm_banner_description', '' ) ); ?></textarea>
						</div>
					</div>

					<!-- Button text -->
					<div class="gccm-form-row">
						<label for="gccm_accept_all_text"><?php esc_html_e( 'Accept All Text', 'vikookie-cookie-consent-manager' ); ?></label>
						<input type="text" id="gccm_accept_all_text" name="gccm_accept_all_text" value="<?php echo esc_attr( get_option( 'gccm_accept_all_text', __( 'Accept All', 'vikookie-cookie-consent-manager' ) ) ); ?>" class="gccm-input">
					</div>
					<div class="gccm-form-row">
						<label for="gccm_reject_all_text"><?php esc_html_e( 'Reject All Text', 'vikookie-cookie-consent-manager' ); ?></label>
						<input type="text" id="gccm_reject_all_text" name="gccm_reject_all_text" value="<?php echo esc_attr( get_option( 'gccm_reject_all_text', __( 'Reject All', 'vikookie-cookie-consent-manager' ) ) ); ?>" class="gccm-input">
					</div>
					<div class="gccm-form-row">
						<label for="gccm_preferences_text"><?php esc_html_e( 'Manage Preferences Text', 'vikookie-cookie-consent-manager' ); ?></label>
						<input type="text" id="gccm_preferences_text" name="gccm_preferences_text" value="<?php echo esc_attr( get_option( 'gccm_preferences_text', __( 'Manage Preferences', 'vikookie-cookie-consent-manager' ) ) ); ?>" class="gccm-input">
					</div>

					<!-- Privacy URL -->
					<div class="gccm-form-row">
						<label for="gccm_privacy_url"><?php esc_html_e( 'Privacy Policy URL', 'vikookie-cookie-consent-manager' ); ?></label>
						<input type="url" id="gccm_privacy_url" name="gccm_privacy_url" value="<?php echo esc_url( get_option( 'gccm_privacy_url', get_privacy_policy_url() ) ); ?>" class="gccm-input">
					</div>

					<!-- Logo -->
					<div class="gccm-form-row">
						<label for="gccm_logo_url"><?php esc_html_e( 'Logo URL', 'vikookie-cookie-consent-manager' ); ?></label>
						<input type="url" id="gccm_logo_url" name="gccm_logo_url" value="<?php echo esc_url( get_option( 'gccm_logo_url', '' ) ); ?>" class="gccm-input" placeholder="https://…">
					</div>

					<div style="margin-top:20px;">
						<button type="submit" class="gccm-btn-primary">
							<?php esc_html_e( 'Save Banner Settings', 'vikookie-cookie-consent-manager' ); ?>
						</button>
					</div>
				</form>
			</div>
		</div>

		<!-- Live preview -->
		<div class="gccm-card" style="align-self:start;">
			<div class="gccm-card__header"><h2 class="gccm-card__title"><?php esc_html_e( 'Preview', 'vikookie-cookie-consent-manager' ); ?></h2></div>
			<div class="gccm-card__body">
				<div id="gccm-banner-preview" style="border:1px solid #e2e8f0;border-radius:8px;padding:16px;background:#f8fafc;">
					<p class="gccm-preview__title" style="font-weight:700;margin:0 0 6px;"><?php echo esc_html( get_option( 'gccm_banner_title', __( 'We value your privacy', 'vikookie-cookie-consent-manager' ) ) ); ?></p>
					<p class="gccm-preview__desc" style="font-size:13px;color:#64748b;margin:0 0 14px;"><?php echo esc_html( get_option( 'gccm_banner_description', '' ) ); ?></p>
					<div style="display:flex;gap:8px;flex-wrap:wrap;">
						<span class="gccm-preview__btn--primary" style="display:inline-block;padding:8px 16px;border-radius:6px;color:#fff;font-size:13px;font-weight:600;background:<?php echo esc_attr( get_option( 'gccm_primary_color', '#2563eb' ) ); ?>;">
							<?php echo esc_html( get_option( 'gccm_accept_all_text', __( 'Accept All', 'vikookie-cookie-consent-manager' ) ) ); ?>
						</span>
						<span style="display:inline-block;padding:8px 16px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;font-weight:600;">
							<?php echo esc_html( get_option( 'gccm_reject_all_text', __( 'Reject All', 'vikookie-cookie-consent-manager' ) ) ); ?>
						</span>
					</div>
				</div>
			</div>
		</div>

	</div>
</div>
