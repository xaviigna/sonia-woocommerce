<?php

namespace Sonia\WooCommerce\Admin;

use Sonia\WooCommerce\CredentialStore;
use Sonia\WooCommerce\RestController;
use Sonia\WooCommerce\SoniaClient;

defined( 'ABSPATH' ) || exit;

final class Actions {

	const CONNECT    = 'sonia_wc_connect';
	const TEST       = 'sonia_wc_test';
	const DISCONNECT = 'sonia_wc_disconnect';

	public static function register(): void {
		add_action( 'admin_post_' . self::CONNECT, array( self::class, 'connect' ) );
		add_action( 'admin_post_' . self::TEST, array( self::class, 'test' ) );
		add_action( 'admin_post_' . self::DISCONNECT, array( self::class, 'disconnect' ) );
		add_filter( 'allowed_redirect_hosts', array( self::class, 'allow_sonia_host' ) );
	}

	public static function allow_sonia_host( array $hosts ): array {
		$host = wp_parse_url( SONIA_WC_APP, PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}

		return $hosts;
	}

	public static function connect(): void {
		self::guard( self::CONNECT );

		$query = array(
			'woocommerce_connect' => '1',
			'site'                => home_url(),
			'callback'            => RestController::connect_url(),
			'state'               => CredentialStore::create_state(),
			'return'              => SettingsPage::url(),
		);

		wp_safe_redirect( SONIA_WC_APP . '/integrations?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) );
		exit;
	}

	public static function test(): void {
		self::guard( self::TEST );

		if ( ! CredentialStore::is_connected() ) {
			self::back( 'not_connected' );
		}

		$result = SoniaClient::ping();
		$ok     = $result['ok'] && ! empty( $result['data']['ok'] );

		if ( $ok && isset( $result['data']['team_name'] ) && is_string( $result['data']['team_name'] ) && '' !== $result['data']['team_name'] ) {
			CredentialStore::save_team_name( sanitize_text_field( $result['data']['team_name'] ) );
		}

		self::back( $ok ? 'test_ok' : 'test_failed' );
	}

	public static function disconnect(): void {
		self::guard( self::DISCONNECT );

		$result = CredentialStore::is_connected() ? SoniaClient::disconnect() : array( 'ok' => true );
		CredentialStore::clear_connection();
		CredentialStore::clear_state();

		self::back( $result['ok'] ? 'disconnected' : 'disconnected_local' );
	}

	private static function guard( string $action ): void {
		if ( ! current_user_can( SettingsPage::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'sonia-for-woocommerce' ), 403 );
		}

		check_admin_referer( $action );
	}

	private static function back( string $notice ): void {
		wp_safe_redirect( SettingsPage::url( array( 'sonia_notice' => $notice ) ) );
		exit;
	}
}
