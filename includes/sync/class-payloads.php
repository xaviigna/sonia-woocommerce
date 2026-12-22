<?php

namespace Soniapp\WooCommerce\Sync;

use Soniapp\WooCommerce\Checkout\SvGeo;
use Soniapp\WooCommerce\Fiscal\Fiscal;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;

defined( 'ABSPATH' ) || exit;

final class Payloads {

	const PUBLIC_STATUSES     = array( 'publish', 'private' );
	const PRODUCT_TYPES       = array( 'simple', 'variable' );
	const DESCRIPTION_MAX_LEN = 5000;
	const SUMMARY_MAX_LEN     = 2000;
	const ATTRIBUTES_MAX      = 50;
	const ATTRIBUTE_VALUES    = 50;
	const TAGS_MAX            = 30;
	const BRAND_TAXONOMIES    = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand', 'pa_marca' );
	const IMAGES_MAX          = 10;

	public static function now(): string {
		return gmdate( 'Y-m-d\TH:i:s\Z' );
	}

	public static function is_mirrored( $product ): bool {
		return $product instanceof WC_Product
			&& in_array( $product->get_type(), self::PRODUCT_TYPES, true )
			&& in_array( $product->get_status(), self::PUBLIC_STATUSES, true );
	}

	public static function product( WC_Product $product ): array {
		$description = $product->get_description();
		if ( '' === trim( wp_strip_all_tags( $description ) ) ) {
			$description = $product->get_short_description();
		}

		$manage = (bool) $product->get_manage_stock();

		return array(
			'id'             => $product->get_id(),
			'type'           => $product->get_type(),
			'status'         => $product->get_status(),
			'name'           => self::plain( $product->get_name() ),
			'description'    => self::truncate( self::plain( $description ), self::DESCRIPTION_MAX_LEN ),
			'short_description' => self::truncate( self::plain( $product->get_short_description() ), self::SUMMARY_MAX_LEN ),
			'attributes'     => self::attributes( $product ),
			'brand'          => self::brand( $product->get_id() ),
			'tags'           => array_slice( self::term_names( $product->get_id(), 'product_tag' ), 0, self::TAGS_MAX ),
			'sku'            => (string) $product->get_sku(),
			'categories'     => self::categories( $product->get_id() ),
			'images'         => self::images( $product ),
			'price'          => self::money( $product->get_price() ),
			'regular_price'  => self::money( $product->get_regular_price() ),
			'manage_stock'   => $manage,
			'stock_quantity' => self::stock( $product ),
			'stock_status'   => (string) $product->get_stock_status(),
			'permalink'      => (string) get_permalink( $product->get_id() ),
			'date_modified'  => self::date( $product->get_date_modified() ? $product->get_date_modified() : $product->get_date_created() ),
			'variations'     => $product->is_type( 'variable' ) ? self::variations( $product ) : array(),
		);
	}

	public static function stock_update( WC_Product $product ): array {
		$is_variation = $product->is_type( 'variation' );

		return array(
			'product_id'     => $is_variation ? $product->get_parent_id() : $product->get_id(),
			'variation_id'   => $is_variation ? $product->get_id() : null,
			'manage_stock'   => (bool) $product->get_manage_stock(),
			'stock_quantity' => self::stock( $product ),
			'modified_at'    => self::now(),
		);
	}

	public static function order( WC_Order $order ): array {
		$shipping_lines = array();
		foreach ( $order->get_shipping_methods() as $line ) {
			$shipping_lines[] = array(
				'method_id'    => (string) $line->get_method_id(),
				'method_title' => self::plain( $line->get_method_title() ),
				'total'        => self::money( $line->get_total() ),
			);
		}

		$fee_lines = array();
		foreach ( $order->get_items( 'fee' ) as $fee ) {
			$fee_lines[] = array(
				'id'    => $fee->get_id(),
				'name'  => self::plain( $fee->get_name() ),
				'total' => self::money( $fee->get_total() ),
			);
		}

		$line_items = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product      = $item->get_product();
			$line_items[] = array(
				'id'           => $item->get_id(),
				'product_id'   => (int) $item->get_product_id(),
				'variation_id' => $item->get_variation_id() ? (int) $item->get_variation_id() : null,
				'name'         => self::plain( $item->get_name() ),
				'sku'          => $product ? (string) $product->get_sku() : '',
				'quantity'     => (int) $item->get_quantity(),
				'price'        => self::money( $order->get_item_total( $item, false, false ) ),
				'total'        => self::money( $item->get_total() ),
			);
		}

