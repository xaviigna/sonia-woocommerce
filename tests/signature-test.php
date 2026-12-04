<?php

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/includes/class-signature.php';

use Sonia\WooCommerce\Signature;

$failures = 0;

function sonia_wc_assert( bool $condition, string $label ): void {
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

sonia_wc_assert( Signature::compute( $key, $time, $body ) === $expected, 'test vector digest' );
sonia_wc_assert( 't=1700000000,v1=' . $expected === $header, 'test vector header' );
sonia_wc_assert( Signature::verify( $key, $body, $header, $time ), 'valid signature verifies' );
sonia_wc_assert( Signature::verify( $key, $body, $header, $time + 300 ), 'signature at window edge verifies' );
sonia_wc_assert( ! Signature::verify( $key, '{"type":"pong"}', $header, $time ), 'tampered body rejected' );
sonia_wc_assert( ! Signature::verify( 'other-secret', $body, $header, $time ), 'wrong key rejected' );
sonia_wc_assert( ! Signature::verify( $key, $body, $header, $time + 301 ), 'expired timestamp rejected' );
sonia_wc_assert( ! Signature::verify( $key, $body, $header, $time - 301 ), 'future timestamp rejected' );
sonia_wc_assert( ! Signature::verify( $key, $body, 't=1700000000', $time ), 'missing v1 rejected' );
sonia_wc_assert( ! Signature::verify( $key, $body, '', $time ), 'empty header rejected' );
sonia_wc_assert( ! Signature::verify( '', $body, $header, $time ), 'empty key rejected' );

exit( $failures > 0 ? 1 : 0 );
