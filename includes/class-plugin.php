<?php

namespace Soniapp\WooCommerce;

use Soniapp\WooCommerce\Admin\Actions;
use Soniapp\WooCommerce\Admin\SettingsPage;
use Soniapp\WooCommerce\Checkout\BlockFields;
use Soniapp\WooCommerce\Checkout\SvCheckout;
use Soniapp\WooCommerce\Sync\Emitter;
use Soniapp\WooCommerce\Sync\Queue;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function allow_route_in_aios( $routes ): array {
		$routes = is_array( $routes ) ? $routes : array();
		foreach ( array( 'soniapp', '/soniapp' ) as $namespace ) {
			if ( ! in_array( $namespace, $routes, true ) ) {
				$routes[] = $namespace;
			}
		}
		return $routes;
	}

	public static function boot(): void {
		if ( class_exists( UpdateChecker::class, false ) ) {
			( new UpdateChecker() )->register();
		}

		add_action( 'init', array( self::class, 'load_translations' ) );
		add_filter( 'aios_whitelisted_rest_routes', array( self::class, 'allow_route_in_aios' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'missing_woocommerce_notice' ) );
			return;
		}

		add_action( 'init', array( Lifecycle::class, 'schedule' ) );
		add_action( Options::CRON_HOOK, array( Lifecycle::class, 'run_daily_refresh' ) );
		add_action( 'rest_api_init', array( RestController::class, 'register' ) );

		Queue::register();
		Emitter::register();
		Tracking::register();
		SvCheckout::register();
		BlockFields::register();

		if ( is_admin() ) {
			SettingsPage::register();
			Actions::register();
		} else {
			ChatButton::register();
		}
	}

	public static function load_translations(): void {
		$locale = determine_locale();

		if ( is_readable( WP_LANG_DIR . '/plugins/' . SONIAPP_SLUG . '-' . $locale . '.mo' ) ) {
			return;
		}

		$bundled = SONIAPP_PATH . 'languages/' . SONIAPP_SLUG . '-' . $locale . '.mo';
		if ( ! is_readable( $bundled ) && 0 === strpos( $locale, 'es_' ) ) {
			$bundled = SONIAPP_PATH . 'languages/' . SONIAPP_SLUG . '-es_ES.mo';
		}

		if ( is_readable( $bundled ) ) {
			load_textdomain( SONIAPP_SLUG, $bundled, $locale );
		}
	}

	public static function missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Soniapp for WooCommerce needs WooCommerce to be installed and active.', 'soniapp-for-woocommerce' )
		);
	}
}
