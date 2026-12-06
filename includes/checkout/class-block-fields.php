<?php

namespace Soniapp\WooCommerce\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class BlockFields {

	const FIELD_ID = 'soniapp/sv-municipality';

	public static function register(): void {
		add_action( 'woocommerce_init', array( self::class, 'register_field' ) );
	}

	public static function register_field(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) || ! self::sells_to_el_salvador() ) {
			return;
		}

		$options = array();
		foreach ( SvGeo::geo() as $department => $municipios ) {
			foreach ( $municipios as $municipio ) {
				$options[] = array(
					'value' => $department . '|' . $municipio,
					'label' => $municipio . ' — ' . $department,
				);
			}
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => self::FIELD_ID,
				'label'    => __( 'Municipality (El Salvador)', 'soniapp-for-woocommerce' ),
				'location' => 'address',
				'type'     => 'select',
				'required' => false,
				'options'  => $options,
			)
		);
	}

	public static function value( WC_Order $order, string $type ): string {
		return (string) $order->get_meta( '_wc_' . $type . '/' . self::FIELD_ID );
	}

	private static function sells_to_el_salvador(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return false;
		}

		if ( SvGeo::COUNTRY === WC()->countries->get_base_country() ) {
			return true;
		}

		return 'specific' === get_option( 'woocommerce_allowed_countries' )
			&& in_array( SvGeo::COUNTRY, (array) get_option( 'woocommerce_specific_allowed_countries', array() ), true );
	}
}
