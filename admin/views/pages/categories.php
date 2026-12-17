<?php
/**
 * Admin view – Consent Categories
 *
 * @package GlobalCookieConsentManager
 * @var array $gccm_categories  Category objects from Options.
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }

use GCCM\Core\Options;

$gccm_categories = Options::get_instance()->get_categories();
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Consent Categories', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--info">
		<p><?php esc_html_e( 'Categories define the types of cookies used on your site. The "Essential" category is always active and cannot be removed. You can add unlimited custom categories.', 'vikookie-cookie-consent-manager' ); ?></p>
	</div>

	<div class="gccm-card" id="gccm-categories-manager">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Cookie Categories', 'vikookie-cookie-consent-manager' ); ?></h2>
			<button type="button" class="button button-primary" id="gccm-add-category">
				+ <?php esc_html_e( 'Add Category', 'vikookie-cookie-consent-manager' ); ?>
			</button>
		</div>

		<table class="wp-list-table widefat fixed striped gccm-categories-table">
			<thead>
				<tr>
					<th style="width:40px"></th>
					<th><?php esc_html_e( 'Name', 'vikookie-cookie-consent-manager' ); ?></th>
					<th><?php esc_html_e( 'Slug', 'vikookie-cookie-consent-manager' ); ?></th>
					<th><?php esc_html_e( 'Description', 'vikookie-cookie-consent-manager' ); ?></th>
					<th><?php esc_html_e( 'Required', 'vikookie-cookie-consent-manager' ); ?></th>
					<th><?php esc_html_e( 'Default', 'vikookie-cookie-consent-manager' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'vikookie-cookie-consent-manager' ); ?></th>
				</tr>
			</thead>
			<tbody id="gccm-categories-list">
				<?php if ( empty( $gccm_categories ) ) : ?>
					<tr class="gccm-no-items">
						<td colspan="7"><?php esc_html_e( 'No categories found. Add one above.', 'vikookie-cookie-consent-manager' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $gccm_categories as $gccm_slug => $cat ) : ?>
						<tr data-slug="<?php echo esc_attr( $gccm_slug ); ?>">
							<td class="gccm-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'vikookie-cookie-consent-manager' ); ?>">☰</td>
							<td><strong><?php echo esc_html( $cat['name'] ?? $gccm_slug ); ?></strong></td>
							<td><code><?php echo esc_html( $gccm_slug ); ?></code></td>
							<td><?php echo esc_html( $cat['description'] ?? '' ); ?></td>
							<td>
								<?php if ( ! empty( $cat['required'] ) ) : ?>
									<span class="gccm-badge gccm-badge--success"><?php esc_html_e( 'Yes', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php else : ?>
									<span class="gccm-badge gccm-badge--neutral"><?php esc_html_e( 'No', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $cat['default'] ) ) : ?>
									<span class="gccm-badge gccm-badge--info"><?php esc_html_e( 'On', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php else : ?>
									<span class="gccm-badge gccm-badge--neutral"><?php esc_html_e( 'Off', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( empty( $cat['required'] ) ) : ?>
									<button type="button" class="button button-small gccm-edit-category"
										data-slug="<?php echo esc_attr( $gccm_slug ); ?>"
										data-name="<?php echo esc_attr( $cat['name'] ?? '' ); ?>"
										data-description="<?php echo esc_attr( $cat['description'] ?? '' ); ?>"
										data-default="<?php echo empty( $cat['default'] ) ? '0' : '1'; ?>">
										<?php esc_html_e( 'Edit', 'vikookie-cookie-consent-manager' ); ?>
									</button>
									<button type="button" class="button button-small gccm-delete-category"
										data-slug="<?php echo esc_attr( $gccm_slug ); ?>">
										<?php esc_html_e( 'Delete', 'vikookie-cookie-consent-manager' ); ?>
									</button>
								<?php else : ?>
									<span class="description"><?php esc_html_e( 'Protected', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<div id="gccm-category-form" class="gccm-inline-form" style="display:none;">
			<h3 id="gccm-category-form-title"><?php esc_html_e( 'Add Category', 'vikookie-cookie-consent-manager' ); ?></h3>
			<input type="hidden" id="gccm-edit-slug" value="">
			<table class="form-table">
				<tr>
					<th><label for="gccm-cat-name"><?php esc_html_e( 'Name', 'vikookie-cookie-consent-manager' ); ?> <span class="required">*</span></label></th>
					<td><input type="text" id="gccm-cat-name" class="regular-text" required></td>
				</tr>
				<tr>
					<th><label for="gccm-cat-slug"><?php esc_html_e( 'Slug', 'vikookie-cookie-consent-manager' ); ?> <span class="required">*</span></label></th>
					<td>
						<input type="text" id="gccm-cat-slug" class="regular-text" pattern="[a-z0-9_\-]+" required>
						<p class="description"><?php esc_html_e( 'Lowercase letters, numbers, hyphens, underscores only.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="gccm-cat-desc"><?php esc_html_e( 'Description', 'vikookie-cookie-consent-manager' ); ?></label></th>
					<td><textarea id="gccm-cat-desc" class="large-text" rows="3"></textarea></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Default State', 'vikookie-cookie-consent-manager' ); ?></th>
					<td>
						<label>
							<input type="checkbox" id="gccm-cat-default" value="1">
							<?php esc_html_e( 'Enabled by default (opt-out)', 'vikookie-cookie-consent-manager' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'For GDPR compliance, leave unchecked (opt-in). Only use for CCPA opt-out models.', 'vikookie-cookie-consent-manager' ); ?></p>
					</td>
				</tr>
			</table>
			<div class="gccm-form-actions">
				<button type="button" class="button button-primary" id="gccm-save-category"><?php esc_html_e( 'Save Category', 'vikookie-cookie-consent-manager' ); ?></button>
				<button type="button" class="button" id="gccm-cancel-category"><?php esc_html_e( 'Cancel', 'vikookie-cookie-consent-manager' ); ?></button>
			</div>
		</div>
	</div>

	<p class="submit">
		<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>
	</p>
</div>
