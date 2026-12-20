<?php

namespace Soniapp\WooCommerce\Sync;

use Automattic\WooCommerce\Utilities\OrderUtil;
use WC_Order;
use WC_Product;

defined( 'ABSPATH' ) || exit;

final class Emitter {

	const SKIPPED_ORDER_STATUSES = array( 'trash', 'checkout-draft', 'auto-draft' );

	private static $products = array();
	private static $stock    = array();
	private static $orders   = array();
	private static $hooked   = false;

	public static function register(): void {
		foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product' ) as $hook ) {
			add_action( $hook, array( self::class, 'product_saved' ), 10, 1 );
		}
		foreach ( array( 'woocommerce_new_product_variation', 'woocommerce_update_product_variation', 'woocommerce_trash_product_variation', 'woocommerce_delete_product_variation' ) as $hook ) {
			add_action( $hook, array( self::class, 'variation_changed' ), 10, 1 );
		}
		foreach ( array( 'woocommerce_trash_product', 'woocommerce_delete_product' ) as $hook ) {
			add_action( $hook, array( self::class, 'product_removed' ), 10, 1 );
		}
		add_action( 'transition_post_status', array( self::class, 'status_transition' ), 10, 3 );
		add_action( 'wp_trash_post', array( self::class, 'post_removed' ), 10, 1 );
		add_action( 'before_delete_post', array( self::class, 'post_removed' ), 10, 1 );

		add_action( 'woocommerce_product_set_stock', array( self::class, 'stock_changed' ), 10, 1 );
		add_action( 'woocommerce_variation_set_stock', array( self::class, 'stock_changed' ), 10, 1 );

		foreach ( array( 'woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_checkout_order_processed', 'woocommerce_store_api_checkout_order_processed', 'woocommerce_untrash_order' ) as $hook ) {
			add_action( $hook, array( self::class, 'order_changed' ), 10, 1 );
		}
		add_action( 'woocommerce_order_note_added', array( self::class, 'order_note_added' ), 10, 2 );
		foreach ( array( 'woocommerce_trash_order', 'woocommerce_before_delete_order', 'woocommerce_delete_order' ) as $hook ) {
			add_action( $hook, array( self::class, 'order_removed' ), 10, 1 );
		}
	}

	public static function product_saved( $product_id ): void {
		$product_id = (int) $product_id;
		if ( self::is_autosave( $product_id ) ) {
			return;
		}

		self::mark_product( $product_id, false );
	}

	public static function variation_changed( $variation_id ): void {
		$parent_id = wp_get_post_parent_id( (int) $variation_id );
		if ( $parent_id ) {
			self::mark_product( $parent_id, false );
		}
	}

	public static function product_removed( $product_id ): void {
		self::mark_product( (int) $product_id, true );
	}

	public static function status_transition( $new_status, $old_status, $post ): void {
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type || $new_status === $old_status ) {
			return;
		}

		$was_public = in_array( $old_status, Payloads::PUBLIC_STATUSES, true );
		$is_public  = in_array( $new_status, Payloads::PUBLIC_STATUSES, true );

		if ( $was_public || $is_public ) {
			self::mark_product( $post->ID, $was_public && ! $is_public );
		}
	}

	public static function post_removed( $post_id ): void {
		$post_type = get_post_type( (int) $post_id );

		if ( 'product' === $post_type ) {
			self::mark_product( (int) $post_id, true );
		} elseif ( 'product_variation' === $post_type ) {
			self::variation_changed( $post_id );
		} elseif ( 'shop_order' === $post_type ) {
			self::order_removed( $post_id );
		}
	}

	public static function stock_changed( $product ): void {
		if ( ! $product instanceof WC_Product || ! self::listening() ) {
			return;
		}

		$is_variation = $product->is_type( 'variation' );
		$product_id   = $is_variation ? $product->get_parent_id() : $product->get_id();
		$variation_id = $is_variation ? $product->get_id() : null;

		self::$stock[ $product_id . ':' . (int) $variation_id ] = array(
			'product_id'   => $product_id,
			'variation_id' => $variation_id,
		);
		self::hook_flush();
	}

	public static function order_changed( $order ): void {
		$order_id = $order instanceof WC_Order ? $order->get_id() : (int) $order;

		if ( ! $order_id || ! self::listening() || ! self::is_order( $order_id ) ) {
			return;
		}

		if ( ! isset( self::$orders[ $order_id ] ) ) {
			self::$orders[ $order_id ] = false;
		}
		self::hook_flush();
	}

	public static function order_note_added( $note_id, $order ): void {
		self::order_changed( $order );
	}

	public static function order_removed( $order_id ): void {
		$order_id = (int) $order_id;

		if ( ! $order_id || ! self::listening() || ! self::is_order( $order_id ) ) {
			return;
		}

		self::$orders[ $order_id ] = true;
		self::hook_flush();
	}

	public static function flush(): void {
		$products       = self::$products;
		$stock          = self::$stock;
		$orders         = self::$orders;
		self::$products = array();
		self::$stock    = array();
		self::$orders   = array();
		self::$hooked   = false;

		if ( ! Queue::enabled() ) {
			return;
		}

		foreach ( $products as $product_id => $removed ) {
			$product = wc_get_product( $product_id );
			if ( Payloads::is_mirrored( $product ) ) {
				Queue::push( 'product.upsert', array( 'product_id' => $product_id ) );
			} elseif ( $removed ) {
				Queue::push( 'product.delete', array( 'product_id' => $product_id ) );
			}
		}

		foreach ( $stock as $ref ) {
			Queue::push( 'stock.update', $ref );
		}

		foreach ( $orders as $order_id => $removed ) {
			if ( $removed ) {
				Queue::push( 'order.delete', array( 'order_id' => $order_id ) );
				continue;
			}

			$order = wc_get_order( $order_id );
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			if ( 'trash' === $order->get_status() ) {
				Queue::push( 'order.delete', array( 'order_id' => $order_id ) );
			} elseif ( ! in_array( $order->get_status(), self::SKIPPED_ORDER_STATUSES, true ) ) {
				Queue::push( 'order.upsert', array( 'order_id' => $order_id ) );
			}
		}
	}

	private static function mark_product( int $product_id, bool $removed ): void {
		if ( ! $product_id || ! self::listening() ) {
			return;
		}

		self::$products[ $product_id ] = $removed || ! empty( self::$products[ $product_id ] );
		self::hook_flush();
	}

	private static function listening(): bool {
		return ! EchoGuard::active() && Queue::enabled();
	}

	private static function hook_flush(): void {
		if ( ! self::$hooked ) {
			add_action( 'shutdown', array( self::class, 'flush' ), 5 );
			self::$hooked = true;
		}
	}

	private static function is_autosave( int $post_id ): bool {
		return ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id );
	}

	private static function is_order( int $order_id ): bool {
		if ( class_exists( OrderUtil::class ) ) {
			return 'shop_order' === OrderUtil::get_order_type( $order_id );
		}

		return wc_get_order( $order_id ) instanceof WC_Order;
	}
}
