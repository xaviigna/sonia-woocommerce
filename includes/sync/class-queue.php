<?php

namespace Sonia\WooCommerce\Sync;

use Sonia\WooCommerce\Config;
use Sonia\WooCommerce\CredentialStore;
use Sonia\WooCommerce\Options;
use Sonia\WooCommerce\SoniaClient;
use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Queue {

	const HOOK         = Options::SEND_HOOK;
	const GROUP        = 'sonia';
	const RETRY_DELAYS = array( MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, 30 * MINUTE_IN_SECONDS, 2 * HOUR_IN_SECONDS, 12 * HOUR_IN_SECONDS );
	const FAILED_LIMIT = 50;
	const TYPES        = array( 'product.upsert', 'product.delete', 'stock.update', 'order.upsert', 'order.delete' );

	public static function register(): void {
		add_action( self::HOOK, array( self::class, 'send' ), 10, 1 );
	}

	public static function enabled(): bool {
		return function_exists( 'as_enqueue_async_action' ) && CredentialStore::is_connected() && Config::plan_active();
	}

	public static function push( string $type, array $ref ): void {
		if ( ! self::enabled() ) {
			return;
		}

		self::schedule(
			array(
				'event_id'    => wp_generate_uuid4(),
				'occurred_at' => Payloads::now(),
				'type'        => $type,
				'ref'         => $ref,
				'attempt'     => 0,
			),
			0
		);
	}

	public static function send( $job ): void {
		if ( ! self::valid( $job ) || ! CredentialStore::is_connected() || ! Config::plan_active() ) {
			return;
		}

		$event = self::build( $job );
		if ( null === $event ) {
			return;
		}

		$status = SoniaClient::send_event( $event )['status'];

		if ( $status >= 200 && $status < 300 ) {
			return;
		}

		if ( $status >= 400 && $status < 500 ) {
			self::fail( $job, $status );
			return;
		}

		$attempt = (int) $job['attempt'];
		if ( $attempt < count( self::RETRY_DELAYS ) ) {
			$job['attempt'] = $attempt + 1;
			self::schedule( $job, self::RETRY_DELAYS[ $attempt ] );
			return;
		}

		self::fail( $job, $status );
	}

	public static function build( array $job ): ?array {
		$ref  = $job['ref'];
		$body = null;

		switch ( $job['type'] ) {
			case 'product.upsert':
				$product = wc_get_product( (int) $ref['product_id'] );
				$body    = Payloads::is_mirrored( $product ) ? array( 'product' => Payloads::product( $product ) ) : null;
				break;
			case 'product.delete':
				$body = array( 'product_id' => (int) $ref['product_id'] );
				break;
			case 'stock.update':
				$product = wc_get_product( $ref['variation_id'] ? (int) $ref['variation_id'] : (int) $ref['product_id'] );
				$body    = $product ? Payloads::stock_update( $product ) : null;
				break;
			case 'order.upsert':
				$order = wc_get_order( (int) $ref['order_id'] );
				$body  = $order instanceof WC_Order && ! in_array( $order->get_status(), Emitter::SKIPPED_ORDER_STATUSES, true ) ? array( 'order' => Payloads::order( $order ) ) : null;
				break;
			case 'order.delete':
				$body = array( 'order_id' => (int) $ref['order_id'] );
				break;
		}

		if ( null === $body ) {
			return null;
		}

		return array_merge(
			array(
				'event_id'    => $job['event_id'],
				'occurred_at' => $job['occurred_at'],
				'type'        => $job['type'],
			),
			$body
		);
	}

	public static function failed(): array {
		$failed = get_option( Options::FAILED_EVENTS, array() );

		return is_array( $failed ) ? $failed : array();
	}

	public static function retry( string $event_id ): bool {
		$failed = self::failed();

		foreach ( $failed as $index => $entry ) {
			if ( isset( $entry['job']['event_id'] ) && $entry['job']['event_id'] === $event_id ) {
				unset( $failed[ $index ] );
				update_option( Options::FAILED_EVENTS, array_values( $failed ), false );

				if ( ! self::enabled() ) {
					return false;
				}

				$job            = $entry['job'];
				$job['attempt'] = 0;
				self::schedule( $job, 0 );

				return true;
			}
		}

		return false;
	}

	public static function clear(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK, array(), self::GROUP );
		}
	}

	private static function schedule( array $job, int $delay ): void {
		if ( $delay > 0 ) {
			as_schedule_single_action( time() + $delay, self::HOOK, array( $job ), self::GROUP );
			return;
		}

		as_enqueue_async_action( self::HOOK, array( $job ), self::GROUP );
	}

	private static function fail( array $job, int $status ): void {
		$failed = array_values(
			array_filter(
				self::failed(),
				static function ( $entry ) use ( $job ) {
					return ! isset( $entry['job']['event_id'] ) || $entry['job']['event_id'] !== $job['event_id'];
				}
			)
		);

		array_unshift(
			$failed,
			array(
				'job'    => $job,
				'status' => $status,
				'at'     => time(),
			)
		);

		update_option( Options::FAILED_EVENTS, array_slice( $failed, 0, self::FAILED_LIMIT ), false );
	}

	private static function valid( $job ): bool {
		return is_array( $job )
			&& isset( $job['event_id'], $job['occurred_at'], $job['type'], $job['ref'], $job['attempt'] )
			&& is_string( $job['event_id'] )
			&& in_array( $job['type'], self::TYPES, true )
			&& is_array( $job['ref'] );
	}
}
