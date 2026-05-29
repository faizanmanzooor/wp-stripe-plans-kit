<?php
/**
 * Feature gating helpers.
 *
 * Wraps content so that users without a given feature see a locked overlay
 * that opens the plan-picker modal on click. Mirrors SCGE's `.scge-locked`
 * pattern but generic and themeable.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Gate {

	public function __construct() {
		add_shortcode( 'wpspk_gate', array( $this, 'shortcode' ) );
	}

	/**
	 * Wrap content behind a feature.
	 *
	 * If the user HAS the feature, the inner content is returned untouched.
	 * If not, a locked placeholder is returned that triggers the modal.
	 *
	 * @param string $feature Feature slug required to view.
	 * @param string $content Inner HTML.
	 * @param array  $args    {
	 *     @type string $title   Heading shown on the locked overlay.
	 *     @type string $message Body text on the locked overlay.
	 *     @type bool   $blur    Whether to render+blur the real content behind
	 *                           the lock (teaser) instead of hiding it. Default true.
	 *     @type int|null $user_id
	 * }
	 * @return string
	 */
	public static function wrap( $feature, $content, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'title'   => __( 'Locked', 'wp-stripe-plans-kit' ),
				'message' => __( 'Upgrade your plan to unlock this.', 'wp-stripe-plans-kit' ),
				'blur'    => true,
				'user_id' => null,
			)
		);

		if ( WPSPK_Membership::can( $feature, $args['user_id'] ) ) {
			return $content;
		}

		// Ensure assets load even if the theme called us late.
		WPSPK_Assets::ensure();

		$teaser = $args['blur']
			? '<div class="wpspk-locked__teaser" aria-hidden="true">' . $content . '</div>'
			: '';

		$icon = '<svg class="wpspk-locked__icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 1a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2h-1V6a5 5 0 0 0-5-5Zm3 8H9V6a3 3 0 0 1 6 0v3Z"/></svg>';

		return sprintf(
			'<div class="wpspk-locked" data-wpspk-open data-feature="%1$s" role="button" tabindex="0" aria-label="%2$s">%3$s<div class="wpspk-locked__overlay">%4$s<div class="wpspk-locked__title">%5$s</div><div class="wpspk-locked__msg">%6$s</div><span class="wpspk-locked__cta">%7$s</span></div></div>',
			esc_attr( $feature ),
			esc_attr( $args['title'] ),
			$teaser, // already-trusted inner content (caller's responsibility).
			$icon,
			esc_html( $args['title'] ),
			esc_html( $args['message'] ),
			esc_html__( 'View plans', 'wp-stripe-plans-kit' )
		);
	}

	/**
	 * [wpspk_gate feature="analytics" title="Analytics" message="..."]content[/wpspk_gate]
	 *
	 * @param array  $atts    Shortcode atts.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function shortcode( $atts, $content = '' ) {
		$atts = shortcode_atts(
			array(
				'feature' => '',
				'title'   => __( 'Locked', 'wp-stripe-plans-kit' ),
				'message' => __( 'Upgrade your plan to unlock this.', 'wp-stripe-plans-kit' ),
				'blur'    => 'true',
			),
			$atts,
			'wpspk_gate'
		);

		if ( empty( $atts['feature'] ) ) {
			return do_shortcode( $content );
		}

		return self::wrap(
			$atts['feature'],
			do_shortcode( $content ),
			array(
				'title'   => $atts['title'],
				'message' => $atts['message'],
				'blur'    => 'true' === $atts['blur'],
			)
		);
	}
}
