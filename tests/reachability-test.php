<?php

namespace Soniapp\WooCommerce {
	final class RestController {
		const NAMESPACE_V1 = 'soniapp/v1';
	}
}

namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'MINUTE_IN_SECONDS', 60 );
	define( 'DAY_IN_SECONDS', 86400 );

	class WP_Error {
	}

	function is_wp_error( $thing ): bool {
		return $thing instanceof WP_Error;
	}

	require dirname( __DIR__ ) . '/includes/class-reachability.php';

	$failures = 0;

	function soniapp_assert( bool $condition, string $label ): void {
		global $failures;
		echo ( $condition ? 'PASS ' : 'FAIL ' ) . $label . PHP_EOL;
		if ( ! $condition ) {
			$failures++;
		}
	}

	function soniapp_route( string $route ): void {
		$GLOBALS['wp'] = (object) array( 'query_vars' => array( 'rest_route' => $route ) );
	}

	$blocked = new WP_Error();

	soniapp_route( '/soniapp/v1/event' );
	soniapp_assert( null === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'blocked event route is let through' );
	soniapp_assert( true === Soniapp\WooCommerce\Reachability::let_signed_routes_through( true ), 'authenticated result is kept' );

	soniapp_route( '/soniapp/v1/connect' );
	soniapp_assert( null === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'blocked connect route is let through' );

	soniapp_route( 'soniapp/v1/event' );
	soniapp_assert( null === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'route without leading slash is matched' );

	soniapp_route( '/wp/v2/users' );
	soniapp_assert( $blocked === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'other routes stay blocked' );

	soniapp_route( '/soniappx/v1/event' );
	soniapp_assert( $blocked === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'look-alike namespace stays blocked' );

	unset( $GLOBALS['wp'] );
	soniapp_assert( $blocked === Soniapp\WooCommerce\Reachability::let_signed_routes_through( $blocked ), 'non-REST request stays blocked' );

	$routes = Soniapp\WooCommerce\Reachability::allow_route_in_aios( array( 'wp/v2' ) );
	soniapp_assert( in_array( 'soniapp', $routes, true ) && in_array( '/soniapp', $routes, true ) && in_array( 'wp/v2', $routes, true ), 'AIOS allowlist keeps existing routes and adds soniapp' );

	exit( $failures > 0 ? 1 : 0 );
}
