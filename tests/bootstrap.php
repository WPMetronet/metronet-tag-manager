<?php
/**
 * Lightweight bootstrap for unit tests that do not need WordPress.
 *
 * @package Metronet_Tag_Manager
 */

define( 'MTM_UNIT_TEST', true );

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Minimal sanitizer for unit tests.
	 *
	 * @param string $str Input.
	 * @return string
	 */
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * Minimal wp_json_encode stand-in.
	 *
	 * @param mixed $data  Data.
	 * @param int   $flags JSON flags.
	 * @return string|false
	 */
	function wp_json_encode( $data, $flags = 0 ) {
		return json_encode( $data, $flags );
	}
}

require_once dirname( __DIR__ ) . '/src/includes/class-mtm-helpers.php';
require_once dirname( __DIR__ ) . '/src/includes/class-mtm-gtm-export.php';
require_once dirname( __DIR__ ) . '/src/includes/class-mtm-ai.php';
require_once dirname( __DIR__ ) . '/src/includes/class-mtm-consent.php';
