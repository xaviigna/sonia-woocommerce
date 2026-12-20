<?php

namespace Soniapp\WooCommerce\Fiscal;

defined( 'ABSPATH' ) || exit;

final class FacturoNote {

	const PREFIX = 'Facturo:';

	public static function parse( string $note ): ?array {
		$text = trim( wp_strip_all_tags( $note ) );
		if ( 0 !== strpos( $text, self::PREFIX ) ) {
			return null;
		}
		if ( ! preg_match( '#https://admin\.factura\.gob\.sv/consultaPublica\?[^\s"<]+#i', $text, $url ) ) {
			return null;
		}
		$query = array();
		parse_str( (string) wp_parse_url( html_entity_decode( $url[0] ), PHP_URL_QUERY ), $query );
		$ambiente = isset( $query['ambiente'] ) ? (string) $query['ambiente'] : '';
		$codigo   = isset( $query['codGen'] ) ? strtolower( (string) $query['codGen'] ) : '';
		$fecha    = isset( $query['fechaEmi'] ) ? (string) $query['fechaEmi'] : '';
		if ( ! in_array( $ambiente, array( '00', '01' ), true )
			|| ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $codigo )
			|| ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) ) {
			return null;
		}

		$numero = preg_match( '/DTE-(\d{2})-[A-Z0-9]{8}-\d{15}/', $text, $control ) ? $control[0] : null;
		$tipo   = $numero ? $control[1] : self::tipo_from_words( $text );
		if ( null === $tipo ) {
			return null;
		}

		return array(
			'issuer'            => 'facturo',
			'tipo'              => $tipo,
			'numero_control'    => $numero,
			'codigo_generacion' => $codigo,
			'fecha_emi'         => $fecha,
			'ambiente'          => $ambiente,
		);
	}

	private static function tipo_from_words( string $text ): ?string {
		$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
		if ( false !== strpos( $lower, 'crédito fiscal' ) || false !== strpos( $lower, 'credito fiscal' ) ) {
			return '03';
		}
		if ( false !== strpos( $lower, 'factura' ) ) {
			return '01';
		}
		return null;
	}
}
