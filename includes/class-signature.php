<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Signature {

	const TOLERANCE_SECONDS = 300;

	public static function compute( string $key, int $timestamp, string $body ): string {
		return hash_hmac( 'sha256', $timestamp . '.' . $body, $key );
	}

	public static function header( string $key, string $body, ?int $timestamp = null ): string {
		$timestamp = null === $timestamp ? time() : $timestamp;

		return 't=' . $timestamp . ',v1=' . self::compute( $key, $timestamp, $body );
	}

	public static function verify( string $key, string $body, string $header, ?int $now = null ): bool {
		if ( '' === $key || '' === $header ) {
			return false;
		}

		$parsed = self::parse( $header );
		if ( null === $parsed ) {
			return false;
		}

		$now = null === $now ? time() : $now;
		if ( abs( $now - $parsed['t'] ) > self::TOLERANCE_SECONDS ) {
			return false;
		}

		return hash_equals( self::compute( $key, $parsed['t'], $body ), $parsed['v1'] );
	}

	private static function parse( string $header ): ?array {
		$timestamp = null;
		$signature = null;

		foreach ( explode( ',', $header ) as $part ) {
			$pair = explode( '=', trim( $part ), 2 );
			if ( 2 !== count( $pair ) ) {
				continue;
			}
			if ( 't' === $pair[0] && ctype_digit( $pair[1] ) ) {
				$timestamp = (int) $pair[1];
			} elseif ( 'v1' === $pair[0] && 1 === preg_match( '/^[0-9a-f]{64}$/', $pair[1] ) ) {
				$signature = $pair[1];
			}
		}

		if ( null === $timestamp || null === $signature ) {
			return null;
		}

		return array(
			't'  => $timestamp,
			'v1' => $signature,
		);
	}
}
