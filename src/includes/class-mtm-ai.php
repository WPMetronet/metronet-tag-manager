<?php
/**
 * Optional AI tracking assistant with a site-owned API key.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || defined( 'MTM_UNIT_TEST' ) || exit;

/**
 * Site scanner, event suggester, and GTM JSON draft.
 */
class MTM_AI {

	/**
	 * Register AJAX handlers.
	 */
	public static function init() {
		add_action( 'wp_ajax_mtm_ai_scan', array( __CLASS__, 'ajax_scan' ) );
		add_action( 'wp_ajax_mtm_ai_suggest', array( __CLASS__, 'ajax_suggest' ) );
		add_action( 'wp_ajax_mtm_download_container', array( __CLASS__, 'ajax_download_container' ) );
	}

	/**
	 * Scan the site locally. No form values or user data.
	 *
	 * @return array
	 */
	public static function scan_site() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$network = (array) get_site_option( 'active_sitewide_plugins', array() );
			$active  = array_unique( array_merge( $active, array_keys( $network ) ) );
		}

		$plugins = array();
		foreach ( $active as $plugin_file ) {
			$plugins[] = sanitize_text_field( $plugin_file );
		}

		$detected = array(
			'contact_form_7' => defined( 'WPCF7_VERSION' ) || in_array( 'contact-form-7/wp-contact-form-7.php', $active, true ),
			'wpforms'        => function_exists( 'wpforms' ) || in_array( 'wpforms-lite/wpforms.php', $active, true ) || in_array( 'wpforms/wpforms.php', $active, true ),
			'gravity_forms'  => class_exists( 'GFForms' ) || in_array( 'gravityforms/gravityforms.php', $active, true ),
			'woocommerce'    => class_exists( 'WooCommerce' ),
			'complianz'      => defined( 'CMPLZ_VERSION' ),
			'cookieyes'      => defined( 'CLI_VERSION' ) || class_exists( 'Cookie_Law_Info' ),
			'wp_consent_api' => defined( 'WP_CONSENT_API_VERSION' ) || class_exists( 'WP_Consent_API' ),
		);

		$counts = wp_count_posts( 'post' );
		$pages  = wp_count_posts( 'page' );

		return array(
			'site_name'   => get_bloginfo( 'name' ),
			'home_host'   => wp_parse_url( home_url(), PHP_URL_HOST ),
			'plugins'     => $plugins,
			'detected'    => $detected,
			'post_count'  => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'page_count'  => isset( $pages->publish ) ? (int) $pages->publish : 0,
			'theme'       => wp_get_theme()->get( 'Name' ),
			'environment' => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production',
		);
	}

	/**
	 * AJAX: return the local scan.
	 */
	public static function ajax_scan() {
		self::guard_ajax( 'mtm_ai_scan' );
		wp_send_json_success( self::scan_site() );
	}

	/**
	 * AJAX: ask the configured provider for event suggestions.
	 */
	public static function ajax_suggest() {
		self::guard_ajax( 'mtm_ai_suggest' );

		$options = MTM_Loader::get_options();
		if ( empty( $options['ai_enabled'] ) || 'on' !== $options['ai_enabled'] ) {
			wp_send_json_error( array( 'message' => __( 'Turn on the AI assistant first.', 'metronet-tag-manager' ) ), 400 );
		}
		if ( empty( $options['ai_share_scan'] ) || 'on' !== $options['ai_share_scan'] ) {
			wp_send_json_error( array( 'message' => __( 'Allow sending the local site scan to your AI provider first.', 'metronet-tag-manager' ) ), 400 );
		}

		$request = isset( $_POST['request'] ) ? sanitize_textarea_field( wp_unslash( $_POST['request'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in guard_ajax().
		if ( strlen( $request ) > 2000 ) {
			$request = substr( $request, 0, 2000 );
		}

		$scan   = self::scan_site();
		$result = self::suggest( $request, $scan );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		set_transient( 'mtm_ai_last_suggestions_' . get_current_user_id(), $result, HOUR_IN_SECONDS );
		wp_send_json_success( $result );
	}

	/**
	 * Download a GTM container JSON file.
	 */
	public static function ajax_download_container() {
		if ( ! current_user_can( MTM_Loader::settings_capability() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'metronet-tag-manager' ) );
		}
		check_ajax_referer( 'mtm_download_container' );

		$extra = array();
		if ( isset( $_GET['source'] ) && 'ai' === sanitize_key( wp_unslash( $_GET['source'] ) ) ) {
			$stored = get_transient( 'mtm_ai_last_suggestions_' . get_current_user_id() );
			if ( is_array( $stored ) && isset( $stored['events'] ) ) {
				$extra = $stored['events'];
			}
		}

		$container = MTM_GTM_Export::build_container( MTM_Loader::get_options(), $extra );
		$filename  = 'metronet-gtm-container-' . gmdate( 'Y-m-d' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $container, JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Ask the selected provider for structured suggestions.
	 *
	 * @param string $request Admin request.
	 * @param array  $scan    Local scan.
	 * @return array|WP_Error
	 */
	public static function suggest( $request, $scan ) {
		$schema_hint = 'Return JSON only with this shape: {"summary":"string","events":[{"event":"snake_case_name","reason":"string","variables":["var_name"]}]} . Use GA4-style event names. Never include personal data, emails, phone numbers, or form field values. Do not suggest Custom HTML tags.';
		$prompt      = "You help configure Google Tag Manager for a WordPress site.\n" . $schema_hint . "\nSite scan:\n" . wp_json_encode( $scan ) . "\nAdmin request:\n" . ( $request ? $request : 'Suggest useful events for this site.' );

		$raw = self::complete( $prompt );
		if ( is_wp_error( $raw ) ) {
			return $raw;
		}

		$parsed = self::parse_suggestions( $raw );
		if ( empty( $parsed['events'] ) ) {
			return new WP_Error( 'mtm_ai_parse', __( 'The AI response did not include usable event suggestions.', 'metronet-tag-manager' ) );
		}
		return $parsed;
	}

	/**
	 * Call WP AI Client or a BYO provider.
	 *
	 * @param string $prompt Prompt text.
	 * @return string|WP_Error
	 */
	public static function complete( $prompt ) {
		$options  = MTM_Loader::get_options();
		$provider = isset( $options['ai_provider'] ) ? $options['ai_provider'] : 'openai';

		if ( 'wp_ai_client' === $provider && function_exists( 'wp_ai_client_prompt' ) ) {
			$builder = wp_ai_client_prompt( $prompt );
			if ( is_object( $builder ) && method_exists( $builder, 'generate_text' ) ) {
				$text = $builder->generate_text();
				if ( is_wp_error( $text ) ) {
					return $text;
				}
				return is_string( $text ) ? $text : '';
			}
		}

		$key = MTM_Loader::get_ai_api_key();
		if ( '' === $key ) {
			return new WP_Error( 'mtm_ai_key', __( 'Add an API key for the selected AI provider.', 'metronet-tag-manager' ) );
		}

		if ( 'anthropic' === $provider ) {
			return self::request_anthropic( $key, $prompt );
		}
		if ( 'gemini' === $provider ) {
			return self::request_gemini( $key, $prompt );
		}
		return self::request_openai( $key, $prompt );
	}

	/**
	 * Parse and validate model output.
	 *
	 * @param string $raw Model text.
	 * @return array
	 */
	public static function parse_suggestions( $raw ) {
		$raw = is_string( $raw ) ? trim( $raw ) : '';
		if ( preg_match( '/\{.*\}/s', $raw, $matches ) ) {
			$raw = $matches[0];
		}
		$data = json_decode( $raw, true );
		$out  = array(
			'summary' => '',
			'events'  => array(),
		);
		if ( ! is_array( $data ) ) {
			return $out;
		}
		if ( isset( $data['summary'] ) && is_string( $data['summary'] ) ) {
			$out['summary'] = sanitize_text_field( $data['summary'] );
		}
		if ( empty( $data['events'] ) || ! is_array( $data['events'] ) ) {
			return $out;
		}
		foreach ( $data['events'] as $event ) {
			if ( ! is_array( $event ) ) {
				continue;
			}
			$name = isset( $event['event'] ) ? MTM_Helpers::sanitize_event_name( $event['event'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$vars = array();
			if ( isset( $event['variables'] ) && is_array( $event['variables'] ) ) {
				foreach ( $event['variables'] as $var ) {
					$var = MTM_Helpers::sanitize_event_name( $var );
					if ( '' !== $var ) {
						$vars[] = $var;
					}
				}
			}
			$out['events'][] = array(
				'event'     => $name,
				'reason'    => isset( $event['reason'] ) ? sanitize_text_field( $event['reason'] ) : '',
				'variables' => $vars,
			);
			if ( count( $out['events'] ) >= 20 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * OpenAI chat completions.
	 *
	 * @param string $key    API key.
	 * @param string $prompt Prompt.
	 * @return string|WP_Error
	 */
	private static function request_openai( $key, $prompt ) {
		$response = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'    => 'gpt-4o-mini',
						'messages' => array(
							array(
								'role'    => 'user',
								'content' => $prompt,
							),
						),
					)
				),
			)
		);
		return self::read_openai_like( $response );
	}

	/**
	 * Anthropic messages API.
	 *
	 * @param string $key    API key.
	 * @param string $prompt Prompt.
	 * @return string|WP_Error
	 */
	private static function request_anthropic( $key, $prompt ) {
		$response = wp_remote_post(
			'https://api.anthropic.com/v1/messages',
			array(
				'timeout' => 30,
				'headers' => array(
					'x-api-key'         => $key,
					'anthropic-version' => '2023-06-01',
					'Content-Type'      => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'      => 'claude-3-5-haiku-latest',
						'max_tokens' => 1200,
						'messages'   => array(
							array(
								'role'    => 'user',
								'content' => $prompt,
							),
						),
					)
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['content'][0]['text'] ) ) {
			return (string) $body['content'][0]['text'];
		}
		return new WP_Error( 'mtm_ai_http', __( 'The Anthropic API did not return text.', 'metronet-tag-manager' ) );
	}

	/**
	 * Google Gemini generateContent.
	 *
	 * @param string $key    API key.
	 * @param string $prompt Prompt.
	 * @return string|WP_Error
	 */
	private static function request_gemini( $key, $prompt ) {
		$url      = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . rawurlencode( $key );
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'contents' => array(
							array(
								'parts' => array(
									array( 'text' => $prompt ),
								),
							),
						),
					)
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['candidates'][0]['content']['parts'][0]['text'] ) ) {
			return (string) $body['candidates'][0]['content']['parts'][0]['text'];
		}
		return new WP_Error( 'mtm_ai_http', __( 'The Gemini API did not return text.', 'metronet-tag-manager' ) );
	}

	/**
	 * Read an OpenAI-style response.
	 *
	 * @param array|WP_Error $response HTTP response.
	 * @return string|WP_Error
	 */
	private static function read_openai_like( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['choices'][0]['message']['content'] ) ) {
			return (string) $body['choices'][0]['message']['content'];
		}
		return new WP_Error( 'mtm_ai_http', __( 'The OpenAI API did not return text.', 'metronet-tag-manager' ) );
	}

	/**
	 * Capability and nonce check for AI AJAX.
	 *
	 * @param string $nonce_action Nonce action.
	 */
	private static function guard_ajax( $nonce_action ) {
		if ( ! current_user_can( MTM_Loader::settings_capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'metronet-tag-manager' ) ), 403 );
		}
		check_ajax_referer( $nonce_action );
	}

	/**
	 * Sanitize AI settings. The API key is stored separately.
	 *
	 * @param array $source Source values.
	 * @param array $target Target options.
	 */
	public static function sanitize_into( $source, &$target ) {
		if ( isset( $source['ai_enabled'] ) ) {
			$target['ai_enabled'] = MTM_Helpers::sanitize_on_off( $source['ai_enabled'] );
		}
		if ( isset( $source['ai_share_scan'] ) ) {
			$target['ai_share_scan'] = MTM_Helpers::sanitize_on_off( $source['ai_share_scan'] );
		}
		if ( isset( $source['ai_provider'] ) ) {
			$allowed               = array( 'openai', 'anthropic', 'gemini', 'wp_ai_client' );
			$provider              = sanitize_key( $source['ai_provider'] );
			$target['ai_provider'] = in_array( $provider, $allowed, true ) ? $provider : 'openai';
		}
	}
}
