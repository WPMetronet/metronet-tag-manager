<?php
/**
 * Consent Mode v2 defaults, region defaults, and CMP bridges.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || defined( 'MTM_UNIT_TEST' ) || exit;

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
	 * Detect an active WordPress consent plugin.
	 *
	 * @return string Empty when none is detected.
	 */
	public static function detect_cmp() {
		if ( defined( 'CMPLZ_VERSION' ) || class_exists( 'COMPLIANZ' ) ) {
			return 'complianz';
		}
		if ( defined( 'CLI_VERSION' ) || function_exists( 'cookieyes_accepted' ) || class_exists( 'Cookie_Law_Info' ) ) {
			return 'cookieyes';
		}
		if ( defined( 'CYBOT_COOKIEBOT_VERSION' ) || class_exists( 'Cookiebot_WP' ) ) {
			return 'cookiebot';
		}
		if ( defined( 'WP_CONSENT_API_VERSION' ) || class_exists( 'WP_Consent_API' ) || function_exists( 'wp_has_consent' ) ) {
			return 'wp_consent_api';
		}
		return '';
	}

	/**
	 * Resolve the CMP platform, including auto-detect.
	 *
	 * @param array $options Plugin options.
	 * @return string
	 */
	public static function resolved_platform( $options ) {
		$platform = isset( $options['consent_cmp'] ) ? MTM_Helpers::sanitize_cmp_platform( $options['consent_cmp'] ) : 'auto';
		if ( 'auto' !== $platform ) {
			return $platform;
		}
		$detected = self::detect_cmp();
		return $detected ? $detected : 'auto';
	}

	/**
	 * Whether MetroNet should send consent updates.
	 *
	 * @param array $options Plugin options.
	 * @return bool
	 */
	public static function should_send_updates( $options ) {
		$mode = isset( $options['consent_update_mode'] ) ? MTM_Helpers::sanitize_consent_update_mode( $options['consent_update_mode'] ) : 'send';
		if ( 'defaults_only' === $mode ) {
			return false;
		}
		if ( isset( $options['consent_bridge'] ) && 'off' === $options['consent_bridge'] && empty( $options['consent_update_mode'] ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Whether a CMP already sends Consent Mode updates.
	 *
	 * @return bool
	 */
	public static function cmp_handles_consent_mode() {
		$detected = self::detect_cmp();
		return in_array( $detected, array( 'complianz', 'cookieyes' ), true );
	}

	/**
	 * Script attributes that keep a CMP from blocking the GTM loader.
	 *
	 * @param array $options Plugin options.
	 * @return array
	 */
	public static function script_ignore_attributes( $options ) {
		if ( empty( $options['consent_mode'] ) || 'on' !== $options['consent_mode'] ) {
			return array();
		}
		if ( empty( $options['consent_cmp_ignore'] ) || 'on' !== $options['consent_cmp_ignore'] ) {
			return array();
		}

		$platform = self::resolved_platform( $options );
		$attrs    = array();

		if ( in_array( $platform, array( 'onetrust', 'auto' ), true ) ) {
			$attrs['data-ot-ignore'] = '';
		}
		if ( in_array( $platform, array( 'cookiebot', 'auto' ), true ) ) {
			$attrs['data-cookieconsent'] = 'ignore';
		}
		if ( 'custom' === $platform ) {
			$custom = isset( $options['consent_custom_attr'] ) ? MTM_Helpers::sanitize_cmp_data_attribute( $options['consent_custom_attr'] ) : '';
			if ( '' !== $custom ) {
				$attrs[ $custom ] = 'ignore';
			}
		}

		return $attrs;
	}

	/**
	 * Add CMP ignore attributes to GTM script tags.
	 *
	 * @param string $html    Snippet HTML.
	 * @param array  $options Plugin options.
	 * @return string
	 */
	public static function apply_script_ignore_attributes( $html, $options ) {
		return MTM_Helpers::inject_script_attributes( $html, self::script_ignore_attributes( $options ) );
	}

	/**
	 * Enqueue the consent update bridge.
	 */
	public static function enqueue_bridge() {
		if ( ! MTM_Loader::should_track() ) {
			return;
		}
		$options = MTM_Loader::get_options();
		if ( empty( $options['consent_mode'] ) || 'on' !== $options['consent_mode'] ) {
			return;
		}

		$platform     = self::resolved_platform( $options );
		$send_updates = self::should_send_updates( $options );

		if ( $send_updates && in_array( $platform, array( 'complianz', 'cookieyes' ), true ) ) {
			$send_updates = false;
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
				'platform'     => $platform,
				'sendUpdates'  => $send_updates,
				'wpConsentApi' => function_exists( 'wp_has_consent' ) || defined( 'WP_CONSENT_API_VERSION' ) || class_exists( 'WP_Consent_API' ),
				'oneTrust'     => array(
					'analytics'  => isset( $options['consent_ot_analytics'] ) ? MTM_Helpers::sanitize_cmp_category_id( $options['consent_ot_analytics'], 'C0002' ) : 'C0002',
					'functional' => isset( $options['consent_ot_functional'] ) ? MTM_Helpers::sanitize_cmp_category_id( $options['consent_ot_functional'], 'C0003' ) : 'C0003',
					'ads'        => isset( $options['consent_ot_ads'] ) ? MTM_Helpers::sanitize_cmp_category_id( $options['consent_ot_ads'], 'C0004' ) : 'C0004',
				),
				'customEvent'  => isset( $options['consent_custom_event'] ) ? MTM_Helpers::sanitize_cmp_event_name( $options['consent_custom_event'] ) : '',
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
		if ( isset( $source['consent_cmp'] ) ) {
			$target['consent_cmp'] = MTM_Helpers::sanitize_cmp_platform( $source['consent_cmp'] );
		}
		if ( isset( $source['consent_update_mode'] ) ) {
			$target['consent_update_mode'] = MTM_Helpers::sanitize_consent_update_mode( $source['consent_update_mode'] );
			$target['consent_bridge']      = ( 'send' === $target['consent_update_mode'] ) ? 'on' : 'off';
		}
		if ( isset( $source['consent_cmp_ignore'] ) ) {
			$target['consent_cmp_ignore'] = MTM_Helpers::sanitize_on_off( $source['consent_cmp_ignore'] );
		}
		if ( isset( $source['consent_ot_analytics'] ) ) {
			$target['consent_ot_analytics'] = MTM_Helpers::sanitize_cmp_category_id( $source['consent_ot_analytics'], 'C0002' );
		}
		if ( isset( $source['consent_ot_functional'] ) ) {
			$target['consent_ot_functional'] = MTM_Helpers::sanitize_cmp_category_id( $source['consent_ot_functional'], 'C0003' );
		}
		if ( isset( $source['consent_ot_ads'] ) ) {
			$target['consent_ot_ads'] = MTM_Helpers::sanitize_cmp_category_id( $source['consent_ot_ads'], 'C0004' );
		}
		if ( isset( $source['consent_custom_event'] ) ) {
			$target['consent_custom_event'] = MTM_Helpers::sanitize_cmp_event_name( $source['consent_custom_event'] );
		}
		if ( isset( $source['consent_custom_attr'] ) ) {
			$target['consent_custom_attr'] = MTM_Helpers::sanitize_cmp_data_attribute( $source['consent_custom_attr'] );
		}
	}
}
