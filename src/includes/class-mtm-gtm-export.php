<?php
/**
 * Downloadable GTM container JSON generator.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || defined( 'MTM_UNIT_TEST' ) || exit;

/**
 * Builds a GTM import file from enabled MetroNet events.
 */
class MTM_GTM_Export {

	/**
	 * Event catalog used for container generation.
	 *
	 * @return array
	 */
	public static function event_catalog() {
		return array(
			'form_submit'      => array(
				'label'     => 'Form submit',
				'option'    => 'event_forms',
				'variables' => array( 'form_id', 'form_name', 'form_plugin' ),
				'ecommerce' => false,
			),
			'outbound_click'   => array(
				'label'     => 'Outbound click',
				'option'    => 'event_outbound',
				'variables' => array( 'link_url', 'link_text' ),
				'ecommerce' => false,
			),
			'file_download'    => array(
				'label'     => 'File download',
				'option'    => 'event_downloads',
				'variables' => array( 'file_url', 'file_name', 'file_extension' ),
				'ecommerce' => false,
			),
			'phone_click'      => array(
				'label'     => 'Phone click',
				'option'    => 'event_phone',
				'variables' => array( 'link_url' ),
				'ecommerce' => false,
			),
			'email_click'      => array(
				'label'     => 'Email click',
				'option'    => 'event_email',
				'variables' => array( 'link_url' ),
				'ecommerce' => false,
			),
			'view_item'        => array(
				'label'     => 'View item',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
			'view_item_list'   => array(
				'label'     => 'View item list',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
			'add_to_cart'      => array(
				'label'     => 'Add to cart',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
			'remove_from_cart' => array(
				'label'     => 'Remove from cart',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
			'begin_checkout'   => array(
				'label'     => 'Begin checkout',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
			'purchase'         => array(
				'label'     => 'Purchase',
				'option'    => 'woo_events',
				'variables' => array(),
				'ecommerce' => true,
			),
		);
	}

	/**
	 * Enabled event names from plugin options.
	 *
	 * @param array $options Plugin options.
	 * @param array $extra   Extra event names from the AI assistant.
	 * @return string[]
	 */
	public static function enabled_events( $options, $extra = array() ) {
		$enabled = array();
		$catalog = self::event_catalog();
		foreach ( $catalog as $event => $meta ) {
			$key = $meta['option'];
			if ( isset( $options[ $key ] ) && 'on' === $options[ $key ] ) {
				$enabled[] = $event;
			}
		}
		if ( is_array( $extra ) ) {
			foreach ( $extra as $event ) {
				$event = MTM_Helpers::sanitize_event_name( $event );
				if ( '' !== $event && ! in_array( $event, $enabled, true ) ) {
					$enabled[] = $event;
				}
			}
		}
		return $enabled;
	}

	/**
	 * Build a GTM container export array.
	 *
	 * @param array $options Plugin options.
	 * @param array $extra   Extra custom events with optional variable lists.
	 * @return array
	 */
	public static function build_container( $options, $extra = array() ) {
		$events     = self::enabled_events( $options, is_array( $extra ) ? array_keys( self::normalize_extra( $extra ) ) : array() );
		$extra_map  = self::normalize_extra( $extra );
		$catalog    = self::event_catalog();
		$variables  = array();
		$triggers   = array();
		$tags       = array();
		$var_id     = 1;
		$trigger_id = 1;
		$tag_id     = 1;
		$var_names  = array();

		$variables[] = self::constant_variable( $var_id, 'GA4 Measurement ID', 'G-XXXXXXXX' );
		++$var_id;

		foreach ( $events as $event ) {
			$meta       = isset( $catalog[ $event ] ) ? $catalog[ $event ] : array(
				'label'     => $event,
				'variables' => isset( $extra_map[ $event ] ) ? $extra_map[ $event ] : array(),
				'ecommerce' => false,
			);
			$event_vars = isset( $meta['variables'] ) ? $meta['variables'] : array();
			if ( isset( $extra_map[ $event ] ) ) {
				$event_vars = array_unique( array_merge( $event_vars, $extra_map[ $event ] ) );
			}

			foreach ( $event_vars as $var_name ) {
				$var_name = MTM_Helpers::sanitize_event_name( $var_name );
				if ( '' === $var_name || isset( $var_names[ $var_name ] ) ) {
					continue;
				}
				$variables[]            = self::datalayer_variable( $var_id, 'DLV - ' . $var_name, $var_name );
				$var_names[ $var_name ] = $var_id;
				++$var_id;
			}

			$triggers[] = self::custom_event_trigger( $trigger_id, 'CE - ' . $event, $event );
			$tags[]     = self::ga4_event_tag( $tag_id, 'GA4 - ' . $event, $event, $trigger_id, $event_vars, ! empty( $meta['ecommerce'] ) );
			++$trigger_id;
			++$tag_id;
		}

		$container_id = isset( $options['container_id'] ) ? MTM_Helpers::sanitize_container_id( $options['container_id'] ) : '';

		return array(
			'exportFormatVersion' => 2,
			'exportTime'          => gmdate( 'Y-m-d H:i:s' ),
			'containerVersion'    => array(
				'path'               => 'accounts/0/containers/0/versions/0',
				'accountId'          => '0',
				'containerId'        => '0',
				'containerVersionId' => '0',
				'name'               => 'MetroNet Tag Manager events',
				'description'        => 'Generated by Metronet Tag Manager. Replace G-XXXXXXXX with your GA4 Measurement ID after import.',
				'container'          => array(
					'path'         => 'accounts/0/containers/0',
					'accountId'    => '0',
					'containerId'  => '0',
					'name'         => 'MetroNet Tag Manager',
					'publicId'     => $container_id ? $container_id : 'GTM-XXXXXXX',
					'usageContext' => array( 'WEB' ),
				),
				'tag'                => $tags,
				'trigger'            => $triggers,
				'variable'           => $variables,
				'builtInVariable'    => array(
					array(
						'accountId'   => '0',
						'containerId' => '0',
						'type'        => 'EVENT',
						'name'        => 'Event',
					),
					array(
						'accountId'   => '0',
						'containerId' => '0',
						'type'        => 'PAGE_URL',
						'name'        => 'Page URL',
					),
				),
			),
		);
	}

	/**
	 * Normalize extra AI events.
	 *
	 * @param mixed $extra Extra events.
	 * @return array Event name => variable names.
	 */
	public static function normalize_extra( $extra ) {
		$map = array();
		if ( ! is_array( $extra ) ) {
			return $map;
		}
		foreach ( $extra as $key => $value ) {
			if ( is_array( $value ) && isset( $value['event'] ) ) {
				$event = MTM_Helpers::sanitize_event_name( $value['event'] );
				$vars  = array();
				if ( isset( $value['variables'] ) && is_array( $value['variables'] ) ) {
					foreach ( $value['variables'] as $var ) {
						$var = MTM_Helpers::sanitize_event_name( $var );
						if ( '' !== $var ) {
							$vars[] = $var;
						}
					}
				}
			} elseif ( is_string( $key ) && ! is_numeric( $key ) ) {
				$event = MTM_Helpers::sanitize_event_name( $key );
				$vars  = array();
				if ( is_array( $value ) ) {
					foreach ( $value as $var ) {
						$var = MTM_Helpers::sanitize_event_name( $var );
						if ( '' !== $var ) {
							$vars[] = $var;
						}
					}
				}
			} else {
				$event = MTM_Helpers::sanitize_event_name( is_string( $value ) ? $value : '' );
				$vars  = array();
			}
			if ( '' !== $event ) {
				$map[ $event ] = $vars;
			}
		}
		return $map;
	}

	/**
	 * Constant variable.
	 *
	 * @param int    $id    Variable ID.
	 * @param string $name  Name.
	 * @param string $value Value.
	 * @return array
	 */
	private static function constant_variable( $id, $name, $value ) {
		return array(
			'accountId'   => '0',
			'containerId' => '0',
			'variableId'  => (string) $id,
			'name'        => $name,
			'type'        => 'c',
			'parameter'   => array(
				array(
					'type'  => 'TEMPLATE',
					'key'   => 'value',
					'value' => $value,
				),
			),
		);
	}

	/**
	 * Data Layer variable.
	 *
	 * @param int    $id   Variable ID.
	 * @param string $name Display name.
	 * @param string $key  Data layer key.
	 * @return array
	 */
	private static function datalayer_variable( $id, $name, $key ) {
		return array(
			'accountId'   => '0',
			'containerId' => '0',
			'variableId'  => (string) $id,
			'name'        => $name,
			'type'        => 'v',
			'parameter'   => array(
				array(
					'type'  => 'INTEGER',
					'key'   => 'dataLayerVersion',
					'value' => '2',
				),
				array(
					'type'  => 'BOOLEAN',
					'key'   => 'setDefaultValue',
					'value' => 'false',
				),
				array(
					'type'  => 'TEMPLATE',
					'key'   => 'name',
					'value' => $key,
				),
			),
		);
	}

	/**
	 * Custom event trigger.
	 *
	 * @param int    $id    Trigger ID.
	 * @param string $name  Name.
	 * @param string $event Event name.
	 * @return array
	 */
	private static function custom_event_trigger( $id, $name, $event ) {
		return array(
			'accountId'         => '0',
			'containerId'       => '0',
			'triggerId'         => (string) $id,
			'name'              => $name,
			'type'              => 'CUSTOM_EVENT',
			'customEventFilter' => array(
				array(
					'type'      => 'EQUALS',
					'parameter' => array(
						array(
							'type'  => 'TEMPLATE',
							'key'   => 'arg0',
							'value' => '{{_event}}',
						),
						array(
							'type'  => 'TEMPLATE',
							'key'   => 'arg1',
							'value' => $event,
						),
					),
				),
			),
		);
	}

	/**
	 * GA4 event tag.
	 *
	 * @param int      $id         Tag ID.
	 * @param string   $name       Name.
	 * @param string   $event      Event name.
	 * @param int      $trigger_id Trigger ID.
	 * @param string[] $variables  Event parameter names.
	 * @param bool     $ecommerce  Whether to send ecommerce data.
	 * @return array
	 */
	private static function ga4_event_tag( $id, $name, $event, $trigger_id, $variables, $ecommerce ) {
		$params = array(
			array(
				'type'  => 'TEMPLATE',
				'key'   => 'eventName',
				'value' => $event,
			),
			array(
				'type'  => 'TEMPLATE',
				'key'   => 'measurementIdOverride',
				'value' => '{{GA4 Measurement ID}}',
			),
			array(
				'type'  => 'BOOLEAN',
				'key'   => 'sendEcommerceData',
				'value' => $ecommerce ? 'true' : 'false',
			),
		);

		if ( ! $ecommerce && ! empty( $variables ) ) {
			$list = array();
			foreach ( $variables as $var_name ) {
				$var_name = MTM_Helpers::sanitize_event_name( $var_name );
				if ( '' === $var_name ) {
					continue;
				}
				$list[] = array(
					'type' => 'MAP',
					'map'  => array(
						array(
							'type'  => 'TEMPLATE',
							'key'   => 'parameter',
							'value' => $var_name,
						),
						array(
							'type'  => 'TEMPLATE',
							'key'   => 'parameterValue',
							'value' => '{{DLV - ' . $var_name . '}}',
						),
					),
				);
			}
			if ( ! empty( $list ) ) {
				$params[] = array(
					'type' => 'LIST',
					'key'  => 'eventParameters',
					'list' => $list,
				);
			}
		}

		return array(
			'accountId'          => '0',
			'containerId'        => '0',
			'tagId'              => (string) $id,
			'name'               => $name,
			'type'               => 'gaawe',
			'parameter'          => $params,
			'firingTriggerId'    => array( (string) $trigger_id ),
			'tagFiringOption'    => 'ONCE_PER_EVENT',
			'monitoringMetadata' => array(
				'type' => 'MAP',
			),
			'consentSettings'    => array(
				'consentStatus' => 'NOT_SET',
			),
		);
	}
}
