<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class SoniappClient {

	const ENDPOINT = '/api/webhooks/woocommerce';
	const TIMEOUT      = 10;
	const PING_TIMEOUT = 25;

	public static function ping(): array {
		return self::post( array( 'type' => 'ping' ), self::PING_TIMEOUT );
	}

	public static function get_config(): array {
		return self::send( 'config.get' );
	}

	public static function disconnect(): array {
		return self::send( 'disconnect' );
	}

	public static function send_event( array $event ): array {
		return self::post( $event );
	}

	private static function send( string $type ): array {
		return self::post( array( 'type' => $type ) );
	}

	private static function post( array $payload, int $timeout = self::TIMEOUT ): array {
		if ( ! CredentialStore::is_connected() ) {
			return self::result( false, 0, null );
		}

		$body = wp_json_encode( $payload );
		if ( false === $body ) {
			return self::result( false, 0, null );
		}

		$response = wp_remote_post(
			CredentialStore::api_url() . self::ENDPOINT,
			array(
				'timeout'     => $timeout,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'       => 'application/json',
					'Accept'             => 'application/json',
					'User-Agent'         => 'SoniaForWooCommerce/' . SONIAPP_VERSION,
					'X-Sonia-Connection' => CredentialStore::connection_id(),
					'X-Sonia-Signature'  => Signature::header( CredentialStore::secret(), $body ),
				),
				'body'        => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return self::result( false, 0, null );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );

		return self::result( $status >= 200 && $status < 300 && is_array( $data ), $status, is_array( $data ) ? $data : null );
	}

	private static function result( bool $ok, int $status, ?array $data ): array {
		return array(
			'ok'     => $ok,
			'status' => $status,
			'data'   => $data,
		);
	}
}
