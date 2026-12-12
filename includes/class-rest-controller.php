<?php

namespace Soniapp\WooCommerce;

use Soniapp\WooCommerce\Sync\Queue;
use Soniapp\WooCommerce\Sync\Requests;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class RestController {

	const NAMESPACE_V1 = 'soniapp/v1';
	const PROTOCOL     = 1;

	public static function register(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/connect',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'connect' ),
				'permission_callback' => array( self::class, 'authorize_connect' ),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/event',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'event' ),
				'permission_callback' => array( self::class, 'authorize_event' ),
			)
		);
	}

	public static function connect_url(): string {
		return rest_url( self::NAMESPACE_V1 . '/connect' );
	}

	public static function authorize_connect( WP_REST_Request $request ) {
		$state = CredentialStore::active_state();
		if ( '' === $state ) {
			return self::deny( 'sonia_no_pending_connect', 403 );
		}

		if ( ! Signature::verify( $state, $request->get_body(), (string) $request->get_header( 'x_sonia_signature' ) ) ) {
			return self::deny( 'sonia_invalid_signature', 401 );
		}

		return true;
	}

	public static function authorize_event( WP_REST_Request $request ) {
		if ( ! CredentialStore::is_connected() ) {
			return self::deny( 'sonia_not_connected', 403 );
		}

		if ( ! hash_equals( CredentialStore::connection_id(), (string) $request->get_header( 'x_sonia_connection' ) ) ) {
			return self::deny( 'sonia_unknown_connection', 403 );
		}

		if ( ! Signature::verify( CredentialStore::secret(), $request->get_body(), (string) $request->get_header( 'x_sonia_signature' ) ) ) {
			return self::deny( 'sonia_invalid_signature', 401 );
		}

		Reachability::seen();

		return true;
	}

	public static function connect( WP_REST_Request $request ) {
		$payload       = self::decode( $request );
		$connection_id = isset( $payload['connection_id'] ) && is_string( $payload['connection_id'] ) ? $payload['connection_id'] : '';
		$secret        = isset( $payload['secret'] ) && is_string( $payload['secret'] ) ? $payload['secret'] : '';
		$api_url       = isset( $payload['api_url'] ) && is_string( $payload['api_url'] ) ? $payload['api_url'] : '';
		$team_name     = isset( $payload['team_name'] ) && is_string( $payload['team_name'] ) ? sanitize_text_field( $payload['team_name'] ) : '';
		$header_id     = (string) $request->get_header( 'x_sonia_connection' );

		if (
			! isset( $payload['type'], $payload['protocol'] )
			|| 'connect' !== $payload['type']
			|| self::PROTOCOL !== (int) $payload['protocol']
			|| 1 !== preg_match( '/^[A-Za-z0-9-]{8,64}$/', $connection_id )
			|| ( '' !== $header_id && ! hash_equals( $connection_id, $header_id ) )
			|| strlen( $secret ) < 32
			|| strlen( $secret ) > 512
			|| ! self::is_allowed_api_url( $api_url )
		) {
			return self::deny( 'sonia_invalid_payload', 400 );
		}

		CredentialStore::save_connection( $connection_id, $secret, $api_url, $team_name );
		CredentialStore::clear_state();

		return new WP_REST_Response(
			array(
				'ok'             => true,
				'site_name'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'currency'       => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
				'wc_version'     => defined( 'WC_VERSION' ) ? WC_VERSION : '',
				'wp_version'     => get_bloginfo( 'version' ),
				'plugin_version' => SONIAPP_VERSION,
			),
			200
		);
	}

	public static function event( WP_REST_Request $request ) {
		$payload = self::decode( $request );
		$type    = isset( $payload['type'] ) && is_string( $payload['type'] ) ? $payload['type'] : '';

		if ( 'ping' === $type ) {
			return new WP_REST_Response(
				array(
					'ok'             => true,
					'plugin_version' => SONIAPP_VERSION,
				),
				200
			);
		}

		if ( 'config.updated' === $type ) {
			if ( ! isset( $payload['config'] ) || ! is_array( $payload['config'] ) ) {
				return self::deny( 'sonia_invalid_payload', 400 );
			}
			Config::save( $payload['config'] );

			return new WP_REST_Response( array( 'ok' => true ), 200 );
		}

		if ( 'disconnect' === $type ) {
			CredentialStore::clear_connection();
			Queue::clear();

			return new WP_REST_Response( array( 'ok' => true ), 200 );
		}

		if ( Requests::handles( $type ) ) {
			return Requests::dispatch( $type, $payload );
		}

		return self::deny( 'sonia_unknown_event', 400 );
	}

	public static function is_allowed_api_url( string $url ): bool {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
			return false;
		}

		if ( 'https' === $parts['scheme'] ) {
			return true;
		}

		return defined( 'SONIAPP_APP_URL' ) && 'http' === $parts['scheme'] && in_array( $parts['host'], array( 'localhost', '127.0.0.1' ), true );
	}

	private static function decode( WP_REST_Request $request ): array {
		$data = json_decode( $request->get_body(), true );

		return is_array( $data ) ? $data : array();
	}

	private static function deny( string $code, int $status ): WP_Error {
		return new WP_Error( $code, $code, array( 'status' => $status ) );
	}
}
