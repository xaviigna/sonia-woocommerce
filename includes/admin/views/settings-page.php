<?php

use Sonia\WooCommerce\Admin\Actions;
use Sonia\WooCommerce\Svg;

defined( 'ABSPATH' ) || exit;

$sonia_wc_whatsapp = $view['whatsapp'];
$sonia_wc_button   = $view['plan_active'] && $sonia_wc_whatsapp['enabled'] && null !== $sonia_wc_whatsapp['phone'];
$sonia_wc_benefits = array(
	array( 'message', __( 'WhatsApp button', 'sonia-for-woocommerce' ), __( 'Your customers write to you from any product; chats land in your Sonia inbox.', 'sonia-for-woocommerce' ), false ),
	array( 'package', __( 'Orders and stock in sync', 'sonia-for-woocommerce' ), __( 'See your store orders and products inside Sonia.', 'sonia-for-woocommerce' ), false ),
	array( 'truck', __( 'Automatic shipping labels', 'sonia-for-woocommerce' ), __( 'Create the courier label from the order, without copying data.', 'sonia-for-woocommerce' ), false ),
);
?>
<div class="wrap sonia-wc">
	<div class="sonia-wc__column">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Sonia', 'sonia-for-woocommerce' ); ?></h1>

		<header class="sonia-wc__header">
			<img class="sonia-wc__logo" src="<?php echo esc_url( $view['sonia_icon'] ); ?>" width="40" height="40" alt="">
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
			<section
				class="sonia-wc__card sonia-wc__connect"
				data-sonia-connect
				data-popup-url="<?php echo esc_url( Actions::popup_url() ); ?>"
				data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
				data-status-action="<?php echo esc_attr( Actions::STATUS ); ?>"
				data-status-nonce="<?php echo esc_attr( wp_create_nonce( Actions::STATUS ) ); ?>"
				data-app-origin="<?php echo esc_attr( $view['app_origin'] ); ?>"
				data-waiting-text="<?php esc_attr_e( 'Finish connecting in the Sonia window…', 'sonia-for-woocommerce' ); ?>"
				data-connected-text="<?php esc_attr_e( 'Connected ✓', 'sonia-for-woocommerce' ); ?>"
			>
				<div class="sonia-wc__pair">
					<img class="sonia-wc__tile" src="<?php echo esc_url( $view['sonia_icon'] ); ?>" width="64" height="64" alt="<?php esc_attr_e( 'Sonia', 'sonia-for-woocommerce' ); ?>">
					<span class="sonia-wc__chip">
						<span class="sonia-wc__chip-idle"><?php Svg::render( 'arrows', 14 ); ?></span>
						<span class="sonia-wc__chip-done"><?php Svg::render( 'check', 14, 2.5 ); ?></span>
					</span>
					<img class="sonia-wc__tile" src="<?php echo esc_url( $view['woo_icon'] ); ?>" width="64" height="64" alt="WooCommerce">
				</div>

				<div class="sonia-wc__heading">
					<h2 class="sonia-wc__title"><?php esc_html_e( 'Connect your store to Sonia', 'sonia-for-woocommerce' ); ?></h2>
					<p class="sonia-wc__subtitle"><?php esc_html_e( 'Link this store to your Sonia team. A Sonia window opens, you pick your team and confirm, and this page updates on its own.', 'sonia-for-woocommerce' ); ?></p>
				</div>

				<ul class="sonia-wc__benefits">
					<?php foreach ( $sonia_wc_benefits as $sonia_wc_benefit ) : ?>
						<li class="sonia-wc__benefit">
							<span class="sonia-wc__benefit-icon"><?php Svg::render( $sonia_wc_benefit[0], 18 ); ?></span>
							<span class="sonia-wc__benefit-body">
								<span class="sonia-wc__benefit-label">
									<?php echo esc_html( $sonia_wc_benefit[1] ); ?>
									<?php if ( $sonia_wc_benefit[3] ) : ?>
										<span class="sonia-wc__pill"><?php esc_html_e( 'Soon', 'sonia-for-woocommerce' ); ?></span>
									<?php endif; ?>
								</span>
								<span class="sonia-wc__benefit-text"><?php echo esc_html( $sonia_wc_benefit[2] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="sonia-wc__cta">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sonia-wc__connect-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::CONNECT ); ?>">
						<?php wp_nonce_field( Actions::CONNECT ); ?>
						<button type="submit" class="sonia-wc__button sonia-wc__button--primary sonia-wc__button--block" data-sonia-connect-button><?php esc_html_e( 'Connect to Sonia', 'sonia-for-woocommerce' ); ?></button>
					</form>
					<p class="sonia-wc__live" data-sonia-connect-status role="status" aria-live="polite"></p>
					<p class="sonia-wc__hint"><?php Svg::render( 'lock', 13 ); ?><?php esc_html_e( 'You confirm in Sonia. Nothing is shared until you do.', 'sonia-for-woocommerce' ); ?></p>
				</div>
			</section>

			<p class="sonia-wc__footer">
				<?php esc_html_e( 'Don\'t have an account?', 'sonia-for-woocommerce' ); ?>
				<a href="https://soniapp.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create one free at soniapp.com', 'sonia-for-woocommerce' ); ?></a>
			</p>
		<?php else : ?>
			<section class="sonia-wc__card">
				<div class="sonia-wc__pair">
					<img class="sonia-wc__tile" src="<?php echo esc_url( $view['sonia_icon'] ); ?>" width="64" height="64" alt="<?php esc_attr_e( 'Sonia', 'sonia-for-woocommerce' ); ?>">
					<span class="sonia-wc__chip sonia-wc__chip--done"><?php Svg::render( 'check', 14, 2.5 ); ?></span>
					<img class="sonia-wc__tile" src="<?php echo esc_url( $view['woo_icon'] ); ?>" width="64" height="64" alt="WooCommerce">
				</div>

				<div class="sonia-wc__heading">
					<h2 class="sonia-wc__title">
						<?php
						echo esc_html(
							'' !== $view['team_name']
								// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
								? sprintf( __( 'Connected to %s', 'sonia-for-woocommerce' ), $view['team_name'] )
								: __( 'Connected to Sonia', 'sonia-for-woocommerce' )
						);
						?>
					</h2>
					<p class="sonia-wc__subtitle"><?php esc_html_e( 'Chats and settings now flow between your store and Sonia.', 'sonia-for-woocommerce' ); ?></p>
				</div>

				<dl class="sonia-wc__rows">
					<div class="sonia-wc__rows-item">
						<dt><?php esc_html_e( 'Store', 'sonia-for-woocommerce' ); ?></dt>
						<dd><?php echo esc_html( '' !== $view['site_host'] ? $view['site_host'] : $view['site'] ); ?></dd>
					</div>
					<div class="sonia-wc__rows-item">
						<dt><?php esc_html_e( 'WhatsApp button', 'sonia-for-woocommerce' ); ?></dt>
						<dd>
							<?php if ( ! $view['plan_active'] ) : ?>
								<span class="sonia-wc__pill"><?php esc_html_e( 'Inactive — needs a plan', 'sonia-for-woocommerce' ); ?></span>
							<?php elseif ( $sonia_wc_button ) : ?>
								<span class="sonia-wc__pill sonia-wc__pill--success"><?php esc_html_e( 'Active', 'sonia-for-woocommerce' ); ?></span>
							<?php else : ?>
								<span class="sonia-wc__pill"><?php esc_html_e( 'Inactive', 'sonia-for-woocommerce' ); ?></span>
							<?php endif; ?>
						</dd>
					</div>
					<div class="sonia-wc__rows-item">
						<dt><?php esc_html_e( 'Orders and stock in sync', 'sonia-for-woocommerce' ); ?></dt>
						<dd>
							<?php if ( $view['plan_active'] ) : ?>
								<span class="sonia-wc__pill sonia-wc__pill--success"><?php esc_html_e( 'Active', 'sonia-for-woocommerce' ); ?></span>
							<?php else : ?>
								<span class="sonia-wc__pill"><?php esc_html_e( 'Inactive — needs a plan', 'sonia-for-woocommerce' ); ?></span>
							<?php endif; ?>
						</dd>
					</div>
					<div class="sonia-wc__rows-item">
						<dt><?php esc_html_e( 'Automatic shipping labels', 'sonia-for-woocommerce' ); ?></dt>
						<dd><a href="<?php echo esc_url( $view['manage_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Set up in Sonia', 'sonia-for-woocommerce' ); ?></a></dd>
					</div>
					<?php if ( $view['connected_at'] ) : ?>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Connected since', 'sonia-for-woocommerce' ); ?></dt>
							<dd><?php echo esc_html( wp_date( get_option( 'date_format' ), $view['connected_at'] ) ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<div class="sonia-wc__actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::TEST ); ?>">
						<?php wp_nonce_field( Actions::TEST ); ?>
						<button type="submit" class="sonia-wc__button sonia-wc__button--secondary"><?php esc_html_e( 'Test connection', 'sonia-for-woocommerce' ); ?></button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-sonia-confirm="<?php esc_attr_e( 'Disconnect this store from Sonia?', 'sonia-for-woocommerce' ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::DISCONNECT ); ?>">
						<?php wp_nonce_field( Actions::DISCONNECT ); ?>
						<button type="submit" class="sonia-wc__button sonia-wc__button--danger"><?php esc_html_e( 'Disconnect', 'sonia-for-woocommerce' ); ?></button>
					</form>
				</div>
			</section>

			<?php if ( ! $view['plan_active'] ) : ?>
				<section class="sonia-wc__card sonia-wc__plan">
					<div class="sonia-wc__plan-body">
						<h3 class="sonia-wc__section-title"><?php esc_html_e( 'Activate a plan in Sonia', 'sonia-for-woocommerce' ); ?></h3>
						<p class="sonia-wc__plan-text"><?php esc_html_e( 'Your store is connected. The WhatsApp button, order and stock sync and shipping labels turn on with any plan.', 'sonia-for-woocommerce' ); ?></p>
					</div>
					<a class="sonia-wc__button sonia-wc__button--primary" href="<?php echo esc_url( $view['billing_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See plans', 'sonia-for-woocommerce' ); ?></a>
				</section>
			<?php endif; ?>

			<?php if ( $view['failed'] ) : ?>
				<section class="sonia-wc__card sonia-wc__card--compact">
					<div>
						<h3 class="sonia-wc__section-title"><?php esc_html_e( 'Updates that did not reach Sonia', 'sonia-for-woocommerce' ); ?></h3>
						<p class="sonia-wc__plan-text"><?php esc_html_e( 'Sonia rejected these updates or could not be reached after several tries.', 'sonia-for-woocommerce' ); ?></p>
					</div>
					<ul class="sonia-wc__failed">
						<?php foreach ( $view['failed'] as $sonia_wc_failed ) : ?>
							<?php
							$sonia_wc_job = $sonia_wc_failed['job'];
							$sonia_wc_ref = implode( ' ', array_filter( array_map( 'strval', (array) $sonia_wc_job['ref'] ) ) );
							?>
							<li class="sonia-wc__failed-item">
								<span class="sonia-wc__failed-body">
									<code><?php echo esc_html( $sonia_wc_job['type'] ); ?></code>
									<span class="sonia-wc__benefit-text">#<?php echo esc_html( $sonia_wc_ref ); ?> · <?php echo esc_html( $sonia_wc_failed['status'] ? 'HTTP ' . $sonia_wc_failed['status'] : __( 'No answer', 'sonia-for-woocommerce' ) ); ?> · <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $sonia_wc_failed['at'] ) ); ?></span>
								</span>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="<?php echo esc_attr( Actions::RETRY ); ?>">
									<input type="hidden" name="event_id" value="<?php echo esc_attr( $sonia_wc_job['event_id'] ); ?>">
									<?php wp_nonce_field( Actions::RETRY ); ?>
									<button type="submit" class="sonia-wc__button sonia-wc__button--secondary"><?php esc_html_e( 'Retry', 'sonia-for-woocommerce' ); ?></button>
								</form>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $sonia_wc_button ) : ?>
				<section class="sonia-wc__card sonia-wc__card--compact">
					<h3 class="sonia-wc__section-title"><?php esc_html_e( 'WhatsApp button', 'sonia-for-woocommerce' ); ?></h3>
					<dl class="sonia-wc__rows">
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Number', 'sonia-for-woocommerce' ); ?></dt>
							<dd>+<?php echo esc_html( $sonia_wc_whatsapp['phone'] ); ?></dd>
						</div>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Position', 'sonia-for-woocommerce' ); ?></dt>
							<dd><?php echo 'left' === $sonia_wc_whatsapp['position'] ? esc_html__( 'Bottom left', 'sonia-for-woocommerce' ) : esc_html__( 'Bottom right', 'sonia-for-woocommerce' ); ?></dd>
						</div>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Colour', 'sonia-for-woocommerce' ); ?></dt>
							<dd><span class="sonia-wc__swatch" style="background:<?php echo esc_attr( $sonia_wc_whatsapp['color'] ); ?>"></span><?php echo esc_html( $sonia_wc_whatsapp['color'] ); ?></dd>
						</div>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Greeting', 'sonia-for-woocommerce' ); ?></dt>
							<dd><?php echo esc_html( '' !== $sonia_wc_whatsapp['message'] ? $sonia_wc_whatsapp['message'] : '—' ); ?></dd>
						</div>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Product pages', 'sonia-for-woocommerce' ); ?></dt>
							<dd><?php echo $sonia_wc_whatsapp['show_product'] ? esc_html__( 'Mentions the product', 'sonia-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'sonia-for-woocommerce' ); ?></dd>
						</div>
						<div class="sonia-wc__rows-item">
							<dt><?php esc_html_e( 'Order received page', 'sonia-for-woocommerce' ); ?></dt>
							<dd><?php echo $sonia_wc_whatsapp['show_thankyou'] ? esc_html__( 'Mentions the order number', 'sonia-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'sonia-for-woocommerce' ); ?></dd>
						</div>
					</dl>
				</section>
			<?php endif; ?>

			<p class="sonia-wc__footer">
				<?php esc_html_e( 'Set up from Sonia.', 'sonia-for-woocommerce' ); ?>
				<a href="<?php echo esc_url( $view['manage_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Integrations in Sonia', 'sonia-for-woocommerce' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</div>
