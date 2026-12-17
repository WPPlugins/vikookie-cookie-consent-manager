<?php
/**
 * Script Blocker – prevents non-essential scripts from executing until consent.
 * Works server-side (output buffering) for initial page load.
 * The JS counterpart handles dynamically injected scripts.
 *
 * @package GlobalCookieConsentManager\Frontend
 */

namespace GCCM\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Script_Blocker
 */
class Script_Blocker {

	/**
	 * Known tracking scripts and their category mappings.
	 * Keys are URL fragment patterns; values are category slugs.
	 * These are match patterns only: the plugin never requests these domains.
	 * They are compared with the src of scripts the site already outputs.
	 *
	 * @var array
	 */
	const KNOWN_SCRIPTS = array(
		// Analytics.
		'google-analytics.com/analytics.js'      => 'analytics',
		'google-analytics.com/ga.js'             => 'analytics',
		'googletagmanager.com/gtag/js'           => 'analytics',
		'googletagmanager.com/gtm.js'            => 'analytics',
		'clarity.ms'                             => 'analytics',
		'matomo'                                 => 'analytics',
		'hotjar.com'                             => 'analytics',

		// Marketing.
		'connect.facebook.net/en_US/fbevents.js' => 'marketing',
		'connect.facebook.net'                   => 'marketing',
		'googleadservices.com'                   => 'marketing',
		'google.com/pagead'                      => 'marketing',
		'snap.licdn.com/li.lms-analytics'        => 'marketing',
		'analytics.tiktok.com'                   => 'marketing',
		'ct.pinterest.com'                       => 'marketing',
		'static.ads-twitter.com'                 => 'marketing',

		// Functional / CRM.
		'js.hs-scripts.com'                      => 'functional',
		'widget.intercom.io'                     => 'functional',
		'js.driftt.com'                          => 'functional',

		// Media.
		'youtube.com/embed'                      => 'marketing',
		'youtu.be'                               => 'marketing',
		'player.vimeo.com'                       => 'functional',
	);

	/**
	 * Get the known-scripts pattern list, after the 'gccm_known_scripts' filter.
	 *
	 * Static so that other classes (e.g. Cookie_Scanner, which runs in admin and
	 * cron requests where this class is not loaded) can reuse the same map.
	 *
	 * @param string $url Optional URL being tested, passed to the filter.
	 * @return array URL-fragment => category-slug map.
	 */
	public static function get_known_scripts( $url = '' ) {
		/**
		 * Filters the known-scripts list.
		 *
		 * @since 1.0.0
		 * @param array  $known_scripts URL fragment → category map.
		 * @param string $url           URL being tested.
		 */
		return (array) apply_filters( 'gccm_known_scripts', self::KNOWN_SCRIPTS, $url );
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Use output buffering to process page HTML.
		add_action( 'template_redirect', array( $this, 'start_buffering' ) );
	}

	/**
	 * Start output buffering so we can process the final HTML.
	 * The buffer is explicitly closed in end_buffering() on the shutdown hook.
	 */
	public function start_buffering() {
		if ( is_admin() || ! Banner::should_display() ) {
			return;
		}

		// Compliance → "Block Scripts" off, or Information Only mode: nothing is held back.
		$geo     = gccm()->get( 'geo' );
		$mode    = $geo ? $geo->resolve_mode() : 'gdpr';
		$enabled = (bool) get_option( 'gccm_block_scripts', 1 ) && 'info_only' !== $mode;

		/**
		 * Filters whether script blocking is active for this request.
		 *
		 * @since 1.0.0
		 * @param bool $active Whether to block scripts.
		 */
		if ( ! apply_filters( 'gccm_script_blocking_enabled', $enabled ) ) {
			return;
		}

		ob_start();
		add_action( 'shutdown', array( $this, 'end_buffering' ), 0 );
	}

