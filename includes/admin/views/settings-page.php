<?php

use Sonia\WooCommerce\Admin\Actions;

defined( 'ABSPATH' ) || exit;

$sonia_wc_whatsapp = $view['whatsapp'];
$sonia_wc_button   = $sonia_wc_whatsapp['enabled'] && null !== $sonia_wc_whatsapp['phone'];
?>
<div class="wrap sonia-wc">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Sonia', 'sonia-for-woocommerce' ); ?></h1>

	<header class="sonia-wc__header">
		<span class="sonia-wc__mark" aria-hidden="true">S</span>
		<div>
			<p class="sonia-wc__brand"><?php esc_html_e( 'Sonia', 'sonia-for-woocommerce' ); ?></p>
			<p class="sonia-wc__tagline"><?php esc_html_e( 'Answer your customers on WhatsApp and Instagram, with your store at hand.', 'sonia-for-woocommerce' ); ?></p>
		</div>
	</header>

	<?php if ( $view['notice'] ) : ?>
		<div class="sonia-wc__notice sonia-wc__notice--<?php echo esc_attr( $view['notice'][0] ); ?>" role="status">
			<?php echo esc_html( $view['notice'][1] ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! $view['connected'] ) : ?>
		<section class="sonia-wc__card">
			<h2 class="sonia-wc__title"><?php esc_html_e( 'Connect your store', 'sonia-for-woocommerce' ); ?></h2>
			<p class="sonia-wc__text"><?php esc_html_e( 'Link this store to your Sonia team. You will sign in to Sonia and confirm the connection; then you come back here.', 'sonia-for-woocommerce' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( Actions::CONNECT ); ?>">
				<?php wp_nonce_field( Actions::CONNECT ); ?>
				<button type="submit" class="sonia-wc__button sonia-wc__button--primary"><?php esc_html_e( 'Connect to Sonia', 'sonia-for-woocommerce' ); ?></button>
			</form>
			<p class="sonia-wc__fineprint">
				<?php esc_html_e( 'Do not have an account yet?', 'sonia-for-woocommerce' ); ?>
				<a href="https://soniapp.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create one at soniapp.com', 'sonia-for-woocommerce' ); ?></a>
			</p>
		</section>
	<?php else : ?>
		<section class="sonia-wc__card">
			<div class="sonia-wc__row">
				<h2 class="sonia-wc__title"><?php esc_html_e( 'Connection', 'sonia-for-woocommerce' ); ?></h2>
				<span class="sonia-wc__badge sonia-wc__badge--on"><?php esc_html_e( 'Connected', 'sonia-for-woocommerce' ); ?></span>
			</div>
			<dl class="sonia-wc__list">
				<dt><?php esc_html_e( 'Sonia team', 'sonia-for-woocommerce' ); ?></dt>
				<dd><?php echo esc_html( '' !== $view['team_name'] ? $view['team_name'] : '—' ); ?></dd>
				<dt><?php esc_html_e( 'Store', 'sonia-for-woocommerce' ); ?></dt>
				<dd><?php echo esc_html( $view['site'] ); ?></dd>
				<?php if ( $view['connected_at'] ) : ?>
					<dt><?php esc_html_e( 'Connected on', 'sonia-for-woocommerce' ); ?></dt>
					<dd><?php echo esc_html( wp_date( get_option( 'date_format' ), $view['connected_at'] ) ); ?></dd>
				<?php endif; ?>
			</dl>
			<div class="sonia-wc__actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( Actions::TEST ); ?>">
					<?php wp_nonce_field( Actions::TEST ); ?>
					<button type="submit" class="sonia-wc__button sonia-wc__button--primary"><?php esc_html_e( 'Test connection', 'sonia-for-woocommerce' ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('<?php echo esc_js( __( 'Disconnect this store from Sonia?', 'sonia-for-woocommerce' ) ); ?>');">
					<input type="hidden" name="action" value="<?php echo esc_attr( Actions::DISCONNECT ); ?>">
					<?php wp_nonce_field( Actions::DISCONNECT ); ?>
					<button type="submit" class="sonia-wc__button sonia-wc__button--ghost"><?php esc_html_e( 'Disconnect', 'sonia-for-woocommerce' ); ?></button>
				</form>
			</div>
		</section>

		<section class="sonia-wc__card">
			<div class="sonia-wc__row">
				<h2 class="sonia-wc__title"><?php esc_html_e( 'WhatsApp button', 'sonia-for-woocommerce' ); ?></h2>
				<?php if ( $sonia_wc_button ) : ?>
					<span class="sonia-wc__badge sonia-wc__badge--on"><?php esc_html_e( 'Active', 'sonia-for-woocommerce' ); ?></span>
				<?php else : ?>
					<span class="sonia-wc__badge"><?php esc_html_e( 'Off', 'sonia-for-woocommerce' ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $sonia_wc_button ) : ?>
				<dl class="sonia-wc__list">
					<dt><?php esc_html_e( 'Number', 'sonia-for-woocommerce' ); ?></dt>
					<dd>+<?php echo esc_html( $sonia_wc_whatsapp['phone'] ); ?></dd>
					<dt><?php esc_html_e( 'Position', 'sonia-for-woocommerce' ); ?></dt>
					<dd><?php echo 'left' === $sonia_wc_whatsapp['position'] ? esc_html__( 'Bottom left', 'sonia-for-woocommerce' ) : esc_html__( 'Bottom right', 'sonia-for-woocommerce' ); ?></dd>
					<dt><?php esc_html_e( 'Colour', 'sonia-for-woocommerce' ); ?></dt>
					<dd><span class="sonia-wc__swatch" style="background:<?php echo esc_attr( $sonia_wc_whatsapp['color'] ); ?>"></span><?php echo esc_html( $sonia_wc_whatsapp['color'] ); ?></dd>
					<dt><?php esc_html_e( 'Greeting', 'sonia-for-woocommerce' ); ?></dt>
					<dd><?php echo esc_html( '' !== $sonia_wc_whatsapp['message'] ? $sonia_wc_whatsapp['message'] : '—' ); ?></dd>
					<dt><?php esc_html_e( 'Product pages', 'sonia-for-woocommerce' ); ?></dt>
					<dd><?php echo $sonia_wc_whatsapp['show_product'] ? esc_html__( 'Mentions the product', 'sonia-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'sonia-for-woocommerce' ); ?></dd>
					<dt><?php esc_html_e( 'Order received page', 'sonia-for-woocommerce' ); ?></dt>
					<dd><?php echo $sonia_wc_whatsapp['show_thankyou'] ? esc_html__( 'Mentions the order number', 'sonia-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'sonia-for-woocommerce' ); ?></dd>
				</dl>
			<?php else : ?>
				<p class="sonia-wc__text"><?php esc_html_e( 'Show a WhatsApp chat button on your store so customers can write to you in one tap.', 'sonia-for-woocommerce' ); ?></p>
			<?php endif; ?>
			<p class="sonia-wc__fineprint">
				<?php esc_html_e( 'Set up from Sonia.', 'sonia-for-woocommerce' ); ?>
				<a href="<?php echo esc_url( $view['manage_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Integrations in Sonia', 'sonia-for-woocommerce' ); ?></a>
			</p>
		</section>
	<?php endif; ?>
</div>
