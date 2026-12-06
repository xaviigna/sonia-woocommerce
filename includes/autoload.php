<?php

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Soniapp\\WooCommerce\\';

		if ( 0 !== strncmp( $prefix, $class_name, strlen( $prefix ) ) ) {
			return;
		}

		$parts     = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$short     = array_pop( $parts );
		$file_name = 'class-' . strtolower( preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', $short ) ) . '.php';
		$directory = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$path      = SONIAPP_PATH . 'includes/' . $directory . $file_name;

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
);
