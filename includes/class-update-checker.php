<?php

namespace Sonia\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class UpdateChecker {

	const REPO        = 'xaviigna/sonia-woocommerce';
	const ASSET       = 'sonia-for-woocommerce.zip';
	const RELEASE_TTL = 6 * HOUR_IN_SECONDS;
	const FAILURE_TTL = 30 * MINUTE_IN_SECONDS;
	const WPORG_TTL   = DAY_IN_SECONDS;
	const WPORG_INFO  = 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&slug=';

	public function register(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_details' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'flush' ) );
	}

	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) || $this->is_hosted_on_wporg() ) {
			return $transient;
		}

		$release = $this->latest_release();
		if ( null === $release ) {
			return $transient;
		}

		$item = (object) array(
			'id'           => 'github.com/' . self::REPO,
			'slug'         => SONIA_WC_SLUG,
			'plugin'       => SONIA_WC_BASENAME,
			'new_version'  => $release['version'],
			'package'      => $release['package'],
			'url'          => 'https://github.com/' . self::REPO,
			'requires'     => '6.0',
			'requires_php' => '7.4',
		);

		if ( version_compare( $release['version'], SONIA_WC_VERSION, '>' ) ) {
			$transient->response[ SONIA_WC_BASENAME ] = $item;
		} else {
			$transient->no_update[ SONIA_WC_BASENAME ] = $item;
		}

		return $transient;
	}

	public function plugin_details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) || SONIA_WC_SLUG !== $args->slug || $this->is_hosted_on_wporg() ) {
			return $result;
		}

		$release = $this->latest_release();
		if ( null === $release ) {
			return $result;
		}

		return (object) array(
			'name'          => 'Sonia for WooCommerce',
			'slug'          => SONIA_WC_SLUG,
			'version'       => $release['version'],
			'author'        => '<a href="https://soniapp.com">Sonia</a>',
			'homepage'      => 'https://soniapp.com',
			'download_link' => $release['package'],
			'requires'      => '6.0',
			'requires_php'  => '7.4',
			'sections'      => array(
				'changelog' => $release['changelog'],
			),
		);
	}

	public function flush(): void {
		delete_transient( Options::RELEASE_TRANSIENT );
	}

	public function is_hosted_on_wporg(): bool {
		$cached = get_transient( Options::WPORG_TRANSIENT );
		if ( false !== $cached ) {
			return 'yes' === $cached;
		}

		$response = wp_remote_get( self::WPORG_INFO . SONIA_WC_SLUG, array( 'timeout' => 10 ) );
		if ( is_wp_error( $response ) ) {
			set_transient( Options::WPORG_TRANSIENT, 'no', self::FAILURE_TTL );
			return false;
		}

		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		$listed = 200 === (int) wp_remote_retrieve_response_code( $response ) && is_array( $body ) && isset( $body['slug'] ) && SONIA_WC_SLUG === $body['slug'];

		set_transient( Options::WPORG_TRANSIENT, $listed ? 'yes' : 'no', self::WPORG_TTL );

		return $listed;
	}

	private function latest_release(): ?array {
		$cached = get_transient( Options::RELEASE_TRANSIENT );
		if ( false !== $cached ) {
			return is_array( $cached ) ? $cached : null;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'sonia-for-woocommerce',
				),
			)
		);

		$body    = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		$package = is_array( $body ) ? $this->asset_url( $body ) : '';
		$version = is_array( $body ) && isset( $body['tag_name'] ) && is_string( $body['tag_name'] ) ? ltrim( $body['tag_name'], 'vV' ) : '';

		if ( '' === $package || 1 !== preg_match( '/^\d+(\.\d+){0,3}$/', $version ) ) {
			set_transient( Options::RELEASE_TRANSIENT, 'none', self::FAILURE_TTL );
			return null;
		}

		$release = array(
			'version'   => $version,
			'package'   => $package,
			'changelog' => isset( $body['body'] ) && is_string( $body['body'] ) ? wp_kses_post( wpautop( esc_html( $body['body'] ) ) ) : '',
		);

		set_transient( Options::RELEASE_TRANSIENT, $release, self::RELEASE_TTL );

		return $release;
	}

	private function asset_url( array $release ): string {
		if ( empty( $release['assets'] ) || ! is_array( $release['assets'] ) ) {
			return '';
		}

		foreach ( $release['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET === $asset['name'] && 0 === strpos( $asset['browser_download_url'], 'https://github.com/' . self::REPO . '/releases/download/' ) ) {
				return $asset['browser_download_url'];
			}
		}

		return '';
	}
}
