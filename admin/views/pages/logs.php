<?php
/**
 * Admin view – Consent Logs
 *
 * @package GlobalCookieConsentManager
 * @var array $gccm_consents Paginated consent records.
 * @var int   $gccm_total    Total records.
 * @var int   $gccm_pages    Total pages.
 * @var int   $gccm_page     Current page.
 */

defined( 'ABSPATH' ) || exit;
if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have sufficient permissions.', 'vikookie-cookie-consent-manager' ) ); }
?>
<div class="wrap gccm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Consent Logs', 'vikookie-cookie-consent-manager' ); ?></h1>
	<hr class="wp-header-end">

	<div class="gccm-notice gccm-notice--info">
		<p>
			<?php
			printf(
				/* translators: %d: total consent records */
				esc_html__( 'Showing %d total consent records. Logs are stored anonymously (no personal data unless explicitly enabled in Settings).', 'vikookie-cookie-consent-manager' ),
				(int) $gccm_total
			);
			?>
		</p>
	</div>

	<div class="gccm-card">
		<div class="gccm-card__header">
			<h2><?php esc_html_e( 'Consent Records', 'vikookie-cookie-consent-manager' ); ?></h2>
			<div class="gccm-card__actions">
				<button type="button" class="button" id="gccm-export-csv" data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>">
					⬇ <?php esc_html_e( 'Export CSV', 'vikookie-cookie-consent-manager' ); ?>
				</button>
				<button type="button" class="button gccm-btn-danger" id="gccm-delete-all-logs"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>"
					data-confirm="<?php esc_attr_e( 'This will permanently delete all consent logs. Are you sure?', 'vikookie-cookie-consent-manager' ); ?>">
					🗑 <?php esc_html_e( 'Delete All Logs', 'vikookie-cookie-consent-manager' ); ?>
				</button>
			</div>
		</div>

		<?php if ( empty( $gccm_consents ) ) : ?>
			<p style="padding:20px;"><?php esc_html_e( 'No consent records found.', 'vikookie-cookie-consent-manager' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:160px"><?php esc_html_e( 'UUID', 'vikookie-cookie-consent-manager' ); ?></th>
						<th><?php esc_html_e( 'Categories', 'vikookie-cookie-consent-manager' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'Mode', 'vikookie-cookie-consent-manager' ); ?></th>
						<th style="width:80px"><?php esc_html_e( 'Version', 'vikookie-cookie-consent-manager' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'Country', 'vikookie-cookie-consent-manager' ); ?></th>
						<th style="width:160px"><?php esc_html_e( 'Date', 'vikookie-cookie-consent-manager' ); ?></th>
						<th style="width:80px"><?php esc_html_e( 'Action', 'vikookie-cookie-consent-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $gccm_consents as $gccm_consent ) : ?>
						<?php $gccm_cats = json_decode( $gccm_consent->categories_accepted ?? '[]', true ); ?>
						<tr>
							<td><code style="font-size:11px"><?php echo esc_html( substr( $gccm_consent->uuid, 0, 18 ) . '…' ); ?></code></td>
							<td>
								<?php if ( is_array( $gccm_cats ) ) : ?>
									<?php foreach ( $gccm_cats as $gccm_c ) : ?>
										<span class="gccm-badge gccm-badge--success"><?php echo esc_html( $gccm_c ); ?></span>
									<?php endforeach; ?>
								<?php else : ?>
									<span class="gccm-badge gccm-badge--neutral"><?php esc_html_e( 'None', 'vikookie-cookie-consent-manager' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $gccm_consent->consent_mode ?? '—' ); ?></td>
							<td><?php echo esc_html( $gccm_consent->policy_version ?? '—' ); ?></td>
							<td><?php echo esc_html( $gccm_consent->country_code ?? '—' ); ?></td>
							<td><?php echo esc_html( $gccm_consent->created_at ); ?></td>
							<td>
								<button type="button" class="button button-small gccm-delete-consent"
									data-uuid="<?php echo esc_attr( $gccm_consent->uuid ); ?>"
									data-nonce="<?php echo esc_attr( wp_create_nonce( 'gccm_admin_nonce' ) ); ?>">
									<?php esc_html_e( 'Delete', 'vikookie-cookie-consent-manager' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( $gccm_pages > 1 ) : ?>
				<div class="tablenav bottom">
					<div class="tablenav-pages">
						<?php
						echo wp_kses_post( paginate_links( [
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $gccm_page,
							'total'   => $gccm_pages,
						] ) );
						?>
					</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<?php wp_nonce_field( 'gccm_admin_nonce', 'gccm_nonce' ); ?>
</div>
