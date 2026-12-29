<?php
/**
 * Automatic form and click dataLayer events.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end event tracking.
 */
class MTM_Events {

	/**
	 * Hook front-end assets.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Whether any click or form module is on.
	 *
	 * @param array $options Plugin options.
	 * @return bool
	 */
	public static function any_enabled( $options ) {
		$keys = array( 'event_forms', 'event_outbound', 'event_downloads', 'event_phone', 'event_email' );
		foreach ( $keys as $key ) {
			if ( isset( $options[ $key ] ) && 'on' === $options[ $key ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Enqueue the events script.
	 */
	public static function enqueue() {
		if ( ! MTM_Loader::should_track() ) {
			return;
		}
		$options = MTM_Loader::get_options();
		if ( ! self::any_enabled( $options ) ) {
			return;
		}

		wp_enqueue_script(
			'mtm-events',
			Metronet_Tag_Manager::get_plugin_url( 'js/mtm-events.js' ),
			array(),
			METRONET_TAG_MANAGER_VERISON,
			true
		);

		wp_localize_script(
			'mtm-events',
			'mtmEvents',
			array(
				'forms'       => ( isset( $options['event_forms'] ) && 'on' === $options['event_forms'] ),
				'outbound'    => ( isset( $options['event_outbound'] ) && 'on' === $options['event_outbound'] ),
				'downloads'   => ( isset( $options['event_downloads'] ) && 'on' === $options['event_downloads'] ),
				'phone'       => ( isset( $options['event_phone'] ) && 'on' === $options['event_phone'] ),
				'email'       => ( isset( $options['event_email'] ) && 'on' === $options['event_email'] ),
				'homeHost'    => wp_parse_url( home_url(), PHP_URL_HOST ),
				'extensions'  => MTM_Helpers::download_extensions(),
				'formPlugins' => array(
					'cf7'     => defined( 'WPCF7_VERSION' ),
					'wpforms' => function_exists( 'wpforms' ),
					'gforms'  => class_exists( 'GFForms' ),
				),
			)
		);
	}

	/**
	 * Sanitize event toggles.
	 *
	 * @param array $source Source values.
	 * @param array $target Target options.
	 */
	public static function sanitize_into( $source, &$target ) {
		$keys = array( 'event_forms', 'event_outbound', 'event_downloads', 'event_phone', 'event_email', 'woo_events', 'debug_panel' );
		foreach ( $keys as $key ) {
			if ( isset( $source[ $key ] ) ) {
				$target[ $key ] = MTM_Helpers::sanitize_on_off( $source[ $key ] );
			}
		}
	}
}
