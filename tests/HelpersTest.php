<?php
/**
 * Helper, container JSON, WooCommerce dedupe, and secret stripping tests.
 *
 * @package Metronet_Tag_Manager
 */

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for 2.0 helpers.
 */
class HelpersTest extends TestCase {

	/**
	 * DataLayer encoding must hex-escape script-breaking characters.
	 */
	public function test_datalayer_json_hex_escaping() {
		$encoded = MTM_Helpers::encode_json(
			array(
				'title' => '</script><script>alert(1)</script>',
			)
		);
		$this->assertStringNotContainsString( '</script>', $encoded );
		$this->assertStringContainsString( '\\u003C', $encoded );
		$this->assertStringContainsString( '\\u003E', $encoded );
	}

	/**
	 * Container IDs must match GTM- plus alphanumeric characters.
	 */
	public function test_container_id_validation() {
		$this->assertTrue( MTM_Helpers::is_valid_container_id( 'GTM-ABC1234' ) );
		$this->assertSame( 'GTM-ABC1234', MTM_Helpers::sanitize_container_id( 'gtm-abc1234' ) );
		$this->assertSame( '', MTM_Helpers::sanitize_container_id( 'UA-123' ) );
		$this->assertSame( '', MTM_Helpers::sanitize_container_id( 'GTM-<script>' ) );
	}

	/**
	 * Server-side hosts must be HTTPS hostnames.
	 */
	public function test_sgtm_host_validation() {
		$this->assertSame( 'sgtm.example.com', MTM_Helpers::normalize_sgtm_host( 'https://sgtm.example.com' ) );
		$this->assertSame( 'sgtm.example.com', MTM_Helpers::normalize_sgtm_host( 'sgtm.example.com' ) );
		$this->assertSame( '', MTM_Helpers::normalize_sgtm_host( 'http://sgtm.example.com' ) );
		$this->assertSame( '', MTM_Helpers::normalize_sgtm_host( 'https://127.0.0.1' ) );
		$this->assertSame( '', MTM_Helpers::normalize_sgtm_host( 'https://user:pass@sgtm.example.com' ) );
	}

	/**
	 * Generated snippets use the container ID and optional custom host.
	 */
	public function test_generated_snippets() {
		$head = MTM_Helpers::gtm_head_snippet( 'GTM-TEST123', 'sgtm.example.com', 'abc123' );
		$this->assertStringContainsString( 'GTM-TEST123', $head );
		$this->assertStringContainsString( 'https://sgtm.example.com/gtm.js', $head );
		$this->assertStringContainsString( 'nonce="abc123"', $head );

		$body = MTM_Helpers::gtm_body_snippet( 'GTM-TEST123', '' );
		$this->assertStringContainsString( 'https://www.googletagmanager.com/ns.html?id=GTM-TEST123', $body );
	}

	/**
	 * GTM container JSON includes variables, triggers, and GA4 tags.
	 */
	public function test_gtm_container_json_generation() {
		$options   = array(
			'container_id'    => 'GTM-TEST123',
			'event_forms'     => 'on',
			'event_outbound'  => 'on',
			'event_downloads' => 'off',
			'event_phone'     => 'off',
			'event_email'     => 'off',
			'woo_events'      => 'on',
		);
		$container = MTM_GTM_Export::build_container( $options );
		$this->assertSame( 2, $container['exportFormatVersion'] );
		$this->assertNotEmpty( $container['containerVersion']['variable'] );
		$this->assertNotEmpty( $container['containerVersion']['trigger'] );
		$this->assertNotEmpty( $container['containerVersion']['tag'] );

		$tag_names = array();
		foreach ( $container['containerVersion']['tag'] as $tag ) {
			$tag_names[] = $tag['name'];
			$this->assertSame( 'gaawe', $tag['type'] );
		}
		$this->assertContains( 'GA4 - form_submit', $tag_names );
		$this->assertContains( 'GA4 - purchase', $tag_names );
		$this->assertNotContains( 'GA4 - file_download', $tag_names );

		$json = json_encode( $container );
		$this->assertNotFalse( $json );
		$this->assertIsArray( json_decode( $json, true ) );
	}

	/**
	 * Purchase meta marks an order as already tracked.
	 */
	public function test_woocommerce_purchase_dedupe() {
		$this->assertFalse( MTM_Helpers::purchase_already_tracked( '' ) );
		$this->assertFalse( MTM_Helpers::purchase_already_tracked( '0' ) );
		$this->assertTrue( MTM_Helpers::purchase_already_tracked( '1' ) );
		$this->assertTrue( MTM_Helpers::purchase_already_tracked( 1 ) );
	}

