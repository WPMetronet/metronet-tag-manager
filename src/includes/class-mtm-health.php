<?php
/**
 * Local tracking health check and Site Health integration.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Health checks that do not call Google APIs.
 */
class MTM_Health {

	/**
	 * Register Site Health tests.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_site_health' ) );
	}

	/**
	 * Add a Site Health test.
	 *
	 * @param array $tests Tests.
	 * @return array
	 */
	public static function register_site_health( $tests ) {
		$tests['direct']['metronet_tag_manager'] = array(
			'label' => __( 'Metronet Tag Manager', 'metronet-tag-manager' ),
			'test'  => array( __CLASS__, 'site_health_test' ),
		);
		return $tests;
	}

	/**
	 * Site Health callback.
	 *
	 * @return array
	 */
	public static function site_health_test() {
		$report  = self::run();
		$status  = 'good';
		$summary = __( 'Metronet Tag Manager looks ready.', 'metronet-tag-manager' );

		foreach ( $report['checks'] as $check ) {
			if ( 'fail' === $check['status'] ) {
				$status  = 'critical';
				$summary = __( 'Metronet Tag Manager found a tracking problem.', 'metronet-tag-manager' );
				break;
			}
			if ( 'warn' === $check['status'] && 'good' === $status ) {
				$status  = 'recommended';
				$summary = __( 'Metronet Tag Manager found items to review.', 'metronet-tag-manager' );
			}
		}

		$description = '';
		foreach ( $report['checks'] as $check ) {
			$description .= '<p><strong>' . esc_html( $check['label'] ) . ':</strong> ' . esc_html( $check['message'] ) . '</p>';
		}

		return array(
			'label'       => $summary,
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'Tag Manager', 'metronet-tag-manager' ),
				'color' => 'blue',
			),
			'description' => $description,
			'actions'     => '',
			'test'        => 'metronet_tag_manager',
		);
	}

	/**
	 * Run local health checks.
	 *
	 * @return array
	 */
	public static function run() {
		$options = MTM_Loader::get_options();
		$checks  = array();

		$has_id       = ! empty( $options['container_id'] ) && MTM_Helpers::is_valid_container_id( $options['container_id'] );
		$has_head     = ! empty( $options['code_head'] );
		$has_body     = ! empty( $options['code'] );
		$container_ok = $has_id || ( $has_head && $has_body );

		$checks[] = array(
			'id'      => 'container',
			'label'   => __( 'Container', 'metronet-tag-manager' ),
			'status'  => $container_ok ? 'pass' : 'fail',
			'message' => $container_ok
				? ( $has_id ? sprintf( /* translators: %s container ID */ __( 'Container ID %s is set.', 'metronet-tag-manager' ), $options['container_id'] ) : __( 'Custom head and body snippets are saved.', 'metronet-tag-manager' ) )
				: __( 'Add a Container ID or paste both GTM snippets.', 'metronet-tag-manager' ),
		);

		$modules = array();
		$map     = array(
			'event_forms'     => __( 'Form events', 'metronet-tag-manager' ),
			'event_outbound'  => __( 'Outbound clicks', 'metronet-tag-manager' ),
			'event_downloads' => __( 'File downloads', 'metronet-tag-manager' ),
			'event_phone'     => __( 'Phone clicks', 'metronet-tag-manager' ),
			'event_email'     => __( 'Email clicks', 'metronet-tag-manager' ),
			'woo_events'      => __( 'WooCommerce events', 'metronet-tag-manager' ),
		);
		foreach ( $map as $key => $label ) {
			if ( isset( $options[ $key ] ) && 'on' === $options[ $key ] ) {
				$modules[] = $label;
			}
		}
		$checks[] = array(
			'id'      => 'events',
			'label'   => __( 'Event modules', 'metronet-tag-manager' ),
			'status'  => empty( $modules ) ? 'warn' : 'pass',
			'message' => empty( $modules ) ? __( 'No automatic event modules are turned on.', 'metronet-tag-manager' ) : implode( ', ', $modules ),
		);

		$consent_on = isset( $options['consent_mode'] ) && 'on' === $options['consent_mode'];
		$checks[]   = array(
			'id'      => 'consent',
			'label'   => __( 'Consent Mode', 'metronet-tag-manager' ),
			'status'  => $consent_on ? 'pass' : 'warn',
			'message' => $consent_on ? __( 'Consent Mode v2 defaults are enabled.', 'metronet-tag-manager' ) : __( 'Consent Mode v2 is off.', 'metronet-tag-manager' ),
		);

		$woo_active = class_exists( 'WooCommerce' );
		$woo_on     = isset( $options['woo_events'] ) && 'on' === $options['woo_events'];
		if ( $woo_active ) {
			$checks[] = array(
				'id'      => 'woocommerce',
				'label'   => __( 'WooCommerce', 'metronet-tag-manager' ),
				'status'  => $woo_on ? 'pass' : 'warn',
				'message' => $woo_on ? __( 'WooCommerce is active and ecommerce events are on.', 'metronet-tag-manager' ) : __( 'WooCommerce is active, but ecommerce events are off.', 'metronet-tag-manager' ),
			);
		} else {
			$checks[] = array(
				'id'      => 'woocommerce',
				'label'   => __( 'WooCommerce', 'metronet-tag-manager' ),
				'status'  => 'pass',
				'message' => __( 'WooCommerce is not active.', 'metronet-tag-manager' ),
			);
		}

		$loopback = self::loopback_check( $options );
		$checks[] = $loopback;

		if ( ! empty( $options['sgtm_domain'] ) ) {
			$host     = MTM_Helpers::normalize_sgtm_host( $options['sgtm_domain'] );
			$checks[] = array(
				'id'      => 'sgtm',
				'label'   => __( 'Server-side GTM', 'metronet-tag-manager' ),
				'status'  => $host ? 'pass' : 'fail',
				'message' => $host ? sprintf( /* translators: %s hostname */ __( 'GTM loads from %s.', 'metronet-tag-manager' ), $host ) : __( 'The server-side GTM domain is not a valid HTTPS hostname.', 'metronet-tag-manager' ),
			);
		}

		return array(
			'generated' => gmdate( 'c' ),
			'checks'    => $checks,
		);
	}

	/**
	 * Fetch the public home page and look for a GTM snippet.
	 *
	 * A blocked loopback is reported as unknown, not as broken tracking.
	 *
	 * @param array $options Plugin options.
	 * @return array
	 */
	public static function loopback_check( $options ) {
		$url      = home_url( '/' );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 2,
				'sslverify'   => false,
				'headers'     => array(
					'Cache-Control' => 'no-cache',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'id'      => 'loopback',
				'label'   => __( 'Public page check', 'metronet-tag-manager' ),
				'status'  => 'unknown',
				'message' => __( 'The site could not request its own home page. This often happens when loopback requests are blocked. Tracking may still work.', 'metronet-tag-manager' ),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code < 200 || $code >= 400 || '' === $body ) {
			return array(
				'id'      => 'loopback',
				'label'   => __( 'Public page check', 'metronet-tag-manager' ),
				'status'  => 'unknown',
				'message' => __( 'The home page check did not return a usable response. Tracking may still work.', 'metronet-tag-manager' ),
			);
		}

		$found_gtm = ( false !== strpos( $body, 'googletagmanager.com/gtm.js' ) ) || ( false !== strpos( $body, 'googletagmanager.com/ns.html' ) );
		if ( ! empty( $options['sgtm_domain'] ) ) {
			$host = MTM_Helpers::normalize_sgtm_host( $options['sgtm_domain'] );
			if ( $host && false !== strpos( $body, $host . '/gtm.js' ) ) {
				$found_gtm = true;
			}
		}
		if ( ! empty( $options['container_id'] ) && false !== strpos( $body, $options['container_id'] ) ) {
			$found_gtm = true;
		}

		$found_layer = ( false !== strpos( $body, 'dataLayer' ) );

		if ( $found_gtm && $found_layer ) {
			return array(
				'id'      => 'loopback',
				'label'   => __( 'Public page check', 'metronet-tag-manager' ),
				'status'  => 'pass',
				'message' => __( 'The home page includes a dataLayer and a GTM snippet.', 'metronet-tag-manager' ),
			);
		}

		return array(
			'id'      => 'loopback',
			'label'   => __( 'Public page check', 'metronet-tag-manager' ),
			'status'  => 'warn',
			'message' => __( 'The home page response did not include the expected GTM snippet. A cache, staging skip, or theme missing wp_body_open() can cause this.', 'metronet-tag-manager' ),
		);
	}

	/**
	 * Public report with no secrets.
	 *
	 * @return array
	 */
	public static function public_report() {
		return self::run();
	}
}
