<?php
/**
 * Loads 2.0 modules and shared runtime helpers.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Module loader.
 */
class MTM_Loader {

	/**
	 * Cached options.
	 *
	 * @var array|null
	 */
	private static $options = null;

	/**
	 * Load module files and boot them.
	 */
	public static function boot() {
		$dir = __DIR__;
		require_once $dir . '/class-mtm-helpers.php';
		require_once $dir . '/class-mtm-gtm-export.php';
		require_once $dir . '/class-mtm-container.php';
		require_once $dir . '/class-mtm-consent.php';
		require_once $dir . '/class-mtm-events.php';
		require_once $dir . '/class-mtm-woocommerce.php';
		require_once $dir . '/class-mtm-health.php';
		require_once $dir . '/class-mtm-debug.php';
		require_once $dir . '/class-mtm-ai.php';
		require_once $dir . '/class-mtm-abilities.php';
		require_once $dir . '/class-mtm-admin.php';

		MTM_Container::init();
		MTM_Consent::init();
		MTM_Events::init();
		MTM_WooCommerce::init();
		MTM_Health::init();
		MTM_Debug::init();
		MTM_AI::init();
		MTM_Abilities::init();
		MTM_Admin::init();
	}

	/**
	 * Default values for 2.0 option keys.
	 *
	 * @return array
	 */
	public static function default_options() {
		return array(
			'container_id'            => '',
			'sgtm_domain'             => '',
			'csp_nonce'               => 'off',
			'exclude_roles'           => array(),
			'skip_staging'            => 'on',
			'block_custom_html'       => 'off',
			'consent_wait_for_update' => 500,
			'consent_region'          => '',
			'consent_region_defaults' => 'off',
			'consent_bridge'          => 'on',
			'consent_cmp'             => 'auto',
			'consent_update_mode'     => 'send',
			'consent_cmp_ignore'      => 'on',
			'consent_ot_analytics'    => 'C0002',
			'consent_ot_functional'   => 'C0003',
			'consent_ot_ads'          => 'C0004',
			'consent_custom_event'    => '',
			'consent_custom_attr'     => '',
			'event_forms'             => 'off',
			'event_outbound'          => 'off',
			'event_downloads'         => 'off',
			'event_phone'             => 'off',
			'event_email'             => 'off',
			'woo_events'              => 'off',
			'debug_panel'             => 'off',
			'ai_enabled'              => 'off',
			'ai_provider'             => 'openai',
			'ai_share_scan'           => 'off',
		);
	}

	/**
	 * Plugin options merged with defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		if ( null !== self::$options ) {
			return self::$options;
		}
		$plugin        = Metronet_Tag_Manager::get_instance();
		self::$options = $plugin->get_public_options();
		return self::$options;
	}

	/**
	 * Clear the options cache after a save.
	 */
	public static function flush_options() {
		self::$options = null;
	}

	/**
	 * Capability required to manage plugin settings.
	 *
	 * @return string
	 */
	public static function settings_capability() {
		return Metronet_Tag_Manager::get_instance()->get_public_settings_capability();
	}

	/**
	 * Whether the current request should print tracking.
	 *
	 * @return bool
	 */
	public static function should_track() {
		return MTM_Container::should_track();
	}

	/**
	 * Filterable CSP nonce for inline scripts.
	 *
	 * @return string
	 */
	public static function csp_nonce() {
		$options = self::get_options();
		if ( empty( $options['csp_nonce'] ) || 'on' !== $options['csp_nonce'] ) {
			return '';
		}
		/**
		 * Filters the CSP nonce printed on MetroNet inline scripts.
		 *
		 * @since 2.0.0
		 *
		 * @param string $nonce Nonce value. Empty string skips the attribute.
		 */
		$nonce = apply_filters( 'metronet_tag_manager_csp_nonce', '' );
		return is_string( $nonce ) ? $nonce : '';
	}

	/**
	 * Print an inline script with optional CSP nonce.
	 *
	 * @param string $javascript JavaScript source.
	 */
	public static function print_inline_script( $javascript ) {
		$nonce = self::csp_nonce();
		$attr  = $nonce ? ' nonce="' . esc_attr( $nonce ) . '"' : '';
		echo '<script' . $attr . '>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute escaped; body is plugin JS.
		echo $javascript; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded by callers with JSON hex flags.
		echo "\n</script>\n";
	}

	/**
	 * Read the separately stored AI API key.
	 *
	 * @return string
	 */
	public static function get_ai_api_key() {
		$plugin = Metronet_Tag_Manager::get_instance();
		$key    = $plugin->is_public_multisite() ? get_site_option( 'metronet_tag_manager_ai_key', '' ) : get_option( 'metronet_tag_manager_ai_key', '' );
		return is_string( $key ) ? $key : '';
	}

	/**
	 * Store the AI API key outside the exported settings array.
	 *
	 * @param string $key API key.
	 */
	public static function save_ai_api_key( $key ) {
		$plugin = Metronet_Tag_Manager::get_instance();
		$key    = is_string( $key ) ? trim( $key ) : '';
		if ( $plugin->is_public_multisite() ) {
			update_site_option( 'metronet_tag_manager_ai_key', $key );
		} else {
			update_option( 'metronet_tag_manager_ai_key', $key, false );
		}
	}

	/**
	 * Delete the stored AI API key.
	 */
	public static function delete_ai_api_key() {
		$plugin = Metronet_Tag_Manager::get_instance();
		if ( $plugin->is_public_multisite() ) {
			delete_site_option( 'metronet_tag_manager_ai_key' );
		} else {
			delete_option( 'metronet_tag_manager_ai_key' );
		}
	}
}
