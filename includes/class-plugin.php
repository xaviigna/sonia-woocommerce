<?php

namespace Soniapp\WooCommerce;

use Soniapp\WooCommerce\Admin\Actions;
use Soniapp\WooCommerce\Admin\SettingsPage;
use Soniapp\WooCommerce\Checkout\BlockFields;
use Soniapp\WooCommerce\Checkout\SvCheckout;
use Soniapp\WooCommerce\Checkout\SvGeo;
use Soniapp\WooCommerce\Sync\Emitter;
use Soniapp\WooCommerce\Sync\Queue;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot(): void {
		if ( class_exists( UpdateChecker::class, false ) ) {
			( new UpdateChecker() )->register();
		}

		add_action( 'init', array( self::class, 'load_translations' ) );
		Reachability::register();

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
		add_action( 'woocommerce_process_shop_order_meta', array( SvGeo::class, 'sync_after_admin_edit' ), 60 );

		if ( is_admin() ) {
			SettingsPage::register();
			add_action( 'admin_notices', array( self::class, 'blocked_notice' ) );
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

	public static function blocked_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( SettingsPage::CAPABILITY ) || ! Reachability::looks_blocked() ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html( SettingsPage::blocked_message() ),
			esc_url( SettingsPage::url() ),
			esc_html__( 'Open Sonia settings', 'soniapp-for-woocommerce' )
		);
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
