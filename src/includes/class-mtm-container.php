<?php
/**
 * Container ID, server-side GTM, loading guards, and per-post disable.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Container and loading controls.
 */
class MTM_Container {

	/**
	 * Whether body output already ran this request.
	 *
	 * @var bool
	 */
	private static $tracked_decision = null;

	/**
	 * Hook per-post controls.
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'save_post_toggle' ), 10, 1 );
	}

	/**
	 * Whether GTM and related tracking should load.
	 *
	 * @return bool
	 */
	public static function should_track() {
		if ( null !== self::$tracked_decision ) {
			return self::$tracked_decision;
		}

		$options = MTM_Loader::get_options();

		if ( isset( $options['exclude_logged_in'] ) && 'on' === $options['exclude_logged_in'] && is_user_logged_in() ) {
			self::$tracked_decision = false;
			return false;
		}
		if ( isset( $options['exclude_mobile'] ) && 'on' === $options['exclude_mobile'] && wp_is_mobile() ) {
			self::$tracked_decision = false;
			return false;
		}

		if ( isset( $options['skip_staging'] ) && 'on' === $options['skip_staging'] && function_exists( 'wp_get_environment_type' ) ) {
			$env = wp_get_environment_type();
			if ( in_array( $env, array( 'local', 'development', 'staging' ), true ) ) {
				self::$tracked_decision = false;
				return false;
			}
		}

		if ( is_user_logged_in() && ! empty( $options['exclude_roles'] ) && is_array( $options['exclude_roles'] ) ) {
			$user = wp_get_current_user();
			if ( $user && ! empty( $user->roles ) ) {
				foreach ( $user->roles as $role ) {
					if ( in_array( $role, $options['exclude_roles'], true ) ) {
						self::$tracked_decision = false;
						return false;
					}
				}
			}
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			if ( $post_id && '1' === (string) get_post_meta( $post_id, '_mtm_disable_gtm', true ) ) {
				self::$tracked_decision = false;
				return false;
			}
		}

		/**
		 * Filters whether MetroNet should load tracking on this request.
		 *
		 * @since 2.0.0
		 *
		 * @param bool $track Whether to track.
		 */
		self::$tracked_decision = (bool) apply_filters( 'metronet_tag_manager_should_track', true );
		return self::$tracked_decision;
	}

	/**
	 * Resolve the head snippet, generating it from the container ID when needed.
	 *
	 * @param string $stored_code Stored custom head snippet.
	 * @return string
	 */
	public static function resolve_head_snippet( $stored_code ) {
		$options = MTM_Loader::get_options();
		$code    = is_string( $stored_code ) ? $stored_code : '';
		$id      = isset( $options['container_id'] ) ? MTM_Helpers::sanitize_container_id( $options['container_id'] ) : '';
		$host    = isset( $options['sgtm_domain'] ) ? MTM_Helpers::normalize_sgtm_host( $options['sgtm_domain'] ) : '';

		if ( '' === trim( $code ) && '' !== $id ) {
			$code = MTM_Helpers::gtm_head_snippet( $id, $host, MTM_Loader::csp_nonce() );
		} else {
			$code = MTM_Helpers::rewrite_snippet_host( $code, $host );
			$code = MTM_Helpers::inject_script_nonce( $code, MTM_Loader::csp_nonce() );
		}

		return $code;
	}

	/**
	 * Resolve the body snippet.
	 *
	 * @param string $stored_code Stored custom body snippet.
	 * @return string
	 */
	public static function resolve_body_snippet( $stored_code ) {
		$options = MTM_Loader::get_options();
		$code    = is_string( $stored_code ) ? $stored_code : '';
		$id      = isset( $options['container_id'] ) ? MTM_Helpers::sanitize_container_id( $options['container_id'] ) : '';
		$host    = isset( $options['sgtm_domain'] ) ? MTM_Helpers::normalize_sgtm_host( $options['sgtm_domain'] ) : '';

		if ( '' === trim( $code ) && '' !== $id ) {
			$code = MTM_Helpers::gtm_body_snippet( $id, $host );
		} else {
			$code = MTM_Helpers::rewrite_snippet_host( $code, $host );
		}

		return $code;
	}

	/**
	 * JavaScript that pushes gtm.blocklist when custom HTML tags are blocked.
	 *
	 * @return string
	 */
	public static function blocklist_script() {
		$options = MTM_Loader::get_options();
		if ( empty( $options['block_custom_html'] ) || 'on' !== $options['block_custom_html'] ) {
			return '';
		}
		$payload = array(
			'gtm.blocklist' => array( 'customScripts', 'customPixels', 'html' ),
		);
		return 'window.dataLayer = window.dataLayer || [];' . "\n" . 'window.dataLayer.push(' . MTM_Helpers::encode_json( $payload ) . ');';
	}

	/**
	 * Save the per-post disable toggle.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_post_toggle( $post_id ) {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['mtm_save_post'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['mtm_save_post'] ) );
		if ( ! wp_verify_nonce( $nonce, plugin_basename( Metronet_Tag_Manager::get_instance()->get_plugin_file() ) ) ) {
			return;
		}

		$disable = isset( $_POST['mtm_disable_gtm'] ) ? '1' : '0';
		if ( '1' === $disable ) {
			update_post_meta( $post_id, '_mtm_disable_gtm', '1' );
		} else {
			delete_post_meta( $post_id, '_mtm_disable_gtm' );
		}
	}

	/**
	 * Render the per-post disable checkbox in the meta box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function render_post_toggle( $post_id ) {
		$disabled = '1' === (string) get_post_meta( $post_id, '_mtm_disable_gtm', true );
		echo '<p><label><input type="checkbox" name="mtm_disable_gtm" value="1" ' . checked( $disabled, true, false ) . ' /> ';
		echo esc_html__( 'Disable Google Tag Manager on this post or page', 'metronet-tag-manager' );
		echo '</label></p>';
	}

	/**
	 * Sanitize 2.0 container fields from a posted or imported array.
	 *
	 * @param array $source Source values.
	 * @param array $target Target options, modified in place.
	 */
	public static function sanitize_into( $source, &$target ) {
		if ( isset( $source['container_id'] ) ) {
			$target['container_id'] = MTM_Helpers::sanitize_container_id( $source['container_id'] );
		}
		if ( isset( $source['sgtm_domain'] ) ) {
			$target['sgtm_domain'] = MTM_Helpers::normalize_sgtm_host( $source['sgtm_domain'] );
		}
		if ( isset( $source['csp_nonce'] ) ) {
			$target['csp_nonce'] = MTM_Helpers::sanitize_on_off( $source['csp_nonce'] );
		}
		if ( isset( $source['skip_staging'] ) ) {
			$target['skip_staging'] = MTM_Helpers::sanitize_on_off( $source['skip_staging'] );
		}
		if ( isset( $source['block_custom_html'] ) ) {
			$target['block_custom_html'] = MTM_Helpers::sanitize_on_off( $source['block_custom_html'] );
		}
		if ( isset( $source['exclude_roles'] ) && is_array( $source['exclude_roles'] ) ) {
			$roles = array();
			foreach ( $source['exclude_roles'] as $role ) {
				$role = sanitize_key( $role );
				if ( '' !== $role ) {
					$roles[] = $role;
				}
			}
			$target['exclude_roles'] = array_values( array_unique( $roles ) );
		} elseif ( isset( $source['exclude_roles'] ) ) {
			$target['exclude_roles'] = array();
		}
	}
}
