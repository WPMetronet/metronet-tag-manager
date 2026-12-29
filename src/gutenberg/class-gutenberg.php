<?php
/**
 * Gutenberg class for Metronet Tag Manager
 *
 * @category Metronet Tag Manager
 * @package  Metronet Tag Manager
 * @author   Ronald Huereca <ronald@mediaron.com>
 * @license  GPL-2.0+
 * @link     https://github.com/WPMetronet/metronet-tag-manager
 *
 * @since 2.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block editor support: link format, dataLayer push block, and REST routes.
 */
class Metronet_Tag_Manager_Gutenberg {

	/**
	 * Hook block editor scripts, styles, blocks, and REST routes.
	 */
	public function __construct() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_assets', array( $this, 'add_gutenberg_styles' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'add_gutenberg_scripts' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes for per-post dataLayer variables.
	 */
	public function register_routes() {
		$id_args = array(
			'id' => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'validate_callback' => array( $this, 'rest_validate_post_id' ),
			),
		);

		register_rest_route(
			'metronet-tag-manager/v1',
			'/post-variables/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_post_variables' ),
					'permission_callback' => array( $this, 'rest_check_permissions' ),
					'args'                => $id_args,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'rest_save_post_variables' ),
					'permission_callback' => array( $this, 'rest_check_permissions' ),
					'args'                => array_merge(
						$id_args,
						array(
							'variables' => array(
								'type'     => 'array',
								'required' => true,
							),
						)
					),
				),
			)
		);
	}

	/**
	 * Validate a REST post ID.
	 *
	 * WordPress passes three arguments to validate_callback. is_numeric() accepts
	 * only one, which fatals on PHP 8.
	 *
	 * @param mixed           $value   Route parameter.
	 * @param WP_REST_Request $request Request object.
	 * @param string          $param   Parameter name.
	 * @return bool
	 */
	public function rest_validate_post_id( $value, $request, $param ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		unset( $request, $param );
		return is_numeric( $value ) && (int) $value > 0;
	}

	/**
	 * Return saved dataLayer variables for a post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function rest_get_post_variables( WP_REST_Request $request ) {
		$post_id   = (int) $request->get_param( 'id' );
		$variables = get_post_meta( $post_id, '_gtm_vars', true );
		return rest_ensure_response( is_array( $variables ) ? $variables : array() );
	}

	/**
	 * Save dataLayer variables for a post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_save_post_variables( WP_REST_Request $request ) {
		$post_id   = (int) $request->get_param( 'id' );
		$variables = $request->get_param( 'variables' );
		if ( ! is_array( $variables ) ) {
			return new WP_Error( 'invalid_variables', __( 'Variables must be an array.', 'metronet-tag-manager' ), array( 'status' => 400 ) );
		}

		$plugin    = Metronet_Tag_Manager::get_instance();
		$sanitized = array();
		foreach ( $variables as $var ) {
			if ( isset( $var['name'] ) && isset( $var['value'] ) ) {
				$sanitized[] = array(
					'name'  => $plugin->sanitize_variable_name( $var['name'] ),
					'value' => $plugin->sanitize_value( $var['value'] ),
				);
			}
		}
		update_post_meta( $post_id, '_gtm_vars', $sanitized );
		return rest_ensure_response( $sanitized );
	}

	/**
	 * Check that the current user can edit the requested post.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool
	 */
	public function rest_check_permissions( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Register the placeholder anchor block and the dataLayer push block.
	 */
	public function register_block() {
		register_block_type(
			'metronettagmanager/anchor',
			array(
				'attributes' => array(),
			)
		);
		register_block_type(
			'metronettagmanager/datalayer-push',
			array(
				'attributes'      => array(
					'buttonText' => array(
						'type'    => 'string',
						'default' => 'Click Me',
					),
					'eventName'  => array(
						'type'    => 'string',
						'default' => 'mtm_event',
					),
					'eventKey'   => array(
						'type'    => 'string',
						'default' => 'event',
					),
					'eventValue' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => array( $this, 'render_datalayer_push_block' ),
			)
		);
	}

	/**
	 * Render the dataLayer push button on the front end.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_datalayer_push_block( $attributes ) {
		$button_text = isset( $attributes['buttonText'] ) ? $attributes['buttonText'] : 'Click Me';
		$event_name  = isset( $attributes['eventName'] ) ? $attributes['eventName'] : 'mtm_event';
		$event_key   = isset( $attributes['eventKey'] ) ? $attributes['eventKey'] : 'event';
		$event_value = isset( $attributes['eventValue'] ) ? $attributes['eventValue'] : '';

		$payload = array(
			'event'    => $event_name,
			$event_key => $event_value,
		);
		$json    = wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$onclick = 'window.dataLayer=window.dataLayer||[];window.dataLayer.push(' . $json . ');';

		return sprintf(
			'<button type="button" class="mtm-datalayer-push" onclick="%s">%s</button>',
			esc_attr( $onclick ),
			esc_html( $button_text )
		);
	}

	/**
	 * Enqueue the built block editor script and stylesheet.
	 */
	public function add_gutenberg_scripts() {
		$script_path = Metronet_Tag_Manager::get_plugin_dir( 'js/gutenberg/main.js' );
		$style_path  = Metronet_Tag_Manager::get_plugin_dir( 'css/gutenberg.css' );
		$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : METRONET_TAG_MANAGER_VERISON;
		$style_ver   = file_exists( $style_path ) ? (string) filemtime( $style_path ) : METRONET_TAG_MANAGER_VERISON;

		$dependencies = array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-i18n', 'wp-rich-text', 'wp-block-editor', 'wp-editor' );

		wp_enqueue_script(
			'mtm_gutenberg',
			Metronet_Tag_Manager::get_plugin_url( 'js/gutenberg/main.js' ),
			$dependencies,
			$script_ver,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'mtm_gutenberg', 'metronet-tag-manager', Metronet_Tag_Manager::get_plugin_dir( 'languages' ) );
		}

		wp_localize_script(
			'mtm_gutenberg',
			'mtm_gutenberg',
			array(
				'rest_url' => esc_url_raw( rest_url() ),
			)
		);

		wp_enqueue_style(
			'mtm_gutenberg',
			Metronet_Tag_Manager::get_plugin_url( 'css/gutenberg.css' ),
			array(),
			$style_ver,
			'all'
		);
	}

	/**
	 * Front-end block styles. The editor stylesheet is loaded with the editor script.
	 */
	public function add_gutenberg_styles() {
	}
}
