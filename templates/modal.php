<?php
/**
 * Plan-picker modal template.
 *
 * Override by copying to: your-theme/wp-stripe-plans-kit/modal.php
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpspk-modal" id="wpspk-modal" aria-hidden="true">
	<div class="wpspk-modal__backdrop" data-wpspk-close></div>
	<div class="wpspk-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="wpspk-modal-title">
		<button type="button" class="wpspk-modal__close" data-wpspk-close aria-label="<?php esc_attr_e( 'Close', 'wp-stripe-plans-kit' ); ?>">&times;</button>
		<div class="wpspk-modal__head">
			<h2 class="wpspk-modal__title" id="wpspk-modal-title">
				<?php echo esc_html( apply_filters( 'wpspk_modal_title', __( 'Choose your plan', 'wp-stripe-plans-kit' ) ) ); ?>
			</h2>
			<p class="wpspk-modal__sub">
				<?php echo esc_html( apply_filters( 'wpspk_modal_subtitle', __( 'Upgrade any time. Cancel any time.', 'wp-stripe-plans-kit' ) ) ); ?>
			</p>
		</div>
		<div class="wpspk-plans">
			<?php WPSPK_Modal::render_cards(); ?>
		</div>
		<div class="wpspk-modal__error" role="alert" aria-live="assertive"></div>
	</div>
</div>
