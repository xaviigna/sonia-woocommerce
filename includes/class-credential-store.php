<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class CredentialStore {

	const STATE_TTL = 15 * MINUTE_IN_SECONDS;

	public static function is_connected(): bool {
		return '' !== self::connection_id() && '' !== self::secret() && '' !== self::api_url();
	}

	public static function connection_id(): string {
		return (string) get_option( Options::CONNECTION_ID, '' );
	}

	public static function secret(): string {
		return (string) get_option( Options::SECRET, '' );
	}

	public static function api_url(): string {
		return (string) get_option( Options::API_URL, '' );
	}

	public static function team_name(): string {
		return (string) get_option( Options::TEAM_NAME, '' );
	}

	public static function connected_at(): int {
		return (int) get_option( Options::CONNECTED_AT, 0 );
	}

	public static function save_connection( string $connection_id, string $secret, string $api_url, string $team_name ): void {
		update_option( Options::CONNECTION_ID, $connection_id, false );
		update_option( Options::SECRET, $secret, false );
		update_option( Options::API_URL, untrailingslashit( $api_url ), false );
		update_option( Options::TEAM_NAME, $team_name, false );
		update_option( Options::CONNECTED_AT, time(), false );
		update_option( Options::CONFIG_FETCHED_AT, 0, false );
	}

	public static function save_team_name( string $team_name ): void {
		update_option( Options::TEAM_NAME, $team_name, false );
	}

	public static function clear_connection(): void {
		foreach ( array( Options::CONNECTION_ID, Options::SECRET, Options::API_URL, Options::TEAM_NAME, Options::CONNECTED_AT, Options::CONFIG, Options::CONFIG_FETCHED_AT ) as $option ) {
			delete_option( $option );
		}
	}

	public static function create_state(): string {
		$state = rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );

		update_option( Options::CONNECT_STATE, $state, false );
		update_option( Options::CONNECT_EXPIRES, time() + self::STATE_TTL, false );

		return $state;
	}

	public static function active_state(): string {
		$state   = (string) get_option( Options::CONNECT_STATE, '' );
		$expires = (int) get_option( Options::CONNECT_EXPIRES, 0 );

		if ( '' === $state || $expires < time() ) {
			return '';
		}

		return $state;
	}

	public static function clear_state(): void {
		delete_option( Options::CONNECT_STATE );
		delete_option( Options::CONNECT_EXPIRES );
	}
}
