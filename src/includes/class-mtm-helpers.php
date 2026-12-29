<?php
/**
 * Shared helpers for Metronet Tag Manager 2.0.
 *
 * Pure validation and encoding helpers live here so unit tests can load this
 * file without bootstrapping WordPress.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || defined( 'MTM_UNIT_TEST' ) || exit;

/**
 * Stateless helpers used across modules.
 */
class MTM_Helpers {

	/**
	 * JSON flags used when printing dataLayer values inside a script tag.
	 *
	 * @return int
	 */
	public static function json_flags() {
		return JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
	}

	/**
	 * Encode a value for inline script output.
	 *
	 * @param mixed $data Value to encode.
	 * @return string
	 */
	public static function encode_json( $data ) {
		if ( function_exists( 'wp_json_encode' ) ) {
			$encoded = wp_json_encode( $data, self::json_flags() );
			return false === $encoded ? 'null' : $encoded;
		}
		$encoded = json_encode( $data, self::json_flags() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Unit tests run without WordPress.
		return false === $encoded ? 'null' : $encoded;
	}

	/**
	 * Whether a string is a GTM container ID.
	 *
	 * @param mixed $id Candidate ID.
	 * @return bool
	 */
	public static function is_valid_container_id( $id ) {
		return is_string( $id ) && (bool) preg_match( '/^GTM-[A-Z0-9]+$/', $id );
	}

	/**
	 * Sanitize a GTM container ID.
	 *
	 * @param mixed $id Raw ID.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_container_id( $id ) {
		if ( ! is_scalar( $id ) ) {
			return '';
		}
		$id = strtoupper( trim( (string) $id ) );
		return self::is_valid_container_id( $id ) ? $id : '';
	}

	/**
	 * Whether a value is a hostname suitable for server-side GTM.
	 *
	 * Accepts a bare hostname or an https URL. Rejects IPs, credentials, paths
	 * other than a trailing slash, query strings, and non-HTTPS schemes.
	 *
	 * @param mixed $value Candidate host or URL.
	 * @return bool
	 */
	public static function is_valid_sgtm_host( $value ) {
		$host = self::normalize_sgtm_host( $value );
		return '' !== $host;
	}

	/**
	 * Normalize a server-side GTM host to a lowercase hostname.
	 *
	 * @param mixed $value Raw host or https URL.
	 * @return string Empty string when invalid.
	 */
	public static function normalize_sgtm_host( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '#^https://#i', $value ) ) {
			$parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $value ) : parse_url( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Fallback for unit tests.
			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
				return '';
			}
			if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['query'] ) || ! empty( $parts['fragment'] ) ) {
				return '';
			}
			if ( isset( $parts['scheme'] ) && 'https' !== strtolower( $parts['scheme'] ) ) {
				return '';
			}
			$path = isset( $parts['path'] ) ? $parts['path'] : '';
			if ( '' !== $path && '/' !== $path ) {
				return '';
			}
			if ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] ) {
				return '';
			}
			$value = $parts['host'];
		} elseif ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $value ) ) {
			return '';
		}

		$value = strtolower( $value );
		$value = rtrim( $value, '.' );

		if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		if ( ! preg_match( '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $value ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * Limit a toggle to on or off.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_on_off( $value ) {
		return ( is_string( $value ) && 'on' === $value ) ? 'on' : 'off';
	}

	/**
	 * Limit a consent state to granted or denied.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_consent_value( $value ) {
		return ( is_string( $value ) && 'granted' === $value ) ? 'granted' : 'denied';
	}

	/**
	 * Sanitize a wait_for_update millisecond value.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_wait_for_update( $value ) {
		$wait = is_numeric( $value ) ? (int) $value : 0;
		if ( $wait < 0 ) {
			$wait = 0;
		}
		if ( $wait > 10000 ) {
			$wait = 10000;
		}
		return $wait;
	}

	/**
	 * Sanitize a comma-separated list of ISO region codes.
	 *
	 * @param mixed $value Raw list.
	 * @return string
	 */
	public static function sanitize_region_list( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$parts = preg_split( '/[\s,]+/', strtoupper( (string) $value ) );
		$clean = array();
		$parts = is_array( $parts ) ? $parts : array();
		foreach ( $parts as $part ) {
			if ( preg_match( '/^[A-Z]{2}(-[A-Z0-9]{1,3})?$/', $part ) ) {
				$clean[] = $part;
			}
		}
		return implode( ',', array_unique( $clean ) );
	}

	/**
	 * Sanitize a dataLayer event name.
	 *
	 * @param mixed $name Raw name.
	 * @return string
	 */
	public static function sanitize_event_name( $name ) {
		if ( ! is_scalar( $name ) ) {
			return '';
		}
		$name = strtolower( trim( (string) $name ) );
		$name = preg_replace( '/[^a-z0-9_]/', '_', $name );
		$name = preg_replace( '/_+/', '_', $name );
		$name = trim( $name, '_' );
		if ( strlen( $name ) > 40 ) {
			$name = substr( $name, 0, 40 );
		}
		return $name;
	}

	/**
	 * Keys that must never appear in exports, REST, or MCP payloads.
	 *
	 * @return string[]
	 */
	public static function secret_option_keys() {
		return array(
			'ai_api_key',
			'ai_openai_key',
			'ai_anthropic_key',
			'ai_gemini_key',
		);
	}

	/**
	 * Strip secrets from a settings array.
	 *
	 * @param array $options Settings.
	 * @return array
	 */
	public static function strip_secrets( $options ) {
		if ( ! is_array( $options ) ) {
			return array();
		}
		foreach ( self::secret_option_keys() as $key ) {
			unset( $options[ $key ] );
		}
		return $options;
	}

	/**
	 * Whether a purchase for this order was already sent.
	 *
	 * @param mixed $meta Stored order meta value.
	 * @return bool
	 */
	public static function purchase_already_tracked( $meta ) {
		return ( '1' === (string) $meta || 1 === $meta || true === $meta );
	}

	/**
	 * File extensions treated as downloads.
	 *
	 * @return string[]
	 */
	public static function download_extensions() {
		return array( 'pdf', 'zip', 'rar', '7z', 'gz', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'rtf', 'odt', 'ods', 'odp', 'mp3', 'mp4', 'wav', 'dmg', 'exe', 'apk' );
	}

	/**
	 * Build the standard GTM head snippet.
	 *
	 * @param string $container_id Valid container ID.
	 * @param string $host         Optional server-side host.
	 * @param string $nonce        Optional CSP nonce.
	 * @return string
	 */
	public static function gtm_head_snippet( $container_id, $host = '', $nonce = '' ) {
		$container_id = self::sanitize_container_id( $container_id );
		if ( '' === $container_id ) {
			return '';
		}
		$host       = self::normalize_sgtm_host( $host );
		$origin     = $host ? 'https://' . $host : 'https://www.googletagmanager.com';
		$nonce_attr = '';
		if ( is_string( $nonce ) && '' !== $nonce ) {
			$nonce_attr = ' nonce="' . htmlspecialchars( $nonce, ENT_QUOTES, 'UTF-8' ) . '"';
		}

		return "<!-- Google Tag Manager -->\n<script" . $nonce_attr . ">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':\nnew Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],\nj=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=\n'" . $origin . "/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);\n})(window,document,'script','dataLayer','" . $container_id . "');</script>\n<!-- End Google Tag Manager -->";
	}

	/**
	 * Build the standard GTM body noscript snippet.
	 *
	 * @param string $container_id Valid container ID.
	 * @param string $host         Optional server-side host.
	 * @return string
	 */
	public static function gtm_body_snippet( $container_id, $host = '' ) {
		$container_id = self::sanitize_container_id( $container_id );
		if ( '' === $container_id ) {
			return '';
		}
		$host   = self::normalize_sgtm_host( $host );
		$origin = $host ? 'https://' . $host : 'https://www.googletagmanager.com';

		return "<!-- Google Tag Manager (noscript) -->\n<noscript><iframe src=\"" . $origin . '/ns.html?id=' . $container_id . "\"\nheight=\"0\" width=\"0\" style=\"display:none;visibility:hidden\"></iframe></noscript>\n<!-- End Google Tag Manager (noscript) -->";
	}

	/**
	 * Rewrite googletagmanager.com hosts in a stored snippet.
	 *
	 * @param string $code Snippet HTML.
	 * @param string $host Server-side host.
	 * @return string
	 */
	public static function rewrite_snippet_host( $code, $host ) {
		$host = self::normalize_sgtm_host( $host );
		if ( ! is_string( $code ) || '' === $code || '' === $host ) {
			return is_string( $code ) ? $code : '';
		}
		return str_replace(
			array( 'https://www.googletagmanager.com', 'http://www.googletagmanager.com', '//www.googletagmanager.com' ),
			array( 'https://' . $host, 'https://' . $host, '//' . $host ),
			$code
		);
	}

	/**
	 * Allowed CMP platform slugs.
	 *
	 * @return string[]
	 */
	public static function cmp_platforms() {
		return array( 'auto', 'onetrust', 'cookiebot', 'cookieyes', 'complianz', 'wp_consent_api', 'custom' );
	}

	/**
	 * Sanitize a CMP platform slug.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_cmp_platform( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $value, self::cmp_platforms(), true ) ? $value : 'auto';
	}

	/**
	 * Sanitize the consent update mode.
	 *
	 * @param mixed $value Raw value.
	 * @return string send|defaults_only
	 */
	public static function sanitize_consent_update_mode( $value ) {
		return ( is_string( $value ) && 'defaults_only' === $value ) ? 'defaults_only' : 'send';
	}

	/**
	 * Sanitize a CMP category ID.
	 *
	 * @param mixed  $value    Raw ID.
	 * @param string $fallback Fallback when invalid.
	 * @return string
	 */
	public static function sanitize_cmp_category_id( $value, $fallback = '' ) {
		if ( ! is_scalar( $value ) ) {
			return $fallback;
		}
		$value = trim( (string) $value );
		if ( preg_match( '/^[A-Za-z0-9_-]+$/', $value ) ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * Sanitize a custom CMP data attribute name.
	 *
	 * @param mixed $value Raw attribute name.
	 * @return string
	 */
	public static function sanitize_cmp_data_attribute( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = strtolower( trim( (string) $value ) );
		return preg_match( '/^data-[a-z0-9-]+$/', $value ) ? $value : '';
	}

	/**
	 * Sanitize a custom browser event name.
	 *
	 * @param mixed $value Raw event name.
	 * @return string
	 */
	public static function sanitize_cmp_event_name( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		return preg_match( '/^[A-Za-z][A-Za-z0-9_.:-]{0,80}$/', $value ) ? $value : '';
	}

	/**
	 * Add attributes to script tags that do not already have them.
	 *
	 * @param string $html  HTML that may contain script tags.
	 * @param array  $attrs Attribute name => value. Empty value prints a boolean attribute.
	 * @return string
	 */
	public static function inject_script_attributes( $html, $attrs ) {
		if ( ! is_string( $html ) || '' === $html || ! is_array( $attrs ) || empty( $attrs ) ) {
			return is_string( $html ) ? $html : '';
		}

		$clean = array();
		foreach ( $attrs as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( ! preg_match( '/^data-[a-z0-9-]+$/', $name ) ) {
				continue;
			}
			$clean[ $name ] = is_scalar( $value ) ? (string) $value : '';
		}
		if ( empty( $clean ) ) {
			return $html;
		}

		return preg_replace_callback(
			'/<script\b([^>]*)>/i',
			function ( $matches ) use ( $clean ) {
				$extra = '';
				foreach ( $clean as $name => $value ) {
					if ( preg_match( '/\s' . preg_quote( $name, '/' ) . '(\s|=|$)/i', $matches[1] ) ) {
						continue;
					}
					if ( '' === $value ) {
						$extra .= ' ' . $name;
					} else {
						$extra .= ' ' . $name . '="' . htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ) . '"';
					}
				}
				return '<script' . $extra . $matches[1] . '>';
			},
			$html
		);
	}

	/**
	 * Add a CSP nonce attribute to script tags that do not already have one.
	 *
	 * @param string $html  HTML that may contain script tags.
	 * @param string $nonce Nonce value.
	 * @return string
	 */
	public static function inject_script_nonce( $html, $nonce ) {
		if ( ! is_string( $html ) || '' === $html || ! is_string( $nonce ) || '' === $nonce ) {
			return is_string( $html ) ? $html : '';
		}
		$escaped = htmlspecialchars( $nonce, ENT_QUOTES, 'UTF-8' );
		return preg_replace_callback(
			'/<script\b([^>]*)>/i',
			function ( $matches ) use ( $escaped ) {
				if ( preg_match( '/\snonce\s*=/i', $matches[1] ) ) {
					return $matches[0];
				}
				return '<script nonce="' . $escaped . '"' . $matches[1] . '>';
			},
			$html
		);
	}
}
