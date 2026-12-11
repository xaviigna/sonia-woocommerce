<?php

namespace Soniapp\WooCommerce\Admin;

use Soniapp\WooCommerce\Config;
use Soniapp\WooCommerce\CredentialStore;
use Soniapp\WooCommerce\Reachability;
use Soniapp\WooCommerce\Sync\Queue;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	const CAPABILITY = 'manage_woocommerce';

	private static $hook_suffix = '';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . SONIAPP_BASENAME, array( self::class, 'action_links' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . SONIAPP_SLUG ) );
	}

	public static function add_menu(): void {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Sonia', 'soniapp-for-woocommerce' ),
			__( 'Sonia', 'soniapp-for-woocommerce' ),
			self::CAPABILITY,
			SONIAPP_SLUG,
			array( self::class, 'render' )
		);

		self::$hook_suffix = $hook ? $hook : '';
	}

	public static function enqueue( string $hook_suffix ): void {
		if ( '' === self::$hook_suffix || $hook_suffix !== self::$hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'soniapp-admin', SONIAPP_URL . 'assets/css/admin.css', array(), SONIAPP_VERSION );
		wp_enqueue_script( 'soniapp-admin', SONIAPP_URL . 'assets/js/admin.js', array(), SONIAPP_VERSION, true );
	}

	public static function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'soniapp-for-woocommerce' ) )
		);

		return $links;
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'soniapp-for-woocommerce' ), 403 );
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
			'billing_url'  => SONIAPP_APP . '/billing',
			'failed'       => Queue::failed(),
			'manage_url'   => SONIAPP_APP . '/integrations',
			'notice'       => self::notice(),
			'blocked'      => Reachability::looks_blocked() ? self::blocked_message() : '',
			'soniapp_icon'   => plugins_url( 'assets/images/sonia-icon.png', SONIAPP_FILE ),
			'woo_icon'     => plugins_url( 'assets/images/woocommerce.png', SONIAPP_FILE ),
		);

		require SONIAPP_PATH . 'includes/admin/views/settings-page.php';
	}

	private static function app_origin(): string {
		$parts = wp_parse_url( SONIAPP_APP );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	public static function blocked_message(): string {
		return sprintf(
			/* translators: %s: REST path of the plugin, e.g. /wp-json/soniapp/v1/ */
			__( 'Sonia has not been able to reach your store for a while, so orders and stock may be out of date. A security plugin, firewall or CDN is probably blocking %s. Allow that path, then click Test connection.', 'soniapp-for-woocommerce' ),
			Reachability::event_path()
		);
	}

	private static function notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['soniapp_notice'] ) ? sanitize_key( wp_unslash( $_GET['soniapp_notice'] ) ) : '';

		$notices = array(
			'test_ok'            => array( 'success', __( 'The connection with Sonia works.', 'soniapp-for-woocommerce' ) ),
			'test_failed'        => array( 'error', __( 'Sonia did not answer. Check that your store can reach soniapp.com and try again.', 'soniapp-for-woocommerce' ) ),
			'test_blocked'       => array(
				'error',
				sprintf(
					/* translators: %s: REST path of the plugin, e.g. /wp-json/soniapp/v1/ */
					__( 'Your store reached Sonia, but Sonia could not reach your store. A security plugin, firewall or CDN is blocking %s. Allow that path and test again.', 'soniapp-for-woocommerce' ),
					Reachability::event_path()
				),
			),
			'disconnected'       => array( 'success', __( 'Your store was disconnected from Sonia.', 'soniapp-for-woocommerce' ) ),
			'disconnected_local' => array( 'warning', __( 'Your store was disconnected here, but Sonia could not be reached. You can also remove the store from Integrations in Sonia.', 'soniapp-for-woocommerce' ) ),
			'not_connected'      => array( 'error', __( 'Your store is not connected to Sonia.', 'soniapp-for-woocommerce' ) ),
			'retry_queued'       => array( 'success', __( 'The event was queued again.', 'soniapp-for-woocommerce' ) ),
			'retry_failed'       => array( 'error', __( 'The event could not be queued again.', 'soniapp-for-woocommerce' ) ),
		);

		return isset( $notices[ $code ] ) ? $notices[ $code ] : null;
	}
}
