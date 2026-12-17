<?php
/**
 * Admin view – Script Manager
 *
 * @package GlobalCookieConsentManager
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

use GCCM\Core\Options;

global $wpdb;
$gccm_scripts    = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}gccm_detected_scripts ORDER BY domain ASC, name ASC" ); // phpcs:ignore
$gccm_categories = Options::get_instance()->get_categories();
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Script Manager', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--info">
		<p>
			<?php esc_html_e( 'Scripts detected by the Cookie Scanner are listed here. Assign each script to the correct consent category to ensure it is blocked until the user gives consent.', 'vikookie-cookie-consent-manager' ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=gccm-scanner' ) ); ?>"><?php esc_html_e( 'Run a scan →', 'vikookie-cookie-consent-manager' ); ?></a>
		</p>
	</div>

	<?php if ( empty( $gccm_scripts ) ) : ?>
		<div class="gccm-card">
			<p style="padding:20px;text-align:center;">
				<?php esc_html_e( 'No scripts detected yet. Run the Cookie Scanner first.', 'vikookie-cookie-consent-manager' ); ?>
			</p>
		</div>
	<?php else : ?>
		<div class="gccm-card">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Script / Cookie Name', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Domain', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Type', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Detected Category', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Assigned Category', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Action', 'vikookie-cookie-consent-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $gccm_scripts as $gccm_script ) : ?>
						<tr data-id="<?php echo (int) $gccm_script->id; ?>">
							<td><strong><?php echo esc_html( $gccm_script->name ); ?></strong></td>
							<td><code><?php echo esc_html( $gccm_script->domain ); ?></code></td>
							<td>
								<span class="gccm-badge gccm-badge--info"><?php echo esc_html( $gccm_script->type ); ?></span>
							</td>
							<td>
								<span class="gccm-badge gccm-badge--neutral"><?php echo esc_html( $gccm_script->detected_category ); ?></span>
							</td>
							<td>
								<select class="gccm-script-category" data-id="<?php echo (int) $gccm_script->id; ?>">
									<option value=""><?php esc_html_e( '— Unassigned —', 'vikookie-cookie-consent-manager' ); ?></option>
									<?php foreach ( $gccm_categories as $gccm_slug => $cat ) : ?>
										<option value="<?php echo esc_attr( $gccm_slug ); ?>" <?php selected( $gccm_script->assigned_category ?? '', $gccm_slug ); ?>>
											<?php echo esc_html( $cat['name'] ?? $gccm_slug ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<button type="button" class="button button-small gccm-save-script-category"
									data-id="<?php echo (int) $gccm_script->id; ?>">
									<?php esc_html_e( 'Save', 'vikookie-cookie-consent-manager' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>
</div>
