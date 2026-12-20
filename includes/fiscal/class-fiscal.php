<?php

namespace Soniapp\WooCommerce\Fiscal;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Fiscal {

	const NOTES_MAX = 20;

	public static function for_order( WC_Order $order ): ?array {
		$meta = array();
		foreach ( SvHaciendaCheckout::KEYS as $key ) {
			$meta[ $key ] = $order->get_meta( $key );
		}
		$billing = array(
			'state'     => $order->get_billing_state(),
			'city'      => $order->get_billing_city(),
			'address_1' => $order->get_billing_address_1(),
			'address_2' => $order->get_billing_address_2(),
			'email'     => $order->get_billing_email(),
		);

		$fiscal   = SvHaciendaCheckout::from_meta( $meta, $billing );
		$external = self::external_dte( $order );
		if ( null === $fiscal && null === $external ) {
			return null;
		}
		if ( null === $fiscal ) {
			$fiscal = array( 'adapter' => 'facturo-note', 'requested' => true, 'doc_kind' => '03' === $external['tipo'] ? '03' : '01' );
		}
		$fiscal['external_dte'] = $external;
		return $fiscal;
	}

	private static function external_dte( WC_Order $order ): ?array {
		if ( ! function_exists( 'wc_get_order_notes' ) ) {
			return null;
		}
		$notes = wc_get_order_notes(
			array(
				'order_id' => $order->get_id(),
				'type'     => 'internal',
				'limit'    => self::NOTES_MAX,
			)
		);
		foreach ( $notes as $note ) {
			$parsed = FacturoNote::parse( (string) $note->content );
			if ( null !== $parsed ) {
				return $parsed;
			}
		}
		return null;
	}
}
