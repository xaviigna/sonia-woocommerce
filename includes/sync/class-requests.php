<?php

namespace Soniapp\WooCommerce\Sync;

use Soniapp\WooCommerce\Checkout\SvGeo;
use Soniapp\WooCommerce\Tracking;
use WC_Data_Exception;
use WC_Order;
use WC_Order_Item_Fee;
use WC_Order_Item_Shipping;
use WC_Product;
use WP_Error;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Requests {

	const PER_PAGE_MAX = 50;

	const HANDLERS = array(
		'products.page'  => 'products_page',
		'orders.page'    => 'orders_page',
		'order.tracking' => 'order_tracking',
		'order.status'   => 'order_status',
		'stock.adjust'   => 'stock_adjust',
		'product.update' => 'product_update',
		'order.create'   => 'order_create',
		'order.cancel'   => 'order_cancel',
		'order.address'  => 'order_address',
	);

	const IDEMPOTENT = array( 'stock.adjust', 'product.update', 'order.create', 'order.cancel', 'order.address' );

	const CLOSED_STATUSES = array( 'completed', 'cancelled', 'refunded' );

	const ORDER_CREATE_STATUSES = array( 'processing', 'on-hold', 'completed' );

	public static function handles( string $type ): bool {
		return isset( self::HANDLERS[ $type ] );
	}

	public static function dispatch( string $type, array $payload ) {
		$idempotent = in_array( $type, self::IDEMPOTENT, true );
		$request_id = $idempotent && isset( $payload['request_id'] ) && is_string( $payload['request_id'] ) ? $payload['request_id'] : '';

		if ( $idempotent ) {
			if ( 1 !== preg_match( '/^[0-9a-fA-F-]{32,36}$/', $request_id ) ) {
				return self::error( 'sonia_invalid_request_id', 400 );
			}

			$cached = RequestLog::find( $request_id );
			if ( null !== $cached ) {
				return new WP_REST_Response( $cached, 200 );
			}

			if ( ! RequestLog::lock( $request_id ) ) {
				return self::error( 'sonia_request_in_progress', 409 );
			}
		}

		$method = self::HANDLERS[ $type ];

		try {
			$result = EchoGuard::run(
				static function () use ( $method, $payload ) {
					return self::$method( $payload );
				}
			);
		} finally {
			if ( $idempotent ) {
				RequestLog::unlock( $request_id );
			}
		}

		if ( $result instanceof WP_Error ) {
			return $result;
		}

		if ( $idempotent ) {
			RequestLog::remember( $request_id, $result );
		}

		return new WP_REST_Response( $result, 200 );
	}

	private static function products_page( array $payload ) {
		list( $page, $per_page ) = self::paging( $payload );

		$query = array(
			'status'   => Payloads::PUBLIC_STATUSES,
			'type'     => Payloads::PRODUCT_TYPES,
			'limit'    => $per_page,
			'page'     => $page,
			'paginate' => true,
			'orderby'  => 'ID',
			'order'    => 'ASC',
		);

		$after = self::modified_after( $payload );
		if ( false === $after ) {
			return self::error( 'sonia_invalid_modified_after', 400 );
		}
		if ( null !== $after ) {
			$query['date_modified'] = '>=' . $after;
		}

		$result = wc_get_products( $query );

		$products = array();
		foreach ( $result->products as $product ) {
			$products[] = Payloads::product( $product );
		}

		return array(
			'products'    => $products,
			'page'        => $page,
			'total_pages' => (int) $result->max_num_pages,
		);
	}

	private static function orders_page( array $payload ) {
		list( $page, $per_page ) = self::paging( $payload );

		$statuses = array_values(
			array_diff(
				array_map(
					static function ( $status ) {
						return 'wc-' === substr( $status, 0, 3 ) ? substr( $status, 3 ) : $status;
					},
					array_keys( wc_get_order_statuses() )
				),
				Emitter::SKIPPED_ORDER_STATUSES
			)
		);

		$query = array(
			'type'     => 'shop_order',
			'status'   => $statuses,
			'limit'    => $per_page,
			'page'     => $page,
			'paginate' => true,
			'orderby'  => 'ID',
			'order'    => 'ASC',
		);

		$after = self::modified_after( $payload );
		if ( false === $after ) {
			return self::error( 'sonia_invalid_modified_after', 400 );
		}
		if ( null !== $after ) {
			$query['date_modified'] = '>=' . $after;
		}

		$result = wc_get_orders( $query );
		$orders = array();
		foreach ( $result->orders as $order ) {
			if ( $order instanceof WC_Order ) {
				$orders[] = Payloads::order( $order );
			}
		}

		return array(
			'orders'      => $orders,
			'page'        => $page,
			'total_pages' => (int) $result->max_num_pages,
		);
	}

	private static function order_tracking( array $payload ) {
		$order           = self::order( $payload );
		$courier         = self::text( $payload, 'courier' );
		$tracking_number = self::text( $payload, 'tracking_number' );
		$tracking_url    = self::url( $payload, 'tracking_url' );
		$label_url       = self::url( $payload, 'label_url' );

		if ( $order instanceof WP_Error ) {
			return $order;
		}

		if ( '' === $courier || '' === $tracking_number || false === $tracking_url || false === $label_url ) {
			return self::error( 'sonia_invalid_payload', 400 );
		}

		Tracking::save(
			$order,
			array(
				'courier'         => $courier,
				'tracking_number' => $tracking_number,
				'tracking_url'    => $tracking_url,
				'label_url'       => $label_url,
				'at'              => Payloads::now(),
			)
		);

		return array( 'ok' => true );
	}

	private static function order_status( array $payload ) {
		$order  = self::order( $payload );
		$status = isset( $payload['status'] ) && is_string( $payload['status'] ) ? $payload['status'] : '';

		if ( $order instanceof WP_Error ) {
			return $order;
		}

		if ( ! in_array( $status, array( 'completed', 'cancelled' ), true ) ) {
			return self::error( 'sonia_invalid_status', 400 );
		}

		if ( $order->get_status() !== $status ) {
			$order->update_status( $status, __( 'Status updated from Sonia.', 'soniapp-for-woocommerce' ) );
		}

		return array( 'ok' => true );
	}

	private static function stock_adjust( array $payload ) {
		$target = self::target( $payload );
		$delta  = isset( $payload['delta'] ) && is_int( $payload['delta'] ) ? $payload['delta'] : null;

		if ( $target instanceof WP_Error ) {
			return $target;
		}

		if ( null === $delta ) {
			return self::error( 'sonia_invalid_payload', 400 );
		}

		$product = $target['variation'] ? $target['variation'] : $target['product'];
		if ( ! $product->managing_stock() ) {
			return array(
				'ok'      => true,
				'skipped' => 'not_managed',
			);
		}

		if ( 0 !== $delta ) {
			wc_update_product_stock( $product, abs( $delta ), $delta < 0 ? 'decrease' : 'increase' );
		}

		$fresh = wc_get_product( $product->get_id() );

		return array(
			'ok'             => true,
			'stock_quantity' => $fresh instanceof WC_Product && null !== $fresh->get_stock_quantity() ? (int) $fresh->get_stock_quantity() : null,
		);
	}

	private static function product_update( array $payload ) {
		$target = self::target( $payload );
		$fields = isset( $payload['fields'] ) && is_array( $payload['fields'] ) ? $payload['fields'] : null;

		if ( $target instanceof WP_Error ) {
			return $target;
		}

		if ( null === $fields ) {
			return self::error( 'sonia_invalid_payload', 400 );
		}

		$parent  = $target['product'];
		$priced  = $target['variation'] ? $target['variation'] : $parent;
		$pricing = array_intersect_key( $fields, array_flip( array( 'price', 'regular_price', 'sku' ) ) );

		if ( $pricing && $priced->is_type( 'variable' ) ) {
			return self::error( 'sonia_variation_required', 400 );
		}

		foreach ( array( 'price', 'regular_price' ) as $key ) {
			if ( isset( $fields[ $key ] ) && ( ! is_scalar( $fields[ $key ] ) || ! is_numeric( $fields[ $key ] ) || (float) $fields[ $key ] < 0 ) ) {
				return self::error( 'sonia_invalid_price', 400 );
			}
		}

		if ( isset( $fields['status'] ) && ! in_array( $fields['status'], array( 'publish', 'draft' ), true ) ) {
			return self::error( 'sonia_invalid_status', 400 );
		}

		try {
			if ( isset( $fields['name'] ) && is_string( $fields['name'] ) && '' !== trim( $fields['name'] ) ) {
				$parent->set_name( sanitize_text_field( $fields['name'] ) );
			}
			if ( isset( $fields['description'] ) && is_string( $fields['description'] ) ) {
				$parent->set_description( sanitize_textarea_field( $fields['description'] ) );
			}
			if ( isset( $fields['status'] ) ) {
				$parent->set_status( $fields['status'] );
			}
			if ( isset( $fields['sku'] ) && is_string( $fields['sku'] ) ) {
				$priced->set_sku( sanitize_text_field( $fields['sku'] ) );
			}
			self::apply_prices( $priced, $fields );
		} catch ( WC_Data_Exception $exception ) {
			return self::error( 'sonia_' . sanitize_key( $exception->getErrorCode() ), 409 );
		}

		if ( $priced !== $parent ) {
			$priced->save();
		}
		$parent->save();

		$fresh = wc_get_product( $parent->get_id() );
		$date  = $fresh instanceof WC_Product ? $fresh->get_date_modified() : null;

		return array(
			'ok'            => true,
			'date_modified' => $date ? gmdate( 'Y-m-d\TH:i:s\Z', $date->getTimestamp() ) : Payloads::now(),
		);
	}

	private static function order_create( array $payload ) {
		$status       = isset( $payload['status'] ) && is_string( $payload['status'] ) ? $payload['status'] : '';
		$currency     = isset( $payload['currency'] ) && is_string( $payload['currency'] ) ? strtoupper( $payload['currency'] ) : '';
		$customer     = isset( $payload['customer'] ) && is_array( $payload['customer'] ) ? $payload['customer'] : null;
		$shipping     = isset( $payload['shipping'] ) && is_array( $payload['shipping'] ) ? $payload['shipping'] : null;
		$lines        = isset( $payload['line_items'] ) && is_array( $payload['line_items'] ) ? $payload['line_items'] : array();
		$free_lines   = isset( $payload['free_lines'] ) && is_array( $payload['free_lines'] ) ? $payload['free_lines'] : array();
		$sonia_id     = self::text( $payload, 'sonia_order_id' );
		$shipping_fee = isset( $payload['shipping_total'] ) && is_scalar( $payload['shipping_total'] ) && is_numeric( $payload['shipping_total'] ) ? (string) $payload['shipping_total'] : '0';

		if ( ! in_array( $status, self::ORDER_CREATE_STATUSES, true ) || 1 !== preg_match( '/^[A-Z]{3}$/', $currency ) || null === $customer || '' === $sonia_id || ( ! $lines && ! $free_lines ) ) {
			return self::error( 'sonia_invalid_payload', 400 );
		}

		$items = array();
		foreach ( $lines as $line ) {
			$target   = is_array( $line ) ? self::target( $line ) : self::error( 'sonia_invalid_line', 400 );
			$quantity = is_array( $line ) && isset( $line['quantity'] ) && is_int( $line['quantity'] ) ? $line['quantity'] : 0;
			$total    = is_array( $line ) && isset( $line['total'] ) && is_scalar( $line['total'] ) && is_numeric( $line['total'] ) ? (string) $line['total'] : null;

			if ( $target instanceof WP_Error ) {
				return $target;
			}
			if ( $quantity < 1 || null === $total ) {
				return self::error( 'sonia_invalid_line', 400 );
			}
			if ( $target['product']->is_type( 'variable' ) && ! $target['variation'] ) {
				return self::error( 'sonia_variation_required', 400 );
			}

			$items[] = array( $target['variation'] ? $target['variation'] : $target['product'], $quantity, wc_format_decimal( $total ) );
		}

		$fees = array();
		foreach ( $free_lines as $line ) {
			$name     = is_array( $line ) ? self::text( $line, 'name' ) : '';
			$quantity = is_array( $line ) && isset( $line['quantity'] ) && is_int( $line['quantity'] ) ? $line['quantity'] : 0;
			$total    = is_array( $line ) && isset( $line['total'] ) && is_scalar( $line['total'] ) && is_numeric( $line['total'] ) ? (string) $line['total'] : null;

			if ( '' === $name || $quantity < 1 || null === $total ) {
				return self::error( 'sonia_invalid_free_line', 400 );
			}

			$fees[] = array( $quantity > 1 ? $name . ' × ' . $quantity : $name, wc_format_decimal( $total ) );
		}

		$existing = wc_get_orders(
			array(
				'type'       => 'shop_order',
				'status'     => array_keys( wc_get_order_statuses() ),
				'limit'      => 1,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'   => '_soniapp_order_id',
						'value' => $sonia_id,
					),
					array(
						'key'   => '_sonia_order_id',
						'value' => $sonia_id,
					),
				),
			)
		);
		if ( $existing && $existing[0] instanceof WC_Order ) {
			return array(
				'ok'       => true,
				'order_id' => $existing[0]->get_id(),
				'number'   => (string) $existing[0]->get_order_number(),
			);
		}

		$order = wc_create_order( array( 'created_via' => 'soniapp' ) );
		if ( $order instanceof WP_Error ) {
			return self::error( 'sonia_order_failed', 500 );
		}

		$order->set_currency( $currency );
		$order->set_payment_method_title( self::text( $payload, 'payment_method_title' ) );
		$order->set_billing_first_name( self::text( $customer, 'first_name' ) );
		$order->set_billing_last_name( self::text( $customer, 'last_name' ) );
		$order->set_billing_phone( self::text( $customer, 'phone' ) );

		$email = isset( $customer['email'] ) && is_string( $customer['email'] ) ? sanitize_email( $customer['email'] ) : '';
		if ( '' !== $email && is_email( $email ) ) {
			$order->set_billing_email( $email );
		}

		if ( null !== $shipping ) {
			self::apply_shipping( $order, $shipping, $customer );
		}

		foreach ( $items as $item ) {
			$order->add_product(
				$item[0],
				$item[1],
				array(
					'subtotal' => $item[2],
					'total'    => $item[2],
				)
			);
		}

		foreach ( $fees as $fee ) {
			$line = new WC_Order_Item_Fee();
			$line->set_name( $fee[0] );
			$line->set_amount( $fee[1] );
			$line->set_total( $fee[1] );
			$line->set_tax_status( 'none' );
			$order->add_item( $line );
		}

		if ( (float) $shipping_fee > 0 ) {
			$line = new WC_Order_Item_Shipping();
			$line->set_method_title( __( 'Shipping', 'soniapp-for-woocommerce' ) );
			$line->set_method_id( 'soniapp' );
			$line->set_total( wc_format_decimal( $shipping_fee ) );
			$order->add_item( $line );
		}

		$order->update_meta_data( '_soniapp_order_id', $sonia_id );
		$order->update_meta_data( '_wc_order_attribution_source_type', 'utm' );
		$order->update_meta_data( '_wc_order_attribution_utm_source', 'Sonia' );
		$order->calculate_totals( false );
		$order->save();

		$note = isset( $payload['note'] ) && is_string( $payload['note'] ) ? sanitize_textarea_field( $payload['note'] ) : '';
		if ( '' !== $note ) {
			$order->add_order_note( $note );
		}

		wc_reduce_stock_levels( $order->get_id() );

		$order = wc_get_order( $order->get_id() );
		$order->update_status( $status, __( 'Order created from Sonia.', 'soniapp-for-woocommerce' ) );

		return array(
			'ok'       => true,
			'order_id' => $order->get_id(),
			'number'   => (string) $order->get_order_number(),
		);
	}

	private static function order_cancel( array $payload ) {
		$order = self::order( $payload );
		if ( $order instanceof WP_Error ) {
			return $order;
		}

		if ( 'cancelled' !== $order->get_status() ) {
			$order->update_status( 'cancelled', __( 'Cancelled from Sonia.', 'soniapp-for-woocommerce' ) );
		}

		return array( 'ok' => true );
	}

	private static function order_address( array $payload ) {
		$order = self::order( $payload );
		if ( $order instanceof WP_Error ) {
			return $order;
		}

		if ( in_array( $order->get_status(), self::CLOSED_STATUSES, true ) ) {
			return self::error( 'sonia_order_closed', 409 );
		}

		$shipping  = isset( $payload['shipping'] ) && is_array( $payload['shipping'] ) ? $payload['shipping'] : array();
		$country   = strtoupper( self::text( $shipping, 'country' ) );
		$country   = '' === $country ? SvGeo::COUNTRY : $country;
		$address_1 = self::text( $shipping, 'address_1' );

		if ( '' === $address_1 || 1 !== preg_match( '/^[A-Z]{2}$/', $country ) ) {
			return self::error( 'sonia_invalid_address', 400 );
		}

		$department   = null;
		$municipality = null;

		if ( SvGeo::COUNTRY === $country ) {
			$sv           = isset( $shipping['sv'] ) && is_array( $shipping['sv'] ) ? $shipping['sv'] : array();
			$department   = SvGeo::department( self::text( $sv, 'department' ) );
			$municipality = SvGeo::municipality( $department, self::text( $sv, 'municipality' ) );
			$code         = null !== $department ? SvGeo::state_code( $department ) : null;

			if ( null === $municipality || null === $code ) {
				return self::error( 'sonia_invalid_address', 400 );
			}

			$order->set_shipping_city( $municipality );
			$order->set_shipping_state( $code );
		} else {
			$order->set_shipping_city( self::text( $shipping, 'city' ) );
			$order->set_shipping_state( self::state_code( $country, self::text( $shipping, 'state' ) ) );
		}

		$order->set_shipping_address_1( $address_1 );
		$order->set_shipping_address_2( self::text( $shipping, 'address_2' ) );
		$order->set_shipping_country( $country );

		$phone = self::text( $shipping, 'phone' );
		if ( '' !== $phone && method_exists( $order, 'set_shipping_phone' ) ) {
			$order->set_shipping_phone( $phone );
		}

		if ( '' === $order->get_shipping_first_name() && '' === $order->get_shipping_last_name() ) {
			$order->set_shipping_first_name( $order->get_billing_first_name() );
			$order->set_shipping_last_name( $order->get_billing_last_name() );
		}

		if ( null !== $department ) {
			SvGeo::set_on_order( $order, $department, $municipality );
		}
		$order->save();
		$order->add_order_note( __( 'Shipping address updated from Sonia.', 'soniapp-for-woocommerce' ) );

		return array( 'ok' => true );
	}

	private static function state_code( string $country, string $state ): string {
		$states = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_states( $country ) : array();
		if ( ! is_array( $states ) || '' === $state || isset( $states[ $state ] ) ) {
			return $state;
		}

		foreach ( $states as $code => $name ) {
			if ( 0 === strcasecmp( remove_accents( (string) $name ), remove_accents( $state ) ) ) {
				return (string) $code;
			}
		}

		return $state;
	}

	private static function apply_shipping( WC_Order $order, array $shipping, array $customer ): void {
		$country    = strtoupper( self::text( $shipping, 'country' ) );
		$state      = self::text( $shipping, 'state' );
		$city       = self::text( $shipping, 'city' );
		$sv         = isset( $shipping['sv'] ) && is_array( $shipping['sv'] ) ? $shipping['sv'] : null;
		$department = null;

		if ( SvGeo::COUNTRY === $country && null !== $sv ) {
			$department   = SvGeo::department( self::text( $sv, 'department' ) );
			$municipality = SvGeo::municipality( $department, self::text( $sv, 'municipality' ) );
			$code         = null !== $department ? SvGeo::state_code( $department ) : null;

			if ( null !== $code ) {
				$state = (string) $code;
			}
			if ( null !== $municipality ) {
				$city = $municipality;
			}
		}

		$address = array(
			'first_name' => self::text( $customer, 'first_name' ),
			'last_name'  => self::text( $customer, 'last_name' ),
			'phone'      => self::text( $customer, 'phone' ),
			'address_1'  => self::text( $shipping, 'address_1' ),
			'address_2'  => self::text( $shipping, 'address_2' ),
			'city'       => $city,
			'state'      => $state,
			'country'    => $country,
		);

		$order->set_address( $address, 'shipping' );
		$order->set_billing_address_1( $address['address_1'] );
		$order->set_billing_address_2( $address['address_2'] );
		$order->set_billing_city( $address['city'] );
		$order->set_billing_state( $address['state'] );
		$order->set_billing_country( $address['country'] );

		if ( null !== $department ) {
			SvGeo::store_on_order( $order );
		}
	}

	private static function apply_prices( WC_Product $product, array $fields ): void {
		$has_price   = isset( $fields['price'] );
		$has_regular = isset( $fields['regular_price'] );

		if ( $has_regular ) {
			$product->set_regular_price( wc_format_decimal( $fields['regular_price'] ) );
		}

		if ( ! $has_price ) {
			return;
		}

		$price   = wc_format_decimal( $fields['price'] );
		$regular = (string) $product->get_regular_price();

		if ( '' === $regular ) {
			$product->set_regular_price( $price );
			$product->set_sale_price( '' );
		} elseif ( (float) $price < (float) $regular ) {
			$product->set_sale_price( $price );
		} else {
			if ( ! $has_regular ) {
				$product->set_regular_price( $price );
			}
			$product->set_sale_price( '' );
		}
	}

	private static function target( array $payload ) {
		$product_id   = self::id( $payload, 'product_id' );
		$variation_id = self::id( $payload, 'variation_id' );
		$product      = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof WC_Product || $product->is_type( 'variation' ) ) {
			return self::error( 'sonia_product_not_found', 404 );
		}

		$variation = null;
		if ( $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation instanceof WC_Product || ! $variation->is_type( 'variation' ) || $variation->get_parent_id() !== $product_id ) {
				return self::error( 'sonia_variation_not_found', 404 );
			}
		}

		return array(
			'product'   => $product,
			'variation' => $variation,
		);
	}

	private static function order( array $payload ) {
		$order_id = self::id( $payload, 'order_id' );
		$order    = $order_id ? wc_get_order( $order_id ) : null;

		return $order instanceof WC_Order ? $order : self::error( 'sonia_order_not_found', 404 );
	}

	private static function id( array $data, string $key ): int {
		if ( ! isset( $data[ $key ] ) ) {
			return 0;
		}

		$value = $data[ $key ];
		if ( is_int( $value ) && $value > 0 ) {
			return $value;
		}

		return is_string( $value ) && ctype_digit( $value ) ? (int) $value : 0;
	}

	private static function modified_after( array $payload ) {
		if ( ! isset( $payload['modified_after'] ) || null === $payload['modified_after'] || '' === $payload['modified_after'] ) {
			return null;
		}

		$timestamp = is_string( $payload['modified_after'] ) ? strtotime( $payload['modified_after'] ) : false;

		return false === $timestamp ? false : $timestamp;
	}

	private static function paging( array $payload ): array {
		$page     = isset( $payload['page'] ) && is_numeric( $payload['page'] ) ? max( 1, (int) $payload['page'] ) : 1;
		$per_page = isset( $payload['per_page'] ) && is_numeric( $payload['per_page'] ) ? (int) $payload['per_page'] : self::PER_PAGE_MAX;

		return array( $page, min( self::PER_PAGE_MAX, max( 1, $per_page ) ) );
	}

	private static function text( array $data, string $key ): string {
		return isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? sanitize_text_field( (string) $data[ $key ] ) : '';
	}

	private static function url( array $data, string $key ) {
		if ( ! isset( $data[ $key ] ) || null === $data[ $key ] || '' === $data[ $key ] ) {
			return null;
		}

		if ( ! is_string( $data[ $key ] ) ) {
			return false;
		}

		$url = esc_url_raw( $data[ $key ], array( 'http', 'https' ) );

		return '' === $url ? false : $url;
	}

	private static function error( string $code, int $status ): WP_Error {
		return new WP_Error( $code, $code, array( 'status' => $status ) );
	}
}
