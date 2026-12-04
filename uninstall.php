<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'SONIA_WC_PATH' ) ) {
	define( 'SONIA_WC_PATH', plugin_dir_path( __FILE__ ) );
}

require_once SONIA_WC_PATH . 'includes/class-options.php';

Sonia\WooCommerce\Options::delete_all();
