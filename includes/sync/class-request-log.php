<?php

namespace Soniapp\WooCommerce\Sync;

use Soniapp\WooCommerce\Options;

defined( 'ABSPATH' ) || exit;

final class RequestLog {

	const LIMIT    = 500;
	const TTL      = 7 * DAY_IN_SECONDS;
	const LOCK_TTL = 2 * MINUTE_IN_SECONDS;

	public static function find( string $request_id ): ?array {
		$log = self::entries();

		return isset( $log[ $request_id ] ) ? $log[ $request_id ]['reply'] : null;
	}

	public static function remember( string $request_id, array $reply ): void {
		$log                = self::entries();
		$log[ $request_id ] = array(
			'reply' => $reply,
			'at'    => time(),
		);

		uasort(
			$log,
			static function ( $a, $b ) {
				return $b['at'] <=> $a['at'];
			}
		);

		update_option( Options::REQUEST_LOG, array_slice( $log, 0, self::LIMIT, true ), false );
	}

	public static function lock( string $request_id ): bool {
		$key = self::lock_key( $request_id );

		if ( add_option( $key, time(), '', false ) ) {
			return true;
		}

		if ( (int) get_option( $key, 0 ) < time() - self::LOCK_TTL ) {
			update_option( $key, time(), false );
			return true;
		}

		return false;
	}

	public static function unlock( string $request_id ): void {
		delete_option( self::lock_key( $request_id ) );
	}

	private static function lock_key( string $request_id ): string {
		return 'soniapp_lock_' . md5( $request_id );
	}

	private static function entries(): array {
		$log = get_option( Options::REQUEST_LOG, array() );
		if ( ! is_array( $log ) ) {
			return array();
		}

		$cutoff = time() - self::TTL;

		return array_filter(
			$log,
			static function ( $entry ) use ( $cutoff ) {
				return is_array( $entry ) && isset( $entry['at'], $entry['reply'] ) && $entry['at'] >= $cutoff;
			}
		);
	}
}