	/**
	 * Settings export must drop API keys.
	 */
	public function test_settings_export_strips_secrets() {
		$exported = MTM_Helpers::strip_secrets(
			array(
				'container_id'  => 'GTM-TEST123',
				'ai_api_key'    => 'sk-secret',
				'ai_openai_key' => 'sk-secret',
			)
		);
		$this->assertArrayNotHasKey( 'ai_api_key', $exported );
		$this->assertArrayNotHasKey( 'ai_openai_key', $exported );
		$this->assertSame( 'GTM-TEST123', $exported['container_id'] );
	}

	/**
	 * AI suggestions keep only safe event names.
	 */
	public function test_ai_suggestion_parsing() {
		$parsed = MTM_AI::parse_suggestions( '{"summary":"ok","events":[{"event":"Form Submit!","reason":"forms","variables":["form_id","<bad>"]},{"event":""}]}' );
		$this->assertSame( 'form_submit', $parsed['events'][0]['event'] );
		$this->assertContains( 'form_id', $parsed['events'][0]['variables'] );
		$this->assertContains( 'bad', $parsed['events'][0]['variables'] );
	}

	/**
	 * OneTrust category IDs keep only safe characters and fall back to defaults.
	 */
	public function test_onetrust_category_sanitization() {
		$this->assertSame( 'C0002', MTM_Helpers::sanitize_cmp_category_id( 'C0002', 'C0002' ) );
		$this->assertSame( 'C0004', MTM_Helpers::sanitize_cmp_category_id( 'C0004', 'C0004' ) );
		$this->assertSame( 'C0002', MTM_Helpers::sanitize_cmp_category_id( 'C0002<script>', 'C0002' ) );
		$this->assertSame( 'analytics_1', MTM_Helpers::sanitize_cmp_category_id( 'analytics_1', 'C0002' ) );
		$this->assertSame( 'onetrust', MTM_Helpers::sanitize_cmp_platform( 'onetrust' ) );
		$this->assertSame( 'auto', MTM_Helpers::sanitize_cmp_platform( 'not-a-cmp' ) );
	}

	/**
	 * Cookiebot is an allowed platform and uses the Cookiebot ignore attribute.
	 */
	public function test_cookiebot_platform_and_script_attribute() {
		$this->assertSame( 'cookiebot', MTM_Helpers::sanitize_cmp_platform( 'cookiebot' ) );
		$attrs = MTM_Consent::script_ignore_attributes(
			array(
				'consent_mode'       => 'on',
				'consent_cmp'        => 'cookiebot',
				'consent_cmp_ignore' => 'on',
			)
		);
		$this->assertSame( 'ignore', $attrs['data-cookieconsent'] );
		$html = MTM_Helpers::inject_script_attributes( '<script>gtm()</script>', $attrs );
		$this->assertStringContainsString( 'data-cookieconsent="ignore"', $html );
	}

	/**
	 * Custom CMP attributes and event names are strictly validated.
	 */
	public function test_custom_cmp_sanitization_and_script_attribute() {
		$this->assertSame( 'data-cmp-ignore', MTM_Helpers::sanitize_cmp_data_attribute( 'data-cmp-ignore' ) );
		$this->assertSame( '', MTM_Helpers::sanitize_cmp_data_attribute( 'onclick' ) );
		$this->assertSame( '', MTM_Helpers::sanitize_cmp_data_attribute( 'data-foo" onclick="alert(1)' ) );
		$this->assertSame( 'my_cmp_consent_update', MTM_Helpers::sanitize_cmp_event_name( 'my_cmp_consent_update' ) );
		$this->assertSame( '', MTM_Helpers::sanitize_cmp_event_name( 'alert(1)' ) );

		$attrs = MTM_Consent::script_ignore_attributes(
			array(
				'consent_mode'        => 'on',
				'consent_cmp'         => 'custom',
				'consent_cmp_ignore'  => 'on',
				'consent_custom_attr' => 'data-usercentrics-ignore',
			)
		);
		$this->assertSame( 'ignore', $attrs['data-usercentrics-ignore'] );

		$onetrust = MTM_Consent::script_ignore_attributes(
			array(
				'consent_mode'       => 'on',
				'consent_cmp'        => 'onetrust',
				'consent_cmp_ignore' => 'on',
			)
		);
		$html     = MTM_Helpers::inject_script_attributes( '<script>window.gtmLoaded=true;</script>', $onetrust );
		$this->assertStringContainsString( 'data-ot-ignore', $html );
	}
}
