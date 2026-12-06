<?php

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/includes/class-signature.php';

use Soniapp\WooCommerce\Signature;

$failures = 0;

function soniapp_assert( bool $condition, string $label ): void {
	global $failures;
	echo ( $condition ? 'PASS ' : 'FAIL ' ) . $label . PHP_EOL;
	if ( ! $condition ) {
		$failures++;
	}
}

$key      = 'test-secret';
$time     = 1700000000;
$body     = '{"type":"ping"}';
$expected = 'e78e83ab6cc42cb3901bb40a5b3ca06deacd241553cfcfc6c183380858966d15';
$header   = Signature::header( $key, $body, $time );

soniapp_assert( Signature::compute( $key, $time, $body ) === $expected, 'test vector digest' );
soniapp_assert( 't=1700000000,v1=' . $expected === $header, 'test vector header' );
soniapp_assert( Signature::verify( $key, $body, $header, $time ), 'valid signature verifies' );
soniapp_assert( Signature::verify( $key, $body, $header, $time + 300 ), 'signature at window edge verifies' );
soniapp_assert( ! Signature::verify( $key, '{"type":"pong"}', $header, $time ), 'tampered body rejected' );
soniapp_assert( ! Signature::verify( 'other-secret', $body, $header, $time ), 'wrong key rejected' );
soniapp_assert( ! Signature::verify( $key, $body, $header, $time + 301 ), 'expired timestamp rejected' );
soniapp_assert( ! Signature::verify( $key, $body, $header, $time - 301 ), 'future timestamp rejected' );
soniapp_assert( ! Signature::verify( $key, $body, 't=1700000000', $time ), 'missing v1 rejected' );
soniapp_assert( ! Signature::verify( $key, $body, '', $time ), 'empty header rejected' );
soniapp_assert( ! Signature::verify( '', $body, $header, $time ), 'empty key rejected' );

exit( $failures > 0 ? 1 : 0 );
