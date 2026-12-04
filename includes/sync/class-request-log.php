<?php

namespace Sonia\WooCommerce\Sync;

use Sonia\WooCommerce\Options;

defined( 'ABSPATH' ) || exit;

final class RequestLog {

	const LIMIT = 500;
	const TTL   = 7 * DAY_IN_SECONDS;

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
