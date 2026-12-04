<?php

namespace Sonia\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Lifecycle {

	public static function activate(): void {
		self::schedule();

		if ( CredentialStore::is_connected() ) {
			Config::refresh();
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( Options::CRON_HOOK );
		Sync\Queue::clear();
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( Options::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Options::CRON_HOOK );
		}
	}

	public static function run_daily_refresh(): void {
		if ( CredentialStore::is_connected() ) {
			Config::refresh();
		}
	}
}
