<?php

namespace Sonia\WooCommerce;

defined( 'ABSPATH' ) || exit;

final class ChatButton {

	const HANDLE = 'sonia-wc-chat-button';

	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_footer', array( self::class, 'render' ) );
	}

	public static function settings(): ?array {
		if ( ! CredentialStore::is_connected() ) {
			return null;
		}

		$whatsapp = Config::whatsapp();

		return $whatsapp['enabled'] && null !== $whatsapp['phone'] ? $whatsapp : null;
	}

	public static function enqueue(): void {
		if ( null === self::settings() ) {
			return;
		}

		wp_register_style( self::HANDLE, false, array(), SONIA_WC_VERSION );
		wp_enqueue_style( self::HANDLE );
		wp_add_inline_style( self::HANDLE, self::css() );
	}

	public static function render(): void {
		$whatsapp = self::settings();
		if ( null === $whatsapp ) {
			return;
		}

		$url  = 'https://wa.me/' . rawurlencode( $whatsapp['phone'] );
		$text = self::message( $whatsapp );
		if ( '' !== $text ) {
			$url .= '?text=' . rawurlencode( $text );
		}

		printf(
			'<a class="sonia-wc-chat sonia-wc-chat--%1$s" style="--sonia-wc-chat-color:%2$s" href="%3$s" target="_blank" rel="noopener noreferrer" aria-label="%4$s">%5$s</a>',
			esc_attr( $whatsapp['position'] ),
			esc_attr( $whatsapp['color'] ),
			esc_url( $url ),
			esc_attr__( 'Chat with us on WhatsApp', 'sonia-for-woocommerce' ),
			wp_kses( self::icon(), self::allowed_svg() )
		);
	}

	private static function message( array $whatsapp ): string {
		if ( $whatsapp['show_product'] && function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				return sprintf( __( 'Hi, I am interested in %s', 'sonia-for-woocommerce' ), wp_strip_all_tags( $product->get_name() ) );
			}
		}

		if ( $whatsapp['show_thankyou'] ) {
			$order = self::thank_you_order();
			if ( $order ) {
				// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				return sprintf( __( 'Hi, I am writing about my order #%s', 'sonia-for-woocommerce' ), $order->get_order_number() );
			}
		}

		return $whatsapp['message'];
	}

	private static function thank_you_order() {
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
			return null;
		}

		global $wp;
		$order_id = isset( $wp->query_vars['order-received'] ) ? absint( $wp->query_vars['order-received'] ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $order || '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}

		return $order;
	}

	private static function icon(): string {
		return '<svg aria-hidden="true" focusable="false" width="30" height="30" viewBox="0 0 24 24"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.88-.79-1.48-1.76-1.66-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.3 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.18-1.41-.08-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.47 9.47 0 0 1-4.83-1.32l-.35-.21-3.6.94.97-3.5-.23-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.22 4.25-9.47 9.48-9.47 2.53 0 4.9.99 6.7 2.78a9.4 9.4 0 0 1 2.77 6.7c0 5.23-4.25 9.47-9.45 9.47zm8.05-17.52A11.32 11.32 0 0 0 12.05.66C5.78.66.67 5.77.67 12.04c0 2 .52 3.96 1.52 5.69L.57 23.6l6.02-1.58a11.35 11.35 0 0 0 5.45 1.39h.01c6.27 0 11.38-5.11 11.38-11.38 0-3.04-1.18-5.9-3.33-8.05z"/></svg>';
	}

	private static function allowed_svg(): array {
		return array(
			'svg'  => array(
				'aria-hidden' => true,
				'focusable'   => true,
				'width'       => true,
				'height'      => true,
				'viewbox'     => true,
			),
			'path' => array(
				'fill' => true,
				'd'    => true,
			),
		);
	}

	private static function css(): string {
		return '.sonia-wc-chat{position:fixed;z-index:99990;bottom:calc(20px + env(safe-area-inset-bottom,0px));display:flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:50%;background:var(--sonia-wc-chat-color,#25D366);color:#fff;box-shadow:0 6px 20px rgba(0,0,0,.18);text-decoration:none;transition:transform .15s ease,box-shadow .15s ease}'
			. '.sonia-wc-chat--right{right:calc(20px + env(safe-area-inset-right,0px))}'
			. '.sonia-wc-chat--left{left:calc(20px + env(safe-area-inset-left,0px))}'
			. '.sonia-wc-chat:hover{transform:scale(1.06);box-shadow:0 8px 24px rgba(0,0,0,.22);color:#fff}'
			. '.sonia-wc-chat:focus-visible{outline:3px solid #4F46E5;outline-offset:3px}'
			. '.sonia-wc-chat svg{display:block;width:30px;height:30px}'
			. '@media (prefers-reduced-motion:reduce){.sonia-wc-chat{transition:none}.sonia-wc-chat:hover{transform:none}}'
			. '@media print{.sonia-wc-chat{display:none!important}}';
	}
}
