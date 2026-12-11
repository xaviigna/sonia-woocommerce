<?php

use Soniapp\WooCommerce\Admin\Actions;
use Soniapp\WooCommerce\Svg;

defined( 'ABSPATH' ) || exit;

$soniapp_whatsapp = $view['whatsapp'];
$soniapp_button   = $soniapp_whatsapp['enabled'] && null !== $soniapp_whatsapp['phone'];
$soniapp_benefits = array(
	array( 'message', __( 'WhatsApp button', 'soniapp-for-woocommerce' ), __( 'Your customers write to you from any product; chats land in your Sonia inbox.', 'soniapp-for-woocommerce' ), false ),
	array( 'package', __( 'Orders and stock in sync', 'soniapp-for-woocommerce' ), __( 'See your store orders and products inside Sonia.', 'soniapp-for-woocommerce' ), false ),
	array( 'truck', __( 'Automatic shipping labels', 'soniapp-for-woocommerce' ), __( 'Create the courier label from the order, without copying data.', 'soniapp-for-woocommerce' ), false ),
);
?>
<div class="wrap soniapp">
	<div class="soniapp__column">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Sonia', 'soniapp-for-woocommerce' ); ?></h1>

		<header class="soniapp__header">
			<img class="soniapp__logo" src="<?php echo esc_url( $view['soniapp_icon'] ); ?>" width="40" height="40" alt="">
			<div>
				<p class="soniapp__brand"><?php esc_html_e( 'Sonia', 'soniapp-for-woocommerce' ); ?></p>
				<p class="soniapp__tagline"><?php esc_html_e( 'Answer your customers on WhatsApp and Instagram, with your store at hand.', 'soniapp-for-woocommerce' ); ?></p>
			</div>
		</header>

		<?php if ( $view['notice'] ) : ?>
			<div class="soniapp__notice soniapp__notice--<?php echo esc_attr( $view['notice'][0] ); ?>" role="status">
				<?php echo esc_html( $view['notice'][1] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $view['blocked'] ) : ?>
			<div class="soniapp__notice soniapp__notice--warning" role="status">
				<?php echo esc_html( $view['blocked'] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $view['connected'] ) : ?>
			<section
				class="soniapp__card soniapp__connect"
				data-sonia-connect
				data-popup-url="<?php echo esc_url( Actions::popup_url() ); ?>"
				data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
				data-status-action="<?php echo esc_attr( Actions::STATUS ); ?>"
				data-status-nonce="<?php echo esc_attr( wp_create_nonce( Actions::STATUS ) ); ?>"
				data-app-origin="<?php echo esc_attr( $view['app_origin'] ); ?>"
				data-waiting-text="<?php esc_attr_e( 'Finish connecting in the Sonia window…', 'soniapp-for-woocommerce' ); ?>"
				data-connected-text="<?php esc_attr_e( 'Connected ✓', 'soniapp-for-woocommerce' ); ?>"
			>
				<div class="soniapp__pair">
					<img class="soniapp__tile" src="<?php echo esc_url( $view['soniapp_icon'] ); ?>" width="64" height="64" alt="<?php esc_attr_e( 'Sonia', 'soniapp-for-woocommerce' ); ?>">
					<span class="soniapp__chip">
						<span class="soniapp__chip-idle"><?php Svg::render( 'arrows', 14 ); ?></span>
						<span class="soniapp__chip-done"><?php Svg::render( 'check', 14, 2.5 ); ?></span>
					</span>
					<img class="soniapp__tile" src="<?php echo esc_url( $view['woo_icon'] ); ?>" width="64" height="64" alt="WooCommerce">
				</div>

				<div class="soniapp__heading">
					<h2 class="soniapp__title"><?php esc_html_e( 'Connect your store to Sonia', 'soniapp-for-woocommerce' ); ?></h2>
					<p class="soniapp__subtitle"><?php esc_html_e( 'Link this store to your Sonia team. A Sonia window opens, you pick your team and confirm, and this page updates on its own.', 'soniapp-for-woocommerce' ); ?></p>
				</div>

				<ul class="soniapp__benefits">
					<?php foreach ( $soniapp_benefits as $soniapp_benefit ) : ?>
						<li class="soniapp__benefit">
							<span class="soniapp__benefit-icon"><?php Svg::render( $soniapp_benefit[0], 18 ); ?></span>
							<span class="soniapp__benefit-body">
								<span class="soniapp__benefit-label">
									<?php echo esc_html( $soniapp_benefit[1] ); ?>
									<?php if ( $soniapp_benefit[3] ) : ?>
										<span class="soniapp__pill"><?php esc_html_e( 'Soon', 'soniapp-for-woocommerce' ); ?></span>
									<?php endif; ?>
								</span>
								<span class="soniapp__benefit-text"><?php echo esc_html( $soniapp_benefit[2] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="soniapp__cta">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="soniapp__connect-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::CONNECT ); ?>">
						<?php wp_nonce_field( Actions::CONNECT ); ?>
						<button type="submit" class="soniapp__button soniapp__button--primary soniapp__button--block" data-sonia-connect-button><?php esc_html_e( 'Connect to Sonia', 'soniapp-for-woocommerce' ); ?></button>
					</form>
					<p class="soniapp__live" data-sonia-connect-status role="status" aria-live="polite"></p>
					<p class="soniapp__hint"><?php Svg::render( 'lock', 13 ); ?><?php esc_html_e( 'You confirm in Sonia. Nothing is shared until you do.', 'soniapp-for-woocommerce' ); ?></p>
				</div>
			</section>

			<p class="soniapp__footer">
				<?php esc_html_e( 'Don\'t have an account?', 'soniapp-for-woocommerce' ); ?>
				<a href="https://soniapp.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create one free at soniapp.com', 'soniapp-for-woocommerce' ); ?></a>
			</p>
		<?php else : ?>
			<section class="soniapp__card">
				<div class="soniapp__pair">
					<img class="soniapp__tile" src="<?php echo esc_url( $view['soniapp_icon'] ); ?>" width="64" height="64" alt="<?php esc_attr_e( 'Sonia', 'soniapp-for-woocommerce' ); ?>">
					<span class="soniapp__chip soniapp__chip--done"><?php Svg::render( 'check', 14, 2.5 ); ?></span>
					<img class="soniapp__tile" src="<?php echo esc_url( $view['woo_icon'] ); ?>" width="64" height="64" alt="WooCommerce">
				</div>

				<div class="soniapp__heading">
					<h2 class="soniapp__title">
						<?php
						echo esc_html(
							'' !== $view['team_name']
								// phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
								? sprintf( __( 'Connected to %s', 'soniapp-for-woocommerce' ), $view['team_name'] )
								: __( 'Connected to Sonia', 'soniapp-for-woocommerce' )
						);
						?>
					</h2>
					<p class="soniapp__subtitle"><?php esc_html_e( 'Chats and settings now flow between your store and Sonia.', 'soniapp-for-woocommerce' ); ?></p>
				</div>

				<dl class="soniapp__rows">
					<div class="soniapp__rows-item">
						<dt><?php esc_html_e( 'Store', 'soniapp-for-woocommerce' ); ?></dt>
						<dd><?php echo esc_html( '' !== $view['site_host'] ? $view['site_host'] : $view['site'] ); ?></dd>
					</div>
					<div class="soniapp__rows-item">
						<dt><?php esc_html_e( 'WhatsApp button', 'soniapp-for-woocommerce' ); ?></dt>
						<dd>
							<?php if ( $soniapp_button ) : ?>
								<span class="soniapp__pill soniapp__pill--success"><?php esc_html_e( 'Active', 'soniapp-for-woocommerce' ); ?></span>
							<?php else : ?>
								<span class="soniapp__pill"><?php esc_html_e( 'Inactive', 'soniapp-for-woocommerce' ); ?></span>
							<?php endif; ?>
						</dd>
					</div>
					<div class="soniapp__rows-item">
						<dt><?php esc_html_e( 'Orders and stock in sync', 'soniapp-for-woocommerce' ); ?></dt>
						<dd><span class="soniapp__pill soniapp__pill--success"><?php esc_html_e( 'Active', 'soniapp-for-woocommerce' ); ?></span></dd>
					</div>
					<div class="soniapp__rows-item">
						<dt><?php esc_html_e( 'Automatic shipping labels', 'soniapp-for-woocommerce' ); ?></dt>
						<dd><a href="<?php echo esc_url( $view['manage_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Set up in Sonia', 'soniapp-for-woocommerce' ); ?></a></dd>
					</div>
					<?php if ( $view['connected_at'] ) : ?>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Connected since', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><?php echo esc_html( wp_date( get_option( 'date_format' ), $view['connected_at'] ) ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<div class="soniapp__actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::TEST ); ?>">
						<?php wp_nonce_field( Actions::TEST ); ?>
						<button type="submit" class="soniapp__button soniapp__button--secondary"><?php esc_html_e( 'Test connection', 'soniapp-for-woocommerce' ); ?></button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-sonia-confirm="<?php esc_attr_e( 'Disconnect this store from Sonia?', 'soniapp-for-woocommerce' ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( Actions::DISCONNECT ); ?>">
						<?php wp_nonce_field( Actions::DISCONNECT ); ?>
						<button type="submit" class="soniapp__button soniapp__button--danger"><?php esc_html_e( 'Disconnect', 'soniapp-for-woocommerce' ); ?></button>
					</form>
				</div>
			</section>

			<?php if ( ! $view['plan_active'] ) : ?>
				<section class="soniapp__card soniapp__plan">
					<p class="soniapp__plan-text"><?php esc_html_e( 'Your Sonia account has no active plan. Store features run on Sonia\'s service and turn on with any plan.', 'soniapp-for-woocommerce' ); ?></p>
					<a class="soniapp__button soniapp__button--primary" href="<?php echo esc_url( $view['billing_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See plans', 'soniapp-for-woocommerce' ); ?></a>
				</section>
			<?php endif; ?>

			<?php if ( $view['failed'] ) : ?>
				<section class="soniapp__card soniapp__card--compact">
					<div>
						<h3 class="soniapp__section-title"><?php esc_html_e( 'Updates that did not reach Sonia', 'soniapp-for-woocommerce' ); ?></h3>
						<p class="soniapp__plan-text"><?php esc_html_e( 'Sonia rejected these updates or could not be reached after several tries.', 'soniapp-for-woocommerce' ); ?></p>
					</div>
					<ul class="soniapp__failed">
						<?php foreach ( $view['failed'] as $soniapp_failed ) : ?>
							<?php
							$soniapp_job = $soniapp_failed['job'];
							$soniapp_ref = implode( ' ', array_filter( array_map( 'strval', (array) $soniapp_job['ref'] ) ) );
							?>
							<li class="soniapp__failed-item">
								<span class="soniapp__failed-body">
									<code><?php echo esc_html( $soniapp_job['type'] ); ?></code>
									<span class="soniapp__benefit-text">#<?php echo esc_html( $soniapp_ref ); ?> · <?php echo esc_html( $soniapp_failed['status'] ? 'HTTP ' . $soniapp_failed['status'] : __( 'No answer', 'soniapp-for-woocommerce' ) ); ?> · <?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $soniapp_failed['at'] ) ); ?></span>
								</span>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="<?php echo esc_attr( Actions::RETRY ); ?>">
									<input type="hidden" name="event_id" value="<?php echo esc_attr( $soniapp_job['event_id'] ); ?>">
									<?php wp_nonce_field( Actions::RETRY ); ?>
									<button type="submit" class="soniapp__button soniapp__button--secondary"><?php esc_html_e( 'Retry', 'soniapp-for-woocommerce' ); ?></button>
								</form>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $soniapp_button ) : ?>
				<section class="soniapp__card soniapp__card--compact">
					<h3 class="soniapp__section-title"><?php esc_html_e( 'WhatsApp button', 'soniapp-for-woocommerce' ); ?></h3>
					<dl class="soniapp__rows">
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Number', 'soniapp-for-woocommerce' ); ?></dt>
							<dd>+<?php echo esc_html( $soniapp_whatsapp['phone'] ); ?></dd>
						</div>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Position', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><?php echo 'left' === $soniapp_whatsapp['position'] ? esc_html__( 'Bottom left', 'soniapp-for-woocommerce' ) : esc_html__( 'Bottom right', 'soniapp-for-woocommerce' ); ?></dd>
						</div>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Colour', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><span class="soniapp__swatch" style="background:<?php echo esc_attr( $soniapp_whatsapp['color'] ); ?>"></span><?php echo esc_html( $soniapp_whatsapp['color'] ); ?></dd>
						</div>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Greeting', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><?php echo esc_html( '' !== $soniapp_whatsapp['message'] ? $soniapp_whatsapp['message'] : '—' ); ?></dd>
						</div>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Product pages', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><?php echo $soniapp_whatsapp['show_product'] ? esc_html__( 'Mentions the product', 'soniapp-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'soniapp-for-woocommerce' ); ?></dd>
						</div>
						<div class="soniapp__rows-item">
							<dt><?php esc_html_e( 'Order received page', 'soniapp-for-woocommerce' ); ?></dt>
							<dd><?php echo $soniapp_whatsapp['show_thankyou'] ? esc_html__( 'Mentions the order number', 'soniapp-for-woocommerce' ) : esc_html__( 'Uses the greeting', 'soniapp-for-woocommerce' ); ?></dd>
						</div>
					</dl>
				</section>
			<?php endif; ?>

			<p class="soniapp__footer">
				<?php esc_html_e( 'Set up from Sonia.', 'soniapp-for-woocommerce' ); ?>
				<a href="<?php echo esc_url( $view['manage_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Integrations in Sonia', 'soniapp-for-woocommerce' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</div>
