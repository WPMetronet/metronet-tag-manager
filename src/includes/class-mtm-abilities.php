<?php
/**
 * Read-only WordPress Abilities for MCP clients.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers abilities when the Abilities API is present.
 */
class MTM_Abilities {

	/**
	 * Hook registration.
	 */
	public static function init() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Register the ability category.
	 */
	public static function register_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			'metronet-tag-manager',
			array(
				'label'       => __( 'Metronet Tag Manager', 'metronet-tag-manager' ),
				'description' => __( 'Read-only tracking setup, events, and health checks.', 'metronet-tag-manager' ),
			)
		);
	}

	/**
	 * Register read-only abilities.
	 */
	public static function register_abilities() {
		$meta = array(
			'annotations'  => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			'public'       => true,
			'show_in_rest' => true,
		);

		wp_register_ability(
			'metronet-tag-manager/get-tracking-config',
			array(
				'label'               => __( 'Get tracking configuration', 'metronet-tag-manager' ),
				'description'         => __( 'Returns MetroNet Tag Manager settings without secrets, snippets that may contain IDs only, and without personal data.', 'metronet-tag-manager' ),
				'category'            => 'metronet-tag-manager',
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'get_tracking_config' ),
				'permission_callback' => array( __CLASS__, 'can_inspect' ),
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'metronet-tag-manager/get-enabled-events',
			array(
				'label'               => __( 'Get enabled events', 'metronet-tag-manager' ),
				'description'         => __( 'Lists automatic dataLayer events that are turned on.', 'metronet-tag-manager' ),
				'category'            => 'metronet-tag-manager',
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'get_enabled_events' ),
				'permission_callback' => array( __CLASS__, 'can_inspect' ),
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			'metronet-tag-manager/get-health-check',
			array(
				'label'               => __( 'Get tracking health check', 'metronet-tag-manager' ),
				'description'         => __( 'Runs the local MetroNet health check and returns pass, warn, fail, or unknown results.', 'metronet-tag-manager' ),
				'category'            => 'metronet-tag-manager',
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => array( __CLASS__, 'get_health_check' ),
				'permission_callback' => array( __CLASS__, 'can_inspect' ),
				'meta'                => $meta,
			)
		);
	}

	/**
	 * Administrators only.
	 *
	 * @return bool
	 */
	public static function can_inspect() {
		return current_user_can( MTM_Loader::settings_capability() );
	}

	/**
	 * Tracking config without secrets or raw snippets.
	 *
	 * @return array
	 */
	public static function get_tracking_config() {
		$options = MTM_Helpers::strip_secrets( MTM_Loader::get_options() );
		return array(
			'version'             => METRONET_TAG_MANAGER_VERISON,
			'container_id'        => isset( $options['container_id'] ) ? $options['container_id'] : '',
			'has_head_snippet'    => ! empty( $options['code_head'] ),
			'has_body_snippet'    => ! empty( $options['code'] ),
			'sgtm_domain'         => isset( $options['sgtm_domain'] ) ? $options['sgtm_domain'] : '',
			'consent_mode'        => isset( $options['consent_mode'] ) ? $options['consent_mode'] : 'off',
			'consent_cmp'         => isset( $options['consent_cmp'] ) ? $options['consent_cmp'] : 'auto',
			'consent_update_mode' => isset( $options['consent_update_mode'] ) ? $options['consent_update_mode'] : 'send',
			'skip_staging'        => isset( $options['skip_staging'] ) ? $options['skip_staging'] : 'off',
			'exclude_logged_in'   => isset( $options['exclude_logged_in'] ) ? $options['exclude_logged_in'] : 'off',
			'exclude_mobile'      => isset( $options['exclude_mobile'] ) ? $options['exclude_mobile'] : 'off',
			'exclude_roles'       => isset( $options['exclude_roles'] ) && is_array( $options['exclude_roles'] ) ? $options['exclude_roles'] : array(),
			'block_custom_html'   => isset( $options['block_custom_html'] ) ? $options['block_custom_html'] : 'off',
			'ai_enabled'          => isset( $options['ai_enabled'] ) ? $options['ai_enabled'] : 'off',
			'ai_provider'         => isset( $options['ai_provider'] ) ? $options['ai_provider'] : '',
			'ai_key_set'          => '' !== MTM_Loader::get_ai_api_key(),
		);
	}

	/**
	 * Enabled events.
	 *
	 * @return array
	 */
	public static function get_enabled_events() {
		$options = MTM_Loader::get_options();
		return array(
			'events' => MTM_GTM_Export::enabled_events( $options ),
		);
	}

	/**
	 * Health check.
	 *
	 * @return array
	 */
	public static function get_health_check() {
		return MTM_Health::public_report();
	}
}
