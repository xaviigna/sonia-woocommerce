<?php

namespace Sonia\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Options {

	const CONNECTION_ID     = 'sonia_wc_connection_id';
	const SECRET            = 'sonia_wc_secret';
	const API_URL           = 'sonia_wc_api_url';
	const TEAM_NAME         = 'sonia_wc_team_name';
	const CONNECTED_AT      = 'sonia_wc_connected_at';
	const CONNECT_STATE     = 'sonia_wc_connect_state';
	const CONNECT_EXPIRES   = 'sonia_wc_connect_state_expires';
	const CONFIG            = 'sonia_wc_config';
	const CONFIG_FETCHED_AT = 'sonia_wc_config_fetched_at';
	const WPORG_TRANSIENT   = 'sonia_wc_wporg_listed';
	const RELEASE_TRANSIENT = 'sonia_wc_latest_release';
	const CRON_HOOK         = 'sonia_wc_daily_config_refresh';

	public static function all(): array {
		return array(
			self::CONNECTION_ID,
			self::SECRET,
			self::API_URL,
			self::TEAM_NAME,
			self::CONNECTED_AT,
			self::CONNECT_STATE,
			self::CONNECT_EXPIRES,
			self::CONFIG,
			self::CONFIG_FETCHED_AT,
		);
	}

	public static function delete_all(): void {
		foreach ( self::all() as $option ) {
			delete_option( $option );
		}
		delete_transient( self::WPORG_TRANSIENT );
		delete_transient( self::RELEASE_TRANSIENT );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}
}
