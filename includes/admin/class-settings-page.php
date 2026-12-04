<?php

namespace Sonia\WooCommerce\Admin;

use Sonia\WooCommerce\Config;
use Sonia\WooCommerce\CredentialStore;
use Sonia\WooCommerce\Sync\Queue;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	const CAPABILITY = 'manage_woocommerce';

	private static $hook_suffix = '';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . SONIA_WC_BASENAME, array( self::class, 'action_links' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . SONIA_WC_SLUG ) );
	}

	public static function add_menu(): void {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Sonia', 'sonia-for-woocommerce' ),
			__( 'Sonia', 'sonia-for-woocommerce' ),
			self::CAPABILITY,
			SONIA_WC_SLUG,
			array( self::class, 'render' )
		);

		self::$hook_suffix = $hook ? $hook : '';
	}

	public static function enqueue( string $hook_suffix ): void {
		if ( '' === self::$hook_suffix || $hook_suffix !== self::$hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'sonia-wc-admin', SONIA_WC_URL . 'assets/css/admin.css', array(), SONIA_WC_VERSION );
		wp_enqueue_script( 'sonia-wc-admin', SONIA_WC_URL . 'assets/js/admin.js', array(), SONIA_WC_VERSION, true );
	}

	public static function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'sonia-for-woocommerce' ) )
		);

		return $links;
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'sonia-for-woocommerce' ), 403 );
		}

		Config::refresh_if_stale();

		$view = array(
			'connected'    => CredentialStore::is_connected(),
			'team_name'    => CredentialStore::team_name(),
			'connected_at' => CredentialStore::connected_at(),
			'site'         => home_url(),
			'site_host'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'app_origin'   => self::app_origin(),
			'whatsapp'     => Config::whatsapp(),
			'plan_active'  => Config::plan_active(),
			'billing_url'  => SONIA_WC_APP . '/billing',
			'failed'       => Queue::failed(),
			'manage_url'   => SONIA_WC_APP . '/integrations',
			'notice'       => self::notice(),
			'sonia_icon'   => plugins_url( 'assets/images/sonia-icon.png', SONIA_WC_FILE ),
			'woo_icon'     => plugins_url( 'assets/images/woocommerce.png', SONIA_WC_FILE ),
		);

		require SONIA_WC_PATH . 'includes/admin/views/settings-page.php';
	}

	private static function app_origin(): string {
		$parts = wp_parse_url( SONIA_WC_APP );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	private static function notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['sonia_notice'] ) ? sanitize_key( wp_unslash( $_GET['sonia_notice'] ) ) : '';

		$notices = array(
			'test_ok'            => array( 'success', __( 'The connection with Sonia works.', 'sonia-for-woocommerce' ) ),
			'test_failed'        => array( 'error', __( 'Sonia did not answer. Check that your store can reach soniapp.com and try again.', 'sonia-for-woocommerce' ) ),
			'disconnected'       => array( 'success', __( 'Your store was disconnected from Sonia.', 'sonia-for-woocommerce' ) ),
			'disconnected_local' => array( 'warning', __( 'Your store was disconnected here, but Sonia could not be reached. You can also remove the store from Integrations in Sonia.', 'sonia-for-woocommerce' ) ),
			'not_connected'      => array( 'error', __( 'Your store is not connected to Sonia.', 'sonia-for-woocommerce' ) ),
			'retry_queued'       => array( 'success', __( 'The event was queued again.', 'sonia-for-woocommerce' ) ),
			'retry_failed'       => array( 'error', __( 'The event could not be queued again.', 'sonia-for-woocommerce' ) ),
		);

		return isset( $notices[ $code ] ) ? $notices[ $code ] : null;
	}
}
