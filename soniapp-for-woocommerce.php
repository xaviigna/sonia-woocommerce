<?php
/**
 * Plugin Name:          Soniapp for WooCommerce
 * Description:          Connects your WooCommerce store to Soniapp, the WhatsApp and Instagram inbox for online stores, and adds a WhatsApp chat button to your store.
 * Version:              0.4.1
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Soniapp
 * Author URI:           https://soniapp.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          soniapp-for-woocommerce
 * Domain Path:          /languages
 * WC requires at least: 7.0
 * WC tested up to:      11.3
 */

defined( 'ABSPATH' ) || exit;

define( 'SONIAPP_VERSION', '0.4.1' );
define( 'SONIAPP_FILE', __FILE__ );
define( 'SONIAPP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SONIAPP_URL', plugin_dir_url( __FILE__ ) );
define( 'SONIAPP_BASENAME', plugin_basename( __FILE__ ) );
define( 'SONIAPP_SLUG', 'soniapp-for-woocommerce' );
define( 'SONIAPP_APP', untrailingslashit( defined( 'SONIAPP_APP_URL' ) ? SONIAPP_APP_URL : 'https://app.soniapp.com' ) );

require_once SONIAPP_PATH . 'includes/autoload.php';

if ( file_exists( SONIAPP_PATH . 'includes/class-update-checker.php' ) ) {
	require_once SONIAPP_PATH . 'includes/class-update-checker.php';
}

register_activation_hook( __FILE__, array( 'Soniapp\WooCommerce\Lifecycle', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Soniapp\WooCommerce\Lifecycle', 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SONIAPP_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SONIAPP_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'Soniapp\WooCommerce\Plugin', 'boot' ) );
