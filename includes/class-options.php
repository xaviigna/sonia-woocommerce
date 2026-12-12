<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Options {

	const CONNECTION_ID     = 'soniapp_connection_id';
	const SECRET            = 'soniapp_secret';
	const API_URL           = 'soniapp_api_url';
	const TEAM_NAME         = 'soniapp_team_name';
	const CONNECTED_AT      = 'soniapp_connected_at';
	const CONNECT_STATE     = 'soniapp_connect_state';
	const CONNECT_EXPIRES   = 'soniapp_connect_state_expires';
	const CONFIG            = 'soniapp_config';
	const CONFIG_FETCHED_AT = 'soniapp_config_fetched_at';
	const WPORG_TRANSIENT   = 'soniapp_wporg_listed';
	const RELEASE_TRANSIENT = 'soniapp_latest_release';
	const FAILED_EVENTS     = 'soniapp_failed_events';
	const REQUEST_LOG       = 'soniapp_request_log';
	const LAST_SEEN         = 'soniapp_last_seen_at';
	const CRON_HOOK         = 'soniapp_daily_config_refresh';
	const SEND_HOOK         = 'soniapp_send_event';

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
			self::FAILED_EVENTS,
			self::REQUEST_LOG,
			self::LAST_SEEN,
		);
	}

	public static function delete_all(): void {
		foreach ( self::all() as $option ) {
			delete_option( $option );
		}
		delete_transient( self::WPORG_TRANSIENT );
		delete_transient( self::RELEASE_TRANSIENT );
		wp_clear_scheduled_hook( self::CRON_HOOK );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::SEND_HOOK );
		}
	}
}
