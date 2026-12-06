<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Lifecycle {

	const PREVIOUS_PLUGIN = 'sonia-for-woocommerce/sonia-for-woocommerce.php';
	const PREVIOUS_PREFIX = 'sonia_wc_';

	public static function activate(): void {
		self::take_over_previous_install();
		self::schedule();

		if ( CredentialStore::is_connected() ) {
			Config::refresh();
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( Options::CRON_HOOK );
		Sync\Queue::clear();
	}

	private static function take_over_previous_install(): void {
		if ( ! CredentialStore::is_connected() ) {
			$carried = array(
				Options::CONNECTION_ID     => 'connection_id',
				Options::SECRET            => 'secret',
				Options::API_URL           => 'api_url',
				Options::TEAM_NAME         => 'team_name',
				Options::CONNECTED_AT      => 'connected_at',
				Options::CONFIG            => 'config',
				Options::CONFIG_FETCHED_AT => 'config_fetched_at',
			);
			foreach ( $carried as $option => $previous ) {
				$value = get_option( self::PREVIOUS_PREFIX . $previous, null );
				if ( null !== $value ) {
					update_option( $option, $value, false );
				}
			}
		}

		wp_clear_scheduled_hook( self::PREVIOUS_PREFIX . 'daily_config_refresh' );

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( self::PREVIOUS_PLUGIN ) ) {
			deactivate_plugins( self::PREVIOUS_PLUGIN, true );
		}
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
