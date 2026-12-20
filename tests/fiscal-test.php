<?php

define( 'ABSPATH', __DIR__ . '/' );

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

require dirname( __DIR__ ) . '/includes/checkout/class-sv-geo.php';
require dirname( __DIR__ ) . '/includes/fiscal/class-sv-hacienda-checkout.php';
require dirname( __DIR__ ) . '/includes/fiscal/class-facturo-note.php';

use Soniapp\WooCommerce\Fiscal\FacturoNote;
use Soniapp\WooCommerce\Fiscal\SvHaciendaCheckout;

$failures = 0;

function soniapp_assert( bool $condition, string $label ): void {
	global $failures;
	echo ( $condition ? 'PASS ' : 'FAIL ' ) . $label . PHP_EOL;
	if ( ! $condition ) {
		$failures++;
	}
}

$billing = array( 'state' => 'SV-SS', 'city' => 'Aguilares', 'address_1' => 'Col. Escalón', 'address_2' => 'Casa 4', 'email' => 'compras@cliente.com' );
$ccf     = array(
	'_billing_requiere_factura_sv'     => 'si',
	'_billing_type_sv'                 => 'ccf',
	'_billing_tipo_persona_sv'         => 'juridica',
	'_billing_nombre_razon_social_sv'  => 'Cliente SA de CV',
	'_billing_nit_sv'                  => '0614-010203-104-5',
	'_billing_ncr_sv'                  => '123456-7',
	'_billing_actividad_economica_sv'  => '79120 — Actividades de los operadores turísticos',
	'_sv_dte_email_confirm'            => 'yes',
);

$f = SvHaciendaCheckout::from_meta( $ccf, $billing );
soniapp_assert( '03' === $f['doc_kind'] && true === $f['requested'], 'ccf maps to 03 requested' );
soniapp_assert( '0614-010203-104-5' === $f['nit'] && '123456-7' === $f['nrc'], 'nit and nrc (ncr key) read' );
soniapp_assert( '79120' === $f['activity_code'] && 'Actividades de los operadores turísticos' === $f['activity_desc'], 'activity split into code and description' );
soniapp_assert( 'San Salvador' === $f['address_state'] && 'Aguilares' === $f['address_city'], 'state code normalized to name' );
soniapp_assert( 'Col. Escalón, Casa 4' === $f['complemento'], 'complemento joins both address lines' );
soniapp_assert( true === $f['email_confirmed'] && 'juridica' === $f['persona'], 'email confirmation and persona' );

$cf = SvHaciendaCheckout::from_meta( array( '_billing_requiere_factura_sv' => 'no', '_billing_type_sv' => 'cf' ), $billing );
soniapp_assert( '01' === $cf['doc_kind'] && false === $cf['requested'] && null === $cf['nit'], 'cf without data is not requested' );

soniapp_assert( null === SvHaciendaCheckout::from_meta( array(), $billing ), 'no adapter meta gives null' );
soniapp_assert( 'San Vicente' === SvHaciendaCheckout::state_name( 'SV' ), 'bare SV code is San Vicente' );
soniapp_assert( 'Santa Ana' === SvHaciendaCheckout::state_name( 'Santa Ana' ), 'state name passes through' );
soniapp_assert( null === SvHaciendaCheckout::split_activity( 'Turismo' )['code'], 'activity without code keeps no code' );

$note = 'Facturo: Crédito fiscal emitida · N.º de control DTE-03-M001P001-000000000000123 · Código de generación 3F2A1B4C-5D6E-4F70-8A91-B2C3D4E5F607 · Consulta en Hacienda: https://admin.factura.gob.sv/consultaPublica?ambiente=01&amp;codGen=3F2A1B4C-5D6E-4F70-8A91-B2C3D4E5F607&amp;fechaEmi=2026-12-18';
$dte  = FacturoNote::parse( $note );
soniapp_assert( null !== $dte && '03' === $dte['tipo'], 'facturo note parsed as 03' );
soniapp_assert( '3f2a1b4c-5d6e-4f70-8a91-b2c3d4e5f607' === $dte['codigo_generacion'] && '01' === $dte['ambiente'] && '2026-12-18' === $dte['fecha_emi'], 'codigo, ambiente and fecha from the URL' );
soniapp_assert( 'DTE-03-M001P001-000000000000123' === $dte['numero_control'], 'numero de control read' );
soniapp_assert( null === FacturoNote::parse( 'Pedido enviado' ), 'other notes ignored' );
soniapp_assert( null === FacturoNote::parse( 'Facturo: error al emitir' ), 'facturo note without link ignored' );

exit( $failures > 0 ? 1 : 0 );
