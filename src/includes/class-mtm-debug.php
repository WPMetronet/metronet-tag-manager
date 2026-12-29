<?php
/**
 * Admin-only front-end dataLayer debug panel.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Debug panel.
 */
class MTM_Debug {

	/**
	 * Hook the panel.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueue the debug panel for administrators.
	 */
	public static function enqueue() {
		$options = MTM_Loader::get_options();
		if ( empty( $options['debug_panel'] ) || 'on' !== $options['debug_panel'] ) {
			return;
		}
		if ( ! current_user_can( MTM_Loader::settings_capability() ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_style(
			'mtm-debug',
			Metronet_Tag_Manager::get_plugin_url( 'css/mtm-debug.css' ),
			array(),
			METRONET_TAG_MANAGER_VERISON
		);
		wp_enqueue_script(
			'mtm-debug',
			Metronet_Tag_Manager::get_plugin_url( 'js/mtm-debug.js' ),
			array(),
			METRONET_TAG_MANAGER_VERISON,
			true
		);
	}
}
