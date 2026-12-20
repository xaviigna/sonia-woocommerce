<?php

namespace Soniapp\WooCommerce\Fiscal;

use Soniapp\WooCommerce\Checkout\SvGeo;

defined( 'ABSPATH' ) || exit;

final class SvHaciendaCheckout {

	const ID = 'sv-factura-hacienda-checkout';

	const KEYS = array(
		'requested'     => '_billing_requiere_factura_sv',
		'type'          => '_billing_type_sv',
		'dui'           => '_billing_dui_sv',
		'persona'       => '_billing_tipo_persona_sv',
		'legal_name'    => '_billing_nombre_razon_social_sv',
		'nit'           => '_billing_nit_sv',
		'nrc'           => '_billing_ncr_sv',
		'activity'      => '_billing_actividad_economica_sv',
		'email_confirm' => '_sv_dte_email_confirm',
	);

	public static function applies( array $meta ): bool {
		return '' !== self::value( $meta, 'type' ) || '' !== self::value( $meta, 'requested' );
	}

	public static function from_meta( array $meta, array $billing ): ?array {
		if ( ! self::applies( $meta ) ) {
			return null;
		}

		$requested = 'si' === strtolower( self::value( $meta, 'requested' ) );
		$type      = strtolower( self::value( $meta, 'type' ) );
		$doc_kind  = 'ccf' === $type ? '03' : '01';
		$persona   = strtolower( self::value( $meta, 'persona' ) );
		$activity  = self::split_activity( self::value( $meta, 'activity' ) );
		$address   = trim( implode( ', ', array_filter( array( trim( (string) ( $billing['address_1'] ?? '' ) ), trim( (string) ( $billing['address_2'] ?? '' ) ) ) ) ) );

		return array(
			'adapter'         => self::ID,
			'requested'       => $requested || '03' === $doc_kind,
			'doc_kind'        => $doc_kind,
			'persona'         => in_array( $persona, array( 'natural', 'juridica' ), true ) ? $persona : null,
			'legal_name'      => self::nullable( self::value( $meta, 'legal_name' ) ),
			'dui'             => self::nullable( self::value( $meta, 'dui' ) ),
			'nit'             => self::nullable( self::value( $meta, 'nit' ) ),
			'nrc'             => self::nullable( self::value( $meta, 'nrc' ) ),
			'activity_code'   => $activity['code'],
			'activity_desc'   => $activity['desc'],
			'address_state'   => self::state_name( (string) ( $billing['state'] ?? '' ) ),
			'address_city'    => self::nullable( trim( (string) ( $billing['city'] ?? '' ) ) ),
			'complemento'     => self::nullable( $address ),
			'email'           => self::nullable( trim( (string) ( $billing['email'] ?? '' ) ) ),
			'email_confirmed' => 'yes' === strtolower( self::value( $meta, 'email_confirm' ) ),
		);
	}

	public static function split_activity( string $raw ): array {
		if ( preg_match( '/^\s*(\d{5,6})\s*(?:[-–—:]\s*)?(.*)$/u', $raw, $m ) ) {
			return array( 'code' => $m[1], 'desc' => self::nullable( trim( $m[2] ) ) );
		}
		return array( 'code' => null, 'desc' => self::nullable( trim( $raw ) ) );
	}

	public static function state_name( string $state ): ?string {
		$state = trim( $state );
		if ( '' === $state ) {
			return null;
		}
		$code = strtoupper( $state );
		if ( isset( SvGeo::STATE_CODES[ $code ] ) ) {
			return SvGeo::STATE_CODES[ $code ];
		}
		if ( isset( SvGeo::STATE_CODES[ 'SV-' . $code ] ) ) {
			return SvGeo::STATE_CODES[ 'SV-' . $code ];
		}
		return $state;
	}

	private static function value( array $meta, string $key ): string {
		$raw = $meta[ self::KEYS[ $key ] ] ?? '';
		return is_scalar( $raw ) ? trim( (string) $raw ) : '';
	}

	private static function nullable( string $value ): ?string {
		return '' === $value ? null : $value;
	}
}
