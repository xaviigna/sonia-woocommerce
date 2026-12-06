<?php

namespace Soniapp\WooCommerce;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Tracking {

	const META     = '_soniapp_tracking';
	const LEGACY   = '_sonia_tracking';
	const COURIERS = array(
		'xpress' => 'Xpress',
		'c807'   => 'C807',
	);

	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add_meta_box' ), 10, 2 );
		add_action( 'woocommerce_order_details_after_order_table', array( self::class, 'render_customer' ), 10, 1 );
		add_action( 'woocommerce_email_order_meta', array( self::class, 'render_email' ), 20, 4 );
	}

	public static function get( WC_Order $order ): ?array {
		$tracking = $order->get_meta( self::META );
		if ( ! is_array( $tracking ) ) {
			$tracking = $order->get_meta( self::LEGACY );
		}

		return is_array( $tracking ) && ! empty( $tracking['tracking_number'] ) ? $tracking : null;
	}

	public static function save( WC_Order $order, array $tracking ): void {
		$previous = self::get( $order );

		$order->update_meta_data( self::META, $tracking );
		$order->save();

		if ( null === $previous || $previous['tracking_number'] !== $tracking['tracking_number'] ) {
			$order->add_order_note( self::note( $tracking ), 1 );
		}
	}

	public static function courier_name( string $courier ): string {
		return isset( self::COURIERS[ $courier ] ) ? self::COURIERS[ $courier ] : $courier;
	}

	public static function add_meta_box( $screen, $object ): void {
		$order = self::resolve( $object );
		if ( null === $order || null === self::get( $order ) ) {
			return;
		}

		add_meta_box(
			'soniapp-tracking',
			__( 'Shipping', 'soniapp-for-woocommerce' ),
			array( self::class, 'render_meta_box' ),
			$screen,
			'side',
			'default'
		);
	}

	public static function render_meta_box( $object ): void {
		$order    = self::resolve( $object );
		$tracking = $order ? self::get( $order ) : null;
		if ( null === $tracking ) {
			return;
		}

		self::render_rows( $tracking, true );
	}

	public static function render_customer( $order ): void {
		$tracking = $order instanceof WC_Order ? self::get( $order ) : null;
		if ( null === $tracking ) {
			return;
		}

		echo '<section class="woocommerce-sonia-tracking"><h2 class="woocommerce-column__title">' . esc_html__( 'Shipping', 'soniapp-for-woocommerce' ) . '</h2>';
		self::render_rows( $tracking, false );
		echo '</section>';
	}

	public static function render_email( $order, $sent_to_admin, $plain_text, $email = null ): void {
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! is_object( $email ) || ! isset( $email->id ) || 'customer_completed_order' !== $email->id ) {
			return;
		}

		$tracking = self::get( $order );
		if ( null === $tracking ) {
			return;
		}

		if ( $plain_text ) {
			echo "\n" . esc_html( wp_strip_all_tags( self::note( $tracking ) ) ) . "\n";
			return;
		}

		echo '<h2>' . esc_html__( 'Shipping', 'soniapp-for-woocommerce' ) . '</h2>';
		self::render_rows( $tracking, false );
	}

	private static function render_rows( array $tracking, bool $admin ): void {
		echo '<p><strong>' . esc_html__( 'Courier', 'soniapp-for-woocommerce' ) . ':</strong> ' . esc_html( self::courier_name( (string) $tracking['courier'] ) ) . '<br>';
		echo '<strong>' . esc_html__( 'Tracking number', 'soniapp-for-woocommerce' ) . ':</strong> ' . esc_html( (string) $tracking['tracking_number'] ) . '</p>';

		if ( ! empty( $tracking['tracking_url'] ) ) {
			echo '<p><a href="' . esc_url( $tracking['tracking_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Track shipment', 'soniapp-for-woocommerce' ) . '</a></p>';
		}

		if ( $admin && ! empty( $tracking['label_url'] ) ) {
			echo '<p><a href="' . esc_url( $tracking['label_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Download label', 'soniapp-for-woocommerce' ) . '</a></p>';
		}
	}

	private static function note( array $tracking ): string {
		$text = sprintf(
			// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			__( 'Your order is on its way with %1$s. Tracking number: %2$s.', 'soniapp-for-woocommerce' ),
			self::courier_name( (string) $tracking['courier'] ),
			(string) $tracking['tracking_number']
		);

		if ( ! empty( $tracking['tracking_url'] ) ) {
			// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			$text .= ' ' . sprintf( __( 'Track it here: %s', 'soniapp-for-woocommerce' ), $tracking['tracking_url'] );
		}

		return $text;
	}

	private static function resolve( $object ): ?WC_Order {
		if ( $object instanceof WC_Order ) {
			return $object;
		}

		if ( $object instanceof \WP_Post && 'shop_order' === $object->post_type ) {
			$order = wc_get_order( $object->ID );

			return $order instanceof WC_Order ? $order : null;
		}

		return null;
	}
}
