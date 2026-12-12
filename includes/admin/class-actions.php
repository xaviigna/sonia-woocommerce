<?php

namespace Soniapp\WooCommerce\Admin;

use Soniapp\WooCommerce\CredentialStore;
use Soniapp\WooCommerce\RestController;
use Soniapp\WooCommerce\SoniappClient;
use Soniapp\WooCommerce\Sync\Queue;

defined( 'ABSPATH' ) || exit;

final class Actions {

	const CONNECT    = 'soniapp_connect';
	const TEST       = 'soniapp_test';
	const DISCONNECT = 'soniapp_disconnect';
	const STATUS     = 'soniapp_status';
	const RETRY      = 'soniapp_retry_event';

	public static function register(): void {
		add_action( 'admin_post_' . self::CONNECT, array( self::class, 'connect' ) );
		add_action( 'admin_post_' . self::TEST, array( self::class, 'test' ) );
		add_action( 'admin_post_' . self::DISCONNECT, array( self::class, 'disconnect' ) );
		add_action( 'admin_post_' . self::RETRY, array( self::class, 'retry' ) );
		add_action( 'wp_ajax_' . self::STATUS, array( self::class, 'status' ) );
		add_filter( 'allowed_redirect_hosts', array( self::class, 'allow_sonia_host' ) );
	}

	public static function allow_sonia_host( array $hosts ): array {
		$host = wp_parse_url( SONIAPP_APP, PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}

		return $hosts;
	}

	public static function popup_url(): string {
		return add_query_arg(
			array(
				'action'   => self::CONNECT,
				'_wpnonce' => wp_create_nonce( self::CONNECT ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	public static function connect(): void {
		self::guard( self::CONNECT );

		$query = array(
			'site'     => home_url(),
			'callback' => RestController::connect_url(),
			'state'    => CredentialStore::create_state(),
			'return'   => SettingsPage::url(),
			'name'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);

		wp_safe_redirect( SONIAPP_APP . '/connect/woocommerce?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) );
		exit;
	}

	public static function status(): void {
		if ( ! current_user_can( SettingsPage::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		if ( false === check_ajax_referer( self::STATUS, 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}

		$connected = CredentialStore::is_connected();

		wp_send_json_success(
			array(
				'connected' => $connected,
				'team_name' => $connected ? CredentialStore::team_name() : '',
			)
		);
	}

	public static function test(): void {
		self::guard( self::TEST );

		if ( ! CredentialStore::is_connected() ) {
			self::back( 'not_connected' );
		}

		$result = SoniappClient::ping();
		$ok     = $result['ok'] && ! empty( $result['data']['ok'] );

		if ( $ok && isset( $result['data']['team_name'] ) && is_string( $result['data']['team_name'] ) && '' !== $result['data']['team_name'] ) {
			CredentialStore::save_team_name( sanitize_text_field( $result['data']['team_name'] ) );
		}

		if ( ! $ok ) {
			self::back( 'test_failed' );
		}

		if ( isset( $result['data']['store_reachable'] ) && false === $result['data']['store_reachable'] ) {
			self::back( 'test_blocked' );
		}

		self::back( 'test_ok' );
	}

	public static function retry(): void {
		self::guard( self::RETRY );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$event_id = isset( $_POST['event_id'] ) ? sanitize_text_field( wp_unslash( $_POST['event_id'] ) ) : '';

		self::back( '' !== $event_id && Queue::retry( $event_id ) ? 'retry_queued' : 'retry_failed' );
	}

	public static function disconnect(): void {
		self::guard( self::DISCONNECT );

		$result = CredentialStore::is_connected() ? SoniappClient::disconnect() : array( 'ok' => true );
		CredentialStore::clear_connection();
		CredentialStore::clear_state();
		Queue::clear();

		self::back( $result['ok'] ? 'disconnected' : 'disconnected_local' );
	}

	private static function guard( string $action ): void {
		if ( ! current_user_can( SettingsPage::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'soniapp-for-woocommerce' ), 403 );
		}

		check_admin_referer( $action );
	}

	private static function back( string $notice ): void {
		wp_safe_redirect( SettingsPage::url( array( 'soniapp_notice' => $notice ) ) );
		exit;
	}
}
