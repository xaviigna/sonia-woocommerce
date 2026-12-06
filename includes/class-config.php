<?php

namespace Soniapp\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class Config {

	const MAX_AGE         = 12 * HOUR_IN_SECONDS;
	const DEFAULT_COLOR   = '#25D366';
	const MESSAGE_MAX_LEN = 500;

	public static function whatsapp(): array {
		$config = get_option( Options::CONFIG, array() );

		return self::sanitize_whatsapp( is_array( $config ) && isset( $config['whatsapp'] ) ? $config['whatsapp'] : array() );
	}

	public static function plan_active(): bool {
		$config = get_option( Options::CONFIG, array() );

		return self::sanitize_plan_active( is_array( $config ) ? $config : array() );
	}

	public static function save( $config ): void {
		$config   = is_array( $config ) ? $config : array();
		$whatsapp = isset( $config['whatsapp'] ) ? $config['whatsapp'] : array();

		update_option(
			Options::CONFIG,
			array(
				'plan'     => array( 'active' => self::sanitize_plan_active( $config ) ),
				'whatsapp' => self::sanitize_whatsapp( $whatsapp ),
			),
			true
		);
		update_option( Options::CONFIG_FETCHED_AT, time(), false );
	}

	public static function fetched_at(): int {
		return (int) get_option( Options::CONFIG_FETCHED_AT, 0 );
	}

	public static function refresh(): bool {
		$result = SoniappClient::get_config();

		if ( ! $result['ok'] || ! isset( $result['data']['config'] ) || ! is_array( $result['data']['config'] ) ) {
			return false;
		}

		self::save( $result['data']['config'] );

		return true;
	}

	public static function refresh_if_stale(): void {
		if ( CredentialStore::is_connected() && time() - self::fetched_at() > self::MAX_AGE ) {
			self::refresh();
		}
	}

	public static function sanitize_plan_active( array $config ): bool {
		if ( ! isset( $config['plan'] ) || ! is_array( $config['plan'] ) || ! array_key_exists( 'active', $config['plan'] ) ) {
			return true;
		}

		return (bool) $config['plan']['active'];
	}

	public static function sanitize_whatsapp( $raw ): array {
		$raw   = is_array( $raw ) ? $raw : array();
		$phone = isset( $raw['phone'] ) && is_scalar( $raw['phone'] ) ? preg_replace( '/\D+/', '', (string) $raw['phone'] ) : '';
		$color = isset( $raw['color'] ) && is_string( $raw['color'] ) ? sanitize_hex_color( $raw['color'] ) : '';
		$text  = isset( $raw['message'] ) && is_string( $raw['message'] ) ? sanitize_textarea_field( $raw['message'] ) : '';

		return array(
			'enabled'       => ! empty( $raw['enabled'] ),
			'phone'         => '' === $phone ? null : substr( $phone, 0, 20 ),
			'position'      => isset( $raw['position'] ) && 'left' === $raw['position'] ? 'left' : 'right',
			'color'         => $color ? $color : self::DEFAULT_COLOR,
			'message'       => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::MESSAGE_MAX_LEN ) : substr( $text, 0, self::MESSAGE_MAX_LEN ),
			'show_product'  => ! empty( $raw['show_product'] ),
			'show_thankyou' => ! empty( $raw['show_thankyou'] ),
		);
	}
}
