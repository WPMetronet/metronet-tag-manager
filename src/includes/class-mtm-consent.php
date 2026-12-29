<?php
/**
 * Consent Mode v2 defaults, region defaults, and CMP bridges.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Consent Mode output and update bridges.
 */
class MTM_Consent {

	/**
	 * Consent keys used by the plugin.
	 *
	 * @return string[]
	 */
	public static function keys() {
		return array(
			'analytics_storage',
			'ad_storage',
			'ad_user_data',
			'ad_personalization',
			'functionality_storage',
			'personalization_storage',
			'security_storage',
		);
	}

	/**
	 * Hook the front-end consent bridge.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_bridge' ) );
	}

	/**
	 * Build default consent states from options.
	 *
	 * @param array $options Plugin options.
	 * @return array
	 */
	public static function default_states( $options ) {
		$states = array();
		foreach ( self::keys() as $key ) {
			$raw            = isset( $options[ 'consent_' . $key ] ) ? $options[ 'consent_' . $key ] : 'denied';
			$states[ $key ] = MTM_Helpers::sanitize_consent_value( $raw );
		}
		$wait = isset( $options['consent_wait_for_update'] ) ? MTM_Helpers::sanitize_wait_for_update( $options['consent_wait_for_update'] ) : 0;
		if ( $wait > 0 ) {
			$states['wait_for_update'] = $wait;
		}
		return $states;
	}

	/**
	 * Print consent default commands.
	 *
	 * @param array $options Plugin options.
	 */
	public static function print_defaults( $options ) {
		if ( empty( $options['consent_mode'] ) || 'on' !== $options['consent_mode'] ) {
			return;
		}

		$states = self::default_states( $options );
		$js     = "window.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\n";
		$js    .= 'gtag(\'consent\', \'default\', ' . MTM_Helpers::encode_json( $states ) . ");\n";

		if ( ! empty( $options['consent_region_defaults'] ) && 'on' === $options['consent_region_defaults'] ) {
			$regions = isset( $options['consent_region'] ) ? MTM_Helpers::sanitize_region_list( $options['consent_region'] ) : '';
			if ( '' !== $regions ) {
				$region_states           = $states;
				$region_states['region'] = explode( ',', $regions );
				$js                     .= 'gtag(\'consent\', \'default\', ' . MTM_Helpers::encode_json( $region_states ) . ");\n";
			}
		}

		MTM_Loader::print_inline_script( $js );
	}

	/**
	 * Whether a CMP already sends Consent Mode updates.
	 *
	 * @return bool
	 */
	public static function cmp_handles_consent_mode() {
		if ( defined( 'CMPLZ_VERSION' ) || class_exists( 'COMPLIANZ' ) ) {
			return true;
		}
		if ( defined( 'CLI_VERSION' ) || function_exists( 'cookieyes_accepted' ) || class_exists( 'Cookie_Law_Info' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Enqueue the consent update bridge when it will not conflict with a CMP.
	 */
	public static function enqueue_bridge() {
		if ( ! MTM_Loader::should_track() ) {
			return;
		}
		$options = MTM_Loader::get_options();
		if ( empty( $options['consent_mode'] ) || 'on' !== $options['consent_mode'] ) {
			return;
		}
		if ( empty( $options['consent_bridge'] ) || 'on' !== $options['consent_bridge'] ) {
			return;
		}
		if ( self::cmp_handles_consent_mode() ) {
			return;
		}

		wp_enqueue_script(
			'mtm-consent-bridge',
			Metronet_Tag_Manager::get_plugin_url( 'js/mtm-consent.js' ),
			array(),
			METRONET_TAG_MANAGER_VERISON,
			true
		);
		wp_localize_script(
			'mtm-consent-bridge',
			'mtmConsent',
			array(
				'wpConsentApi' => function_exists( 'wp_has_consent' ) || defined( 'WP_CONSENT_API_VERSION' ) || class_exists( 'WP_Consent_API' ),
			)
		);
	}

	/**
	 * Sanitize consent 2.0 fields.
	 *
	 * @param array $source Source values.
	 * @param array $target Target options.
	 */
	public static function sanitize_into( $source, &$target ) {
		if ( isset( $source['consent_wait_for_update'] ) ) {
			$target['consent_wait_for_update'] = MTM_Helpers::sanitize_wait_for_update( $source['consent_wait_for_update'] );
		}
		if ( isset( $source['consent_region'] ) ) {
			$target['consent_region'] = MTM_Helpers::sanitize_region_list( $source['consent_region'] );
		}
		if ( isset( $source['consent_region_defaults'] ) ) {
			$target['consent_region_defaults'] = MTM_Helpers::sanitize_on_off( $source['consent_region_defaults'] );
		}
		if ( isset( $source['consent_bridge'] ) ) {
			$target['consent_bridge'] = MTM_Helpers::sanitize_on_off( $source['consent_bridge'] );
		}
	}
}
