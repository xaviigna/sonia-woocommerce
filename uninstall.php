<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'SONIAPP_PATH' ) ) {
	define( 'SONIAPP_PATH', plugin_dir_path( __FILE__ ) );
}

require_once SONIAPP_PATH . 'includes/class-options.php';

Soniapp\WooCommerce\Options::delete_all();
