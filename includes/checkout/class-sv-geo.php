<?php

namespace Soniapp\WooCommerce\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class SvGeo {

	const COUNTRY = 'SV';

	const STATE_CODES = array(
		'SV-AH' => 'Ahuachapán',
		'SV-SA' => 'Santa Ana',
		'SV-SO' => 'Sonsonate',
		'SV-CH' => 'Chalatenango',
		'SV-LI' => 'La Libertad',
		'SV-SS' => 'San Salvador',
		'SV-CU' => 'Cuscatlán',
		'SV-PA' => 'La Paz',
		'SV-CA' => 'Cabañas',
		'SV-SV' => 'San Vicente',
		'SV-US' => 'Usulután',
		'SV-SM' => 'San Miguel',
		'SV-MO' => 'Morazán',
		'SV-UN' => 'La Unión',
	);

	const META_DEPARTMENT   = '_soniapp_sv_department';
	const META_MUNICIPALITY = '_soniapp_sv_municipality';
	const LEGACY_PREFIX     = '_sonia_sv_';

	private static $geo = null;

	public static function geo(): array {
		if ( null === self::$geo ) {
			$path = SONIAPP_PATH . 'assets/data/sv-geo.json';
			$data = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null;
			$map  = array();

			if ( is_array( $data ) ) {
				foreach ( $data as $department ) {
					if ( isset( $department['name'], $department['municipios'] ) && is_array( $department['municipios'] ) ) {
						$map[ (string) $department['name'] ] = array_map( 'strval', $department['municipios'] );
					}
				}
			}

			self::$geo = $map;
		}

		return self::$geo;
	}

	public static function departments_by_code(): array {
		$states = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_states( self::COUNTRY ) : array();
		if ( ! is_array( $states ) || ! $states ) {
			return self::STATE_CODES;
		}

		$map = array();
		foreach ( $states as $code => $label ) {
			$name = self::match_department( (string) $label );
			if ( null !== $name ) {
				$map[ (string) $code ] = $name;
			}
		}

		return $map;
	}

	public static function state_code( string $department ): ?string {
		$code = array_search( $department, self::departments_by_code(), true );

		return false === $code ? null : (string) $code;
	}

	public static function department( string $value ): ?string {
		$value = trim( $value );
		if ( '' === $value ) {
			return null;
		}

		if ( isset( self::STATE_CODES[ strtoupper( $value ) ] ) ) {
			return self::STATE_CODES[ strtoupper( $value ) ];
		}

		$by_code = self::departments_by_code();
		if ( isset( $by_code[ $value ] ) ) {
			return $by_code[ $value ];
		}

		return self::match_department( $value );
	}

	private static function match_department( string $value ): ?string {
		$needle = self::fold( $value );
		foreach ( array_keys( self::geo() ) as $name ) {
			if ( self::fold( $name ) === $needle ) {
				return $name;
			}
		}

		return null;
	}

	public static function municipality( ?string $department, string $value ): ?string {
		$needle = self::fold( $value );
		if ( '' === $needle ) {
			return null;
		}

		$geo       = self::geo();
		$candidate = null !== $department && isset( $geo[ $department ] ) ? array( $department => $geo[ $department ] ) : $geo;

		foreach ( $candidate as $municipios ) {
			foreach ( $municipios as $name ) {
				if ( self::fold( $name ) === $needle ) {
					return $name;
				}
			}
		}

		return null;
	}

	public static function split_combined( string $value ): array {
		$parts = explode( '|', $value, 2 );
		if ( 2 !== count( $parts ) ) {
			return array( null, null );
		}

		$geo = self::geo();
		if ( ! isset( $geo[ $parts[0] ] ) || ! in_array( $parts[1], $geo[ $parts[0] ], true ) ) {
			return array( null, null );
		}

		return array( $parts[0], $parts[1] );
	}

	public static function for_order( WC_Order $order ): array {
		$department   = (string) $order->get_meta( self::META_DEPARTMENT );
		$municipality = (string) $order->get_meta( self::META_MUNICIPALITY );
		if ( '' === $department ) {
			$department   = (string) $order->get_meta( self::LEGACY_PREFIX . 'department' );
			$municipality = (string) $order->get_meta( self::LEGACY_PREFIX . 'municipality' );
		}

		if ( '' !== $department ) {
			return array(
				'department'   => $department,
				'municipality' => '' !== $municipality ? $municipality : null,
			);
		}

		return self::derive( $order );
	}

	public static function derive( WC_Order $order ): array {
		foreach ( array( 'shipping', 'billing' ) as $type ) {
			$combined = BlockFields::value( $order, $type );
			if ( '' !== $combined ) {
				list( $department, $municipality ) = self::split_combined( $combined );
				if ( null !== $department ) {
					return array(
						'department'   => $department,
						'municipality' => $municipality,
					);
				}
			}

			$address = $order->get_address( $type );
			if ( ! isset( $address['country'] ) || self::COUNTRY !== $address['country'] ) {
				continue;
			}

			$department = self::department( isset( $address['state'] ) ? (string) $address['state'] : '' );

			return array(
				'department'   => $department,
				'municipality' => self::municipality( $department, isset( $address['city'] ) ? (string) $address['city'] : '' ),
			);
		}

		return array(
			'department'   => null,
			'municipality' => null,
		);
	}

	public static function set_on_order( WC_Order $order, string $department, ?string $municipality ): void {
		$order->update_meta_data( self::META_DEPARTMENT, $department );
		$order->update_meta_data( self::META_MUNICIPALITY, null !== $municipality ? $municipality : '' );

		if ( null === $municipality ) {
			return;
		}

		foreach ( array( 'shipping', 'billing' ) as $type ) {
			if ( '' !== BlockFields::value( $order, $type ) ) {
				$order->update_meta_data( '_wc_' . $type . '/' . BlockFields::FIELD_ID, $department . '|' . $municipality );
			}
		}
	}

	public static function sync_after_admin_edit( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$address = $order->get_address( 'shipping' );
		if ( empty( $address['address_1'] ) ) {
			$address = $order->get_address( 'billing' );
		}
		if ( ! isset( $address['country'] ) || self::COUNTRY !== $address['country'] ) {
			return;
		}

		$department = self::department( isset( $address['state'] ) ? (string) $address['state'] : '' );
		if ( null === $department ) {
			return;
		}

		$municipality = self::municipality( $department, isset( $address['city'] ) ? (string) $address['city'] : '' );
		$current      = self::for_order( $order );
		if ( $current['department'] === $department && ( null === $municipality || $current['municipality'] === $municipality ) ) {
			return;
		}

		self::set_on_order( $order, $department, $municipality );
		$order->save();
	}

	public static function store_on_order( WC_Order $order ): void {
		$sv = self::derive( $order );

		if ( null === $sv['department'] ) {
			$order->delete_meta_data( self::META_DEPARTMENT );
			$order->delete_meta_data( self::META_MUNICIPALITY );
			return;
		}

		$order->update_meta_data( self::META_DEPARTMENT, $sv['department'] );
		$order->update_meta_data( self::META_MUNICIPALITY, null !== $sv['municipality'] ? $sv['municipality'] : '' );
	}

	private static function fold( string $value ): string {
		return strtolower( trim( preg_replace( '/\s+/', ' ', remove_accents( $value ) ) ) );
	}
}