	/**
	 * Close the output buffer, process the HTML, and send it to the browser.
	 * Hooked to 'shutdown' with priority 0.
	 */
	public function end_buffering() {
		if ( ob_get_level() > 0 && ob_get_length() !== false ) {
			$html = ob_get_clean();
			echo $this->process_html( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the page's own HTML, with only matched tracker tags rewritten (their attributes escaped in the callbacks).
		}
	}

	/**
	 * Process the buffered HTML and neutralise non-consented scripts / iframes.
	 *
	 * We convert <script src="…"> that match known trackers into inert
	 * data-gccm-src attributes.  The frontend JS re-activates them after
	 * consent.
	 *
	 * @param string $html Full page HTML.
	 * @return string Processed HTML.
	 */
	public function process_html( $html ) {
		if ( empty( $html ) ) {
			return $html;
		}

		/**
		 * Allow early bail-out via filter.
		 *
		 * @since 1.0.0
		 * @param string $html Original HTML.
		 */
		$html = apply_filters( 'gccm_before_block_scripts', $html );

		// Block external <script src="…"> tags.
		$processed = preg_replace_callback(
			'/<script([^>]*)\bsrc=["\']([^"\']+)["\']([^>]*)>/i',
			array( $this, 'maybe_block_script_tag' ),
			$html
		);
		// preg_replace_callback() returns null on a regex error (e.g. backtrack limit); keep the page intact.
		$html = null === $processed ? $html : $processed;

		// Block <iframe src="…"> for YouTube / Vimeo / others.
		$processed = preg_replace_callback(
			'/<iframe([^>]*)\bsrc=["\']([^"\']+)["\']([^>]*)>/i',
			array( $this, 'maybe_block_iframe_tag' ),
			$html
		);

		return null === $processed ? $html : $processed;
	}

	/**
	 * Callback: decide whether a <script src> should be blocked.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	private function maybe_block_script_tag( $matches ) {
		$before_src = $matches[1];
		$src        = $matches[2];
		$after_src  = $matches[3];

		// Skip if already blocked.
		if ( false !== strpos( $before_src . $after_src, 'data-gccm-src' ) ) {
			return $matches[0];
		}

		$category = $this->get_category_for_url( $src );
		if ( null === $category ) {
			return $matches[0]; // Not a tracked script.
		}

		// Drop any existing type attribute: the browser honours the first one it sees.
		$strip_type = '/\stype=(["\'])[^"\']*\1/i';
		$before_src = preg_replace( $strip_type, '', $before_src );
		$after_src  = preg_replace( $strip_type, '', $after_src );

		// Return a neutralised tag that the JS engine can restore.
		return sprintf(
			'<script%s data-gccm-src="%s" data-gccm-category="%s" type="text/plain"%s>', // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- rewrites existing tag to type="text/plain"; not enqueuing a new script.
			$before_src,
			esc_attr( $src ),
			esc_attr( $category ),
			$after_src
		);
	}

	/**
	 * Callback: decide whether an <iframe src> should be blocked.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	private function maybe_block_iframe_tag( $matches ) {
		$before_src = $matches[1];
		$src        = $matches[2];
		$after_src  = $matches[3];

		if ( false !== strpos( $before_src . $after_src, 'data-gccm-src' ) ) {
			return $matches[0];
		}

		$category = $this->get_category_for_url( $src );
		if ( null === $category ) {
			return $matches[0];
		}

		return sprintf(
			'<iframe%s data-gccm-src="%s" data-gccm-category="%s" src="about:blank"%s>',
			$before_src,
			esc_attr( $src ),
			esc_attr( $category ),
			$after_src
		);
	}

	/**
	 * Match a URL against known tracking patterns and return the category.
	 *
	 * @param string $url Script or iframe URL.
	 * @return string|null Category slug or null if not matched.
	 */
	private function get_category_for_url( $url ) {
		foreach ( self::get_known_scripts( $url ) as $pattern => $category ) {
			if ( false !== strpos( $url, $pattern ) ) {
				return $category;
			}
		}

		return null;
	}
}
