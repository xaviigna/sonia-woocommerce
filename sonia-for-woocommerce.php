<?php
/**
 * Plugin Name:          Sonia for WooCommerce
 * Plugin URI:           https://github.com/xaviigna/sonia-woocommerce
 * Description:          Connects your WooCommerce store to Sonia, the WhatsApp and Instagram inbox for online stores, and adds a WhatsApp chat button to your store.
 * Version:              0.2.1
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Sonia
 * Author URI:           https://soniapp.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          sonia-for-woocommerce
 * Domain Path:          /languages
 * WC requires at least: 7.0
 * WC tested up to:      11.3
 */

defined( 'ABSPATH' ) || exit;

define( 'SONIA_WC_VERSION', '0.2.1' );
define( 'SONIA_WC_FILE', __FILE__ );
define( 'SONIA_WC_PATH', plugin_dir_path( __FILE__ ) );
define( 'SONIA_WC_URL', plugin_dir_url( __FILE__ ) );
define( 'SONIA_WC_BASENAME', plugin_basename( __FILE__ ) );
define( 'SONIA_WC_SLUG', 'sonia-for-woocommerce' );
define( 'SONIA_WC_APP', untrailingslashit( defined( 'SONIA_WC_APP_URL' ) ? SONIA_WC_APP_URL : 'https://app.soniapp.com' ) );

require_once SONIA_WC_PATH . 'includes/autoload.php';

if ( file_exists( SONIA_WC_PATH . 'includes/class-update-checker.php' ) ) {
	require_once SONIA_WC_PATH . 'includes/class-update-checker.php';
}

register_activation_hook( __FILE__, array( 'Sonia\WooCommerce\Lifecycle', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Sonia\WooCommerce\Lifecycle', 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SONIA_WC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SONIA_WC_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'Sonia\WooCommerce\Plugin', 'boot' ) );