		$payload = array(
			'id'                   => $order->get_id(),
			'number'               => (string) $order->get_order_number(),
			'status'               => $order->get_status(),
			'currency'             => $order->get_currency(),
			'created_at'           => self::date( $order->get_date_created() ),
			'paid_at'              => $order->get_date_paid() ? self::date( $order->get_date_paid() ) : null,
			'date_modified'        => self::date( $order->get_date_modified() ? $order->get_date_modified() : $order->get_date_created() ),
			'subtotal'             => self::money( $order->get_subtotal() ),
			'shipping_total'       => self::money( $order->get_shipping_total() ),
			'discount_total'       => self::money( $order->get_discount_total() ),
			'total_tax'            => self::money( $order->get_total_tax() ),
			'prices_include_tax'   => (bool) $order->get_prices_include_tax(),
			'total'                => self::money( $order->get_total() ),
			'payment_method'       => (string) $order->get_payment_method(),
			'payment_method_title' => self::plain( $order->get_payment_method_title() ),
			'customer_note'        => self::plain( $order->get_customer_note() ),
			'billing'              => array(
				'first_name' => self::plain( $order->get_billing_first_name() ),
				'last_name'  => self::plain( $order->get_billing_last_name() ),
				'company'    => self::plain( $order->get_billing_company() ),
				'email'      => (string) $order->get_billing_email(),
				'phone'      => self::plain( $order->get_billing_phone() ),
				'address_1'  => self::plain( $order->get_billing_address_1() ),
				'address_2'  => self::plain( $order->get_billing_address_2() ),
				'city'       => self::plain( $order->get_billing_city() ),
				'state'      => self::plain( $order->get_billing_state() ),
				'postcode'   => self::plain( $order->get_billing_postcode() ),
				'country'    => (string) $order->get_billing_country(),
			),
			'shipping'             => array(
				'first_name' => self::plain( $order->get_shipping_first_name() ),
				'last_name'  => self::plain( $order->get_shipping_last_name() ),
				'company'    => self::plain( $order->get_shipping_company() ),
				'phone'      => self::plain( $order->get_shipping_phone() ),
				'address_1'  => self::plain( $order->get_shipping_address_1() ),
				'address_2'  => self::plain( $order->get_shipping_address_2() ),
				'city'       => self::plain( $order->get_shipping_city() ),
				'state'      => self::plain( $order->get_shipping_state() ),
				'postcode'   => self::plain( $order->get_shipping_postcode() ),
				'country'    => (string) $order->get_shipping_country(),
			),
			'shipping_lines'       => $shipping_lines,
			'line_items'           => $line_items,
			'fee_lines'            => $fee_lines,
			'sv'                   => SvGeo::for_order( $order ),
			'sonia_order_id'       => self::sonia_order_id( $order ),
		);

		$fiscal = Fiscal::for_order( $order );
		if ( null !== $fiscal ) {
			$payload['fiscal'] = $fiscal;
		}
		return $payload;
	}

	private static function variations( WC_Product $product ): array {
		$variations = array();

		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof WC_Product ) {
				continue;
			}

			$image_id     = $variation->get_image_id();
			$image        = $image_id ? wp_get_attachment_url( $image_id ) : false;
			$variations[] = array(
				'id'             => $variation->get_id(),
				'sku'            => (string) $variation->get_sku(),
				'status'         => $variation->get_status(),
				'attributes'     => (object) self::variation_attributes( $variation, $product ),
				'price'          => self::money( $variation->get_price() ),
				'regular_price'  => self::money( $variation->get_regular_price() ),
				'manage_stock'   => (bool) $variation->get_manage_stock(),
				'stock_quantity' => self::stock( $variation ),
				'stock_status'   => (string) $variation->get_stock_status(),
				'image'          => $image ? $image : null,
			);
		}

		return $variations;
	}

	private static function variation_attributes( WC_Product $variation, WC_Product $parent ): array {
		$attributes = array();

		foreach ( $variation->get_attributes() as $name => $value ) {
			$value = (string) $value;
			if ( '' !== $value && taxonomy_exists( $name ) ) {
				$term  = get_term_by( 'slug', $value, $name );
				$value = $term ? $term->name : $value;
			}
			$attributes[ self::plain( wc_attribute_label( $name, $parent ) ) ] = self::plain( $value );
		}

		return $attributes;
	}

	public static function sonia_order_id( WC_Order $order ): ?string {
		foreach ( array( '_soniapp_order_id', '_sonia_order_id' ) as $key ) {
			$value = (string) $order->get_meta( $key );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return null;
	}

	private static function categories( int $product_id ): array {
		return self::term_names( $product_id, 'product_cat' );
	}

	private static function term_names( int $product_id, string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$names = wp_get_post_terms( $product_id, $taxonomy, array( 'fields' => 'names' ) );

		return is_array( $names ) ? array_values( array_filter( array_map( array( self::class, 'plain' ), $names ), 'strlen' ) ) : array();
	}

	private static function brand( int $product_id ): string {
		foreach ( self::BRAND_TAXONOMIES as $taxonomy ) {
			$names = self::term_names( $product_id, $taxonomy );
			if ( $names ) {
				return self::truncate( $names[0], 100 );
			}
		}

		return '';
	}

	private static function attributes( WC_Product $product ): array {
		$out = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
				: $attribute->get_options();
			$values = array_values( array_filter( array_map( array( self::class, 'plain' ), (array) $values ), 'strlen' ) );
			if ( ! $values ) {
				continue;
			}
			$out[] = array(
				'name'    => self::truncate( self::plain( wc_attribute_label( $attribute->get_name(), $product ) ), 100 ),
				'options' => array_slice( $values, 0, self::ATTRIBUTE_VALUES ),
			);
			if ( count( $out ) >= self::ATTRIBUTES_MAX ) {
				break;
			}
		}

		return $out;
	}

	private static function images( WC_Product $product ): array {
		$ids  = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
		$urls = array();

		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			$url = wp_get_attachment_url( $id );
			if ( $url ) {
				$urls[] = $url;
			}
			if ( count( $urls ) >= self::IMAGES_MAX ) {
				break;
			}
		}

		return $urls;
	}

	private static function stock( WC_Product $product ): ?int {
		if ( ! $product->get_manage_stock() ) {
			return null;
		}

		$quantity = $product->get_stock_quantity();

		return null === $quantity ? null : (int) $quantity;
	}

	public static function money( $value ): string {
		return (string) wc_format_decimal( '' === $value || null === $value ? 0 : $value, wc_get_price_decimals() );
	}

	private static function date( $date ): ?string {
		return $date ? gmdate( 'Y-m-d\TH:i:s\Z', $date->getTimestamp() ) : null;
	}

	public static function plain( $text ): string {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( preg_replace( '/[ \t\x{00A0}]+/u', ' ', preg_replace( '/\R{3,}/u', "\n\n", $text ) ) );
	}

	private static function truncate( string $text, int $length ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $length ) : substr( $text, 0, $length );
	}
}
