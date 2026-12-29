<?php
/**
 * WooCommerce GA4 ecommerce events.
 *
 * @package Metronet_Tag_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Classic and Blocks WooCommerce tracking.
 */
class MTM_WooCommerce {

	/**
	 * Order meta key used to deduplicate purchase events.
	 */
	const PURCHASE_META = '_mtm_purchase_tracked';

	/**
	 * Hook WooCommerce events when the toggle is on.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'track_purchase' ), 20, 1 );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'capture_add_to_cart' ), 20, 6 );
	}

	/**
	 * Whether WooCommerce tracking should run.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		$options = MTM_Loader::get_options();
		return isset( $options['woo_events'] ) && 'on' === $options['woo_events'];
	}

	/**
	 * Enqueue the WooCommerce helper script and print page-load events.
	 */
	public static function enqueue() {
		if ( ! self::is_enabled() || ! MTM_Loader::should_track() ) {
			return;
		}

		wp_enqueue_script(
			'mtm-woocommerce',
			Metronet_Tag_Manager::get_plugin_url( 'js/mtm-woocommerce.js' ),
			array(),
			METRONET_TAG_MANAGER_VERISON,
			true
		);

		$payload = array(
			'currency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
			'events'   => array(),
		);

		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$payload['events'][] = array(
					'event'     => 'view_item',
					'ecommerce' => array(
						'currency' => $payload['currency'],
						'value'    => (float) $product->get_price(),
						'items'    => array( self::item_from_product( $product ) ),
					),
				);
			}
		}

		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$items = array();
			if ( have_posts() ) {
				global $wp_query;
				if ( $wp_query && ! empty( $wp_query->posts ) ) {
					foreach ( $wp_query->posts as $post ) {
						$product = wc_get_product( $post->ID );
						if ( $product ) {
							$items[] = self::item_from_product( $product );
						}
					}
				}
			}
			if ( ! empty( $items ) ) {
				$payload['events'][] = array(
					'event'     => 'view_item_list',
					'ecommerce' => array(
						'item_list_name' => wp_get_document_title(),
						'items'          => $items,
					),
				);
			}
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
			$payload['events'][] = self::checkout_event();
		}

		wp_localize_script( 'mtm-woocommerce', 'mtmWoo', $payload );
	}

	/**
	 * Capture classic add to cart for the next page view.
	 *
	 * @param string $cart_item_key  Cart item key.
	 * @param int    $product_id     Product ID.
	 * @param int    $quantity       Quantity.
	 * @param int    $variation_id   Variation ID.
	 * @param array  $variation      Variation data.
	 * @param array  $cart_item_data Cart item data.
	 */
	public static function capture_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		unset( $cart_item_key, $variation, $cart_item_data );
		if ( ! self::is_enabled() ) {
			return;
		}
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product ) {
			return;
		}
		$event = array(
			'event'     => 'add_to_cart',
			'ecommerce' => array(
				'currency' => get_woocommerce_currency(),
				'value'    => (float) $product->get_price() * (int) $quantity,
				'items'    => array( self::item_from_product( $product, (int) $quantity ) ),
			),
		);
		if ( function_exists( 'wc_setcookie' ) ) {
			wc_setcookie( 'mtm_add_to_cart', rawurlencode( wp_json_encode( $event ) ), time() + 60 );
		}
	}

	/**
	 * Print a purchase event once per order.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function track_purchase( $order_id ) {
		if ( ! self::is_enabled() || ! MTM_Loader::should_track() ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		if ( MTM_Helpers::purchase_already_tracked( $order->get_meta( self::PURCHASE_META, true ) ) ) {
			return;
		}

		$items = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			$items[] = array(
				'item_id'   => $product ? ( $product->get_sku() ? $product->get_sku() : (string) $product->get_id() ) : (string) $item->get_product_id(),
				'item_name' => $item->get_name(),
				'price'     => (float) $order->get_item_total( $item, false, true ),
				'quantity'  => (int) $item->get_quantity(),
			);
		}

		$event = array(
			'event'     => 'purchase',
			'ecommerce' => array(
				'transaction_id' => (string) $order->get_order_number(),
				'value'          => (float) $order->get_total(),
				'tax'            => (float) $order->get_total_tax(),
				'shipping'       => (float) $order->get_shipping_total(),
				'currency'       => $order->get_currency(),
				'items'          => $items,
			),
		);

		$order->update_meta_data( self::PURCHASE_META, '1' );
		$order->save();

		$js  = "window.dataLayer = window.dataLayer || [];\n";
		$js .= "window.dataLayer.push({ ecommerce: null });\n";
		$js .= 'window.dataLayer.push(' . MTM_Helpers::encode_json( $event ) . ');';
		MTM_Loader::print_inline_script( $js );
	}

	/**
	 * Build a GA4 item from a product. No customer PII.
	 *
	 * @param WC_Product $product  Product.
	 * @param int        $quantity Quantity.
	 * @return array
	 */
	public static function item_from_product( $product, $quantity = 1 ) {
		return array(
			'item_id'   => $product->get_sku() ? $product->get_sku() : (string) $product->get_id(),
			'item_name' => $product->get_name(),
			'price'     => (float) $product->get_price(),
			'quantity'  => (int) $quantity,
		);
	}

	/**
	 * Begin checkout payload from the cart. No billing fields.
	 *
	 * @return array
	 */
	private static function checkout_event() {
		$items = array();
		$value = 0.0;
		if ( function_exists( 'WC' ) && WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
				if ( ! $product ) {
					continue;
				}
				$qty     = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
				$items[] = self::item_from_product( $product, $qty );
				$value  += (float) $product->get_price() * $qty;
			}
		}
		return array(
			'event'     => 'begin_checkout',
			'ecommerce' => array(
				'currency' => get_woocommerce_currency(),
				'value'    => $value,
				'items'    => $items,
			),
		);
	}
}
