<?php
/**
 * Frontend Banner – enqueues assets and renders the consent banner.
 *
 * @package GlobalCookieConsentManager\Frontend
 */

namespace GCCM\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Banner
 */
class Banner {

	/**
	 * Banner positions that cover the page and so behave as a modal dialog.
	 *
	 * @var string[]
	 */
	const MODAL_POSITIONS = array( 'center_modal', 'fullscreen' );

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer',          array( $this, 'render_banner' ) );
		add_action( 'wp_head',            array( $this, 'inject_inline_config' ), 1 );
	}

	/**
	 * Whether the banner (and script blocking) applies to the current request.
	 *
	 * Honours Settings → Enable Plugin, Exclude Admin Users and Excluded Pages.
	 *
	 * @return bool
	 */
	public static function should_display() {
		$show = true;

		if ( ! get_option( 'gccm_plugin_enabled', 1 ) ) {
			$show = false;
		} elseif ( is_feed() || is_robots() || is_trackback() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			$show = false;
		} elseif ( get_option( 'gccm_exclude_admins', 1 ) && current_user_can( 'manage_options' ) ) {
			$show = false;
		} else {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$path        = untrailingslashit( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) );
			foreach ( (array) get_option( 'gccm_excluded_pages', array() ) as $excluded ) {
				$excluded = untrailingslashit( (string) wp_parse_url( trim( $excluded ), PHP_URL_PATH ) );
				if ( '' !== $excluded && $path === $excluded ) {
					$show = false;
					break;
				}
			}
		}

		/**
		 * Filters whether the consent banner is shown on this request.
		 *
		 * @since 1.0.1
		 * @param bool $show Whether to show the banner.
		 */
		return (bool) apply_filters( 'gccm_should_display_banner', $show );
	}

	/**
	 * Enqueue frontend CSS and JS.
	 */
	public function enqueue_assets() {
		if ( ! self::should_display() ) {
			return;
		}

		wp_enqueue_style(
			'gccm-banner',
			GCCM_PLUGIN_URL . 'assets/css/banner.css',
			array(),
			GCCM_VERSION
		);

		wp_enqueue_script(
			'gccm-banner',
			GCCM_PLUGIN_URL . 'assets/js/banner.js',
			array(),  // No jQuery dependency.
			GCCM_VERSION,
			true
		);

		wp_localize_script( 'gccm-banner', 'gccmData', $this->get_js_config() );
	}

	/**
	 * Build the JS configuration object passed to the frontend.
	 *
	 * @return array
	 */
	private function get_js_config() {
		$options = gccm()->get( 'options' );
		$geo     = gccm()->get( 'geo' );
		$cc      = $geo ? $geo->get_country_code() : null;
		$mode    = $geo ? $geo->resolve_mode() : get_option( 'gccm_default_consent_mode', 'gdpr' );

		/**
		 * Filters the consent mode resolved for this visitor.
		 *
		 * @since 1.0.0
		 * @param string      $mode Resolved consent mode.
		 * @param string|null $cc   Country code.
		 */
		$mode = apply_filters( 'gccm_resolved_consent_mode', $mode, $cc );

		$config = array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'gccm_nonce' ),
			'mode'          => sanitize_key( $mode ),
			'categories'    => $options ? $options->get_categories() : array(),
			'banner'        => $options ? $options->get_banner_config() : array(),
			'consent'       => $options ? $options->get_consent_config() : array(),
			'gcmV2Enabled'  => (bool) get_option( 'gccm_gcm_v2_enabled', true ),
			'countryCode'   => $cc,
			'version'       => GCCM_VERSION,
			'policyVersion' => get_option( 'gccm_policy_version', '1.0' ),
			'i18n'          => $this->get_i18n_strings(),
		);

		/**
		 * Filters extra keys added to the frontend config (used by the GCM v2 integration).
		 *
		 * @since 1.0.0
		 * @param array $config Frontend config.
		 */
		return apply_filters( 'gccm_js_config_extra', $config );
	}

	/**
	 * Print Google Consent Mode v2 defaults as early as possible (<head>).
	 * They must run BEFORE GTM / GA, so this is printed at wp_head priority 1
	 * through wp_print_inline_script_tag() rather than enqueued.
	 */
	public function inject_inline_config() {
		if ( ! (bool) get_option( 'gccm_gcm_v2_enabled', true ) || ! self::should_display() ) {
			return;
		}

		// Default states chosen on the Consent Mode settings page.
		$signals = array(
			'ad_storage'              => 'denied',
			'analytics_storage'       => 'denied',
			'ad_user_data'            => 'denied',
			'ad_personalization'      => 'denied',
			'functionality_storage'   => 'denied',
			'personalization_storage' => 'denied',
			'security_storage'        => 'granted',
		);
		foreach ( $signals as $signal => $default ) {
			$value              = get_option( 'gccm_gcm_default_' . $signal, $default );
			$signals[ $signal ] = in_array( $value, array( 'granted', 'denied' ), true ) ? $value : $default;
		}
		$signals['wait_for_update'] = 500;

		$js  = "window.dataLayer = window.dataLayer || [];\n";
		$js .= "function gtag(){dataLayer.push(arguments);}\n";
		$js .= "gtag('consent', 'default', " . wp_json_encode( $signals ) . ");\n";
		$js .= "gtag('set', 'ads_data_redaction', true);\n";
		$js .= "gtag('set', 'url_passthrough', true);\n";

		wp_print_inline_script_tag( $js, array( 'id' => 'gccm-gcm-defaults' ) );
	}

	/**
	 * Render the banner HTML in the footer.
	 */
	public function render_banner() {
		$options = gccm()->get( 'options' );
		if ( ! $options || ! self::should_display() ) {
			return;
		}
		$config = $options->get_banner_config();

		/**
		 * Fires before the consent banner is rendered.
		 *
		 * @since 1.0.0
		 * @param array $config Banner configuration.
		 */
		do_action( 'gccm_before_banner', $config );

		$position = sanitize_key( $config['position'] );
		$theme    = sanitize_key( $config['theme'] );
		$is_modal = in_array( $position, self::MODAL_POSITIONS, true );

		$wrap_classes = implode( ' ', array_map( 'sanitize_html_class', array(
			'gccm-banner',
			'gccm-position-' . $position,
			'gccm-theme-' . $theme,
		) ) );

		$primary_color = sanitize_hex_color( $config['primary_color'] ) ?: '#2563eb';
		?>
		<div
			id="gccm-consent-banner"
			class="<?php echo esc_attr( $wrap_classes ); ?>"
			role="<?php echo esc_attr( $is_modal ? 'dialog' : 'region' ); ?>"
			<?php if ( $is_modal ) : ?>aria-modal="true"<?php endif; ?>
			aria-labelledby="gccm-banner-title"
			aria-describedby="gccm-banner-description"
			data-modal="<?php echo esc_attr( $is_modal ? '1' : '0' ); ?>"
			hidden
			style="--gccm-primary: <?php echo esc_attr( $primary_color ); ?>;"
		>
			<div class="gccm-banner__inner">

				<?php if ( ! empty( $config['logo_url'] ) ) : ?>
				<div class="gccm-banner__logo">
					<img src="<?php echo esc_url( $config['logo_url'] ); ?>" alt="<?php esc_attr_e( 'Site logo', 'vikookie-cookie-consent-manager' ); ?>" loading="lazy">
				</div>
				<?php endif; ?>

				<div class="gccm-banner__content">
					<h2 id="gccm-banner-title" class="gccm-banner__title">
						<?php echo esc_html( $config['title'] ); ?>
					</h2>
					<p id="gccm-banner-description" class="gccm-banner__description">
						<?php echo esc_html( $config['description'] ); ?>
						<?php if ( ! empty( $config['privacy_url'] ) ) : ?>
							<a href="<?php echo esc_url( $config['privacy_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="gccm-banner__privacy-link">
								<?php esc_html_e( 'Learn more', 'vikookie-cookie-consent-manager' ); ?>
							</a>
						<?php endif; ?>
					</p>
				</div>

				<div class="gccm-banner__actions">
					<button type="button" id="gccm-accept-all" class="gccm-btn gccm-btn--primary" data-action="accept-all">
						<?php echo esc_html( $config['accept_all_text'] ); ?>
					</button>
					<button type="button" id="gccm-reject-all" class="gccm-btn gccm-btn--secondary" data-action="reject-all">
						<?php echo esc_html( $config['reject_all_text'] ); ?>
					</button>
					<button type="button" id="gccm-preferences" class="gccm-btn gccm-btn--ghost" data-action="manage-preferences">
						<?php echo esc_html( $config['preferences_text'] ); ?>
					</button>
				</div>

			</div><!-- .gccm-banner__inner -->
		</div><!-- #gccm-consent-banner -->

		<!-- Preferences Modal -->
		<div
			id="gccm-preferences-modal"
			class="gccm-modal gccm-theme-<?php echo esc_attr( $theme ); ?>"
			role="dialog"
			aria-modal="true"
			aria-labelledby="gccm-modal-title"
			hidden
			style="--gccm-primary: <?php echo esc_attr( $primary_color ); ?>;"
		>
			<div class="gccm-modal__overlay" data-action="close-modal"></div>
			<div class="gccm-modal__container">
				<div class="gccm-modal__header">
					<h2 id="gccm-modal-title"><?php esc_html_e( 'Cookie Preferences', 'vikookie-cookie-consent-manager' ); ?></h2>
					<button type="button" class="gccm-modal__close" aria-label="<?php esc_attr_e( 'Close preferences', 'vikookie-cookie-consent-manager' ); ?>" data-action="close-modal">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>

				<div class="gccm-modal__body" id="gccm-categories-container">
					<!-- Injected by JS from gccmData.categories -->
				</div>

				<div class="gccm-modal__footer">
					<button type="button" id="gccm-save-preferences" class="gccm-btn gccm-btn--primary" data-action="save-preferences">
						<?php esc_html_e( 'Save My Preferences', 'vikookie-cookie-consent-manager' ); ?>
					</button>
					<button type="button" class="gccm-btn gccm-btn--secondary" data-action="accept-all">
						<?php echo esc_html( $config['accept_all_text'] ); ?>
					</button>
					<button type="button" class="gccm-btn gccm-btn--ghost" data-action="reject-all">
						<?php echo esc_html( $config['reject_all_text'] ); ?>
					</button>
				</div>
			</div>
		</div><!-- #gccm-preferences-modal -->

		<!-- CCPA "Do Not Sell" floating link (rendered only for CCPA mode by JS) -->
		<div id="gccm-ccpa-bar" class="gccm-ccpa-bar" hidden>
			<button type="button" id="gccm-do-not-sell" class="gccm-ccpa-bar__link" data-action="do-not-sell">
				<?php echo esc_html( $options->get( 'ccpa_link_text', __( 'Do Not Sell or Share My Personal Information', 'vikookie-cookie-consent-manager' ) ) ); ?>
			</button>
		</div>
		<?php

		/**
		 * Fires after the consent banner HTML has been output.
		 *
		 * @since 1.0.0
		 */
		do_action( 'gccm_after_banner' );
	}

	/**
	 * Build internationalisation strings for JS.
	 *
	 * @return array
	 */
	private function get_i18n_strings() {
		return array(
			'alwaysEnabled'    => __( 'Always enabled', 'vikookie-cookie-consent-manager' ),
			'enabled'          => __( 'Enabled', 'vikookie-cookie-consent-manager' ),
			'disabled'         => __( 'Disabled', 'vikookie-cookie-consent-manager' ),
			'saveSuccess'      => __( 'Your preferences have been saved.', 'vikookie-cookie-consent-manager' ),
			'saveError'        => __( 'There was a problem saving your preferences. Please try again.', 'vikookie-cookie-consent-manager' ),
			'optOutSuccess'    => __( 'Your opt-out preference has been recorded.', 'vikookie-cookie-consent-manager' ),
			'noCategoriesText' => __( 'No cookie categories configured.', 'vikookie-cookie-consent-manager' ),
		);
	}
}
