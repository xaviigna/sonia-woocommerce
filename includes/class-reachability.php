<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Reachability {

	const SEEN_EVERY  = 5 * MINUTE_IN_SECONDS;
	const STALE_AFTER = 2 * DAY_IN_SECONDS;
	const GRACE       = DAY_IN_SECONDS;

	public static function register(): void {
		add_filter( 'rest_authentication_errors', array( self::class, 'let_signed_routes_through' ), PHP_INT_MAX );
		add_filter( 'aios_whitelisted_rest_routes', array( self::class, 'allow_route_in_aios' ) );
	}

	public static function is_own_route(): bool {
		$route = isset( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';

		return 0 === strpos( '/' . ltrim( $route, '/' ), '/' . RestController::NAMESPACE_V1 . '/' );
	}

	public static function let_signed_routes_through( $result ) {
		if ( is_wp_error( $result ) && self::is_own_route() ) {
			return null;
		}

		return $result;
	}

	public static function allow_route_in_aios( $routes ): array {
		$routes = is_array( $routes ) ? $routes : array();
		foreach ( array( 'soniapp', '/soniapp' ) as $namespace ) {
			if ( ! in_array( $namespace, $routes, true ) ) {
				$routes[] = $namespace;
			}
		}

		return $routes;
	}

	public static function seen(): void {
		if ( time() - self::last_seen() > self::SEEN_EVERY ) {
			update_option( Options::LAST_SEEN, time(), false );
		}
	}

	public static function last_seen(): int {
		return (int) get_option( Options::LAST_SEEN, 0 );
	}

	public static function looks_blocked(): bool {
		if ( ! CredentialStore::is_connected() || ! Config::plan_active() ) {
			return false;
		}

		$since = max( self::last_seen(), CredentialStore::connected_at() );

		return time() - CredentialStore::connected_at() > self::GRACE && time() - $since > self::STALE_AFTER;
	}

	public static function event_path(): string {
		return rest_url( RestController::NAMESPACE_V1 . '/' );
	}
}
