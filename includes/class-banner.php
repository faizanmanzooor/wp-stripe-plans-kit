<?php
/**
 * Current-plan banner.
 *
 * The colored "You are on Pro" strip with an upgrade button, generalised from
 * SCGE's dashboard banner. Colors come from CSS data-attributes so themes can
 * restyle per tier without touching PHP.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Banner {

	public function __construct() {
		add_shortcode( 'wpspk_banner', array( $this, 'shortcode' ) );
	}

	/**
	 * Render the banner for a user.
	 *
	 * @param array $args { @type int|null $user_id, @type bool $echo }
	 * @return string
	 */
	public static function render( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'user_id' => null,
				'echo'    => false,
			)
		);

		WPSPK_Assets::ensure();

		$slug = WPSPK_Membership::get_plan( $args['user_id'] );
		$plan = WPSPK_Plans::get( $slug );
		if ( ! $plan ) {
			return '';
		}

		$can_upgrade = WPSPK_Membership::can_upgrade( $args['user_id'] );

		// Default messaging per position in the ladder.
		if ( WPSPK_Plans::default_slug() === $slug ) {
			$message = __( 'Upgrade to unlock more features', 'wp-stripe-plans-kit' );
		} elseif ( ! $can_upgrade ) {
			$message = sprintf(
				/* translators: %s: plan name */
				__( 'You are on %s — all features unlocked', 'wp-stripe-plans-kit' ),
				$plan['name']
			);
		} else {
			$message = sprintf(
				/* translators: %s: plan name */
				__( 'You are on %s', 'wp-stripe-plans-kit' ),
				$plan['name']
			);
		}

		/**
		 * Filter the banner message.
		 *
		 * @param string $message
		 * @param string $slug
		 * @param array  $plan
		 */
		$message = apply_filters( 'wpspk_banner_message', $message, $slug, $plan );

		ob_start();
		?>
		<div class="wpspk-banner" data-plan="<?php echo esc_attr( $slug ); ?>" role="status">
			<span class="wpspk-banner__dot" aria-hidden="true"></span>
			<span class="wpspk-banner__msg"><?php echo esc_html( $message ); ?></span>
			<?php if ( $can_upgrade ) : ?>
				<button type="button" class="wpspk-btn wpspk-btn--sm wpspk-btn--primary" data-wpspk-open>
					<?php esc_html_e( 'Upgrade', 'wp-stripe-plans-kit' ); ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
		$html = ob_get_clean();

		if ( $args['echo'] ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled above with escaping.
		}
		return $html;
	}

	/**
	 * [wpspk_banner]
	 *
	 * @return string
	 */
	public function shortcode() {
		return self::render( array( 'echo' => false ) );
	}
}
