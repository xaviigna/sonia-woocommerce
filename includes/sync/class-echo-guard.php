<?php

namespace Soniapp\WooCommerce\Sync;

defined( 'ABSPATH' ) || exit;

final class EchoGuard {

	private static $depth = 0;

	public static function active(): bool {
		return self::$depth > 0;
	}

	public static function run( callable $callback ) {
		++self::$depth;

		try {
			return $callback();
		} finally {
			--self::$depth;
		}
	}
}
