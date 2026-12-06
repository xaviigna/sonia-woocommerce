<?php

namespace Soniapp\WooCommerce\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class SvCheckout {

	const HANDLE = 'soniapp-sv-checkout';

	public static function register(): void {
		add_filter( 'woocommerce_states', array( self::class, 'states' ) );
		add_filter( 'woocommerce_get_country_locale', array( self::class, 'locale' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'woocommerce_checkout_create_order', array( self::class, 'store_classic' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( self::class, 'store_blocks' ), 5, 1 );
	}

	public static function states( $states ): array {
		$states = is_array( $states ) ? $states : array();

		if ( empty( $states[ SvGeo::COUNTRY ] ) ) {
			$departments = SvGeo::STATE_CODES;
			asort( $departments );
			$states[ SvGeo::COUNTRY ] = $departments;
		}

		return $states;
	}

	public static function locale( $locale ): array {
		$locale = is_array( $locale ) ? $locale : array();

		$locale[ SvGeo::COUNTRY ] = array_merge(
			isset( $locale[ SvGeo::COUNTRY ] ) ? $locale[ SvGeo::COUNTRY ] : array(),
			array(
				'state' => array(
					'label'    => __( 'Department', 'soniapp-for-woocommerce' ),
					'required' => true,
				),
				'city'  => array(
					'label' => __( 'Municipality', 'soniapp-for-woocommerce' ),
				),
			)
		);

		return $locale;
	}

	public static function enqueue(): void {
		if ( ! function_exists( 'is_checkout' ) ) {
			return;
		}

		$on_checkout = is_checkout() && ! is_order_received_page() && ! self::uses_checkout_block();
		$on_address  = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'edit-address' );

		if ( ! $on_checkout && ! $on_address ) {
			return;
		}

		wp_enqueue_script( self::HANDLE, SONIAPP_URL . 'assets/js/sv-checkout.js', array( 'jquery' ), SONIAPP_VERSION, true );
		wp_add_inline_script(
			self::HANDLE,
			'window.soniappSv = ' . wp_json_encode(
				array(
					'departments'    => SvGeo::departments_by_code(),
					'municipios'     => SvGeo::geo(),
					'placeholder'    => __( 'Select a municipality', 'soniapp-for-woocommerce' ),
					'pickDepartment' => __( 'Select a department first', 'soniapp-for-woocommerce' ),
				)
			) . ';',
			'before'
		);
	}

	public static function store_classic( $order ): void {
		if ( $order instanceof WC_Order ) {
			SvGeo::store_on_order( $order );
		}
	}

	public static function store_blocks( $order ): void {
		if ( $order instanceof WC_Order ) {
			SvGeo::store_on_order( $order );
			$order->save();
		}
	}

	private static function uses_checkout_block(): bool {
		$page_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;

		return $page_id > 0 && has_block( 'woocommerce/checkout', $page_id ) && (int) get_queried_object_id() === $page_id;
	}
}
