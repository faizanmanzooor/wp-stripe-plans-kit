<?php
/**
 * Plan-picker popup modal.
 *
 * Renders the tier cards (the generic version of SCGE's `scge-plans-popup`).
 * The modal markup is printed once in the footer; any element with the
 * `data-wpspk-open` attribute opens it via the JS in assets/js/wpspk.js.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Modal {

	/**
	 * Has the modal markup already been printed this request?
	 *
	 * @var bool
	 */
	protected static $printed = false;

	public function __construct() {
		add_shortcode( 'wpspk_modal', array( $this, 'shortcode_trigger' ) );
		add_shortcode( 'wpspk_plans', array( $this, 'shortcode_inline' ) );
		// Auto-print the modal container in the footer when it's needed.
		add_action( 'wp_footer', array( $this, 'maybe_print_modal' ), 20 );
	}

	/**
	 * A trigger button: [wpspk_modal label="Upgrade"]
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public function shortcode_trigger( $atts ) {
		$atts = shortcode_atts(
			array(
				'label' => __( 'View plans', 'wp-stripe-plans-kit' ),
				'class' => '',
			),
			$atts,
			'wpspk_modal'
		);
		WPSPK_Assets::ensure();
		add_filter( 'wpspk_force_modal', '__return_true' );

		return sprintf(
			'<button type="button" class="wpspk-btn wpspk-btn--primary %1$s" data-wpspk-open>%2$s</button>',
			esc_attr( $atts['class'] ),
			esc_html( $atts['label'] )
		);
	}

	/**
	 * Inline plan grid (not a popup): [wpspk_plans]
	 *
	 * @return string
	 */
	public function shortcode_inline() {
		WPSPK_Assets::ensure();
		ob_start();
		echo '<div class="wpspk-plans wpspk-plans--inline">';
		self::render_cards();
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Decide whether the footer should print the modal. We print it whenever
	 * assets were enqueued (cheap, and avoids order-of-operations bugs where a
	 * gate appears after wp_footer logic ran).
	 */
	public function maybe_print_modal() {
		if ( self::$printed ) {
			return;
		}
		if ( ! WPSPK_Assets::is_enqueued() && ! apply_filters( 'wpspk_force_modal', false ) ) {
			return;
		}
		self::print_modal();
	}

	/**
	 * Print the modal container (idempotent).
	 */
	public static function print_modal() {
		if ( self::$printed ) {
			return;
		}
		self::$printed = true;

		$template = locate_template( 'wp-stripe-plans-kit/modal.php' );
		if ( $template ) {
			include $template; // allow theme override.
			return;
		}
		include WPSPK_DIR . 'templates/modal.php';
	}

	/**
	 * Render the set of plan cards. Used by both the popup template and the
	 * inline shortcode.
	 *
	 * @param array $args { @type int|null $user_id }
	 */
	public static function render_cards( $args = array() ) {
		$args     = wp_parse_args( $args, array( 'user_id' => null ) );
		$plans    = WPSPK_Plans::all();
		$current  = WPSPK_Membership::get_plan( $args['user_id'] );
		$cur_lvl  = WPSPK_Plans::level( $current );

		/**
		 * Filter which plans appear in the picker. By default every tier is
		 * shown (non-purchasable tiers render with a disabled button). Return a
		 * reduced array to, e.g., hide the free tier from the popup.
		 *
		 * @param array  $plans
		 * @param string $current Current plan slug.
		 */
		$plans = apply_filters( 'wpspk_modal_plans', $plans, $current );

		foreach ( $plans as $slug => $p ) {
			$is_current  = ( $slug === $current );
			$is_lower    = ( (int) $p['level'] < $cur_lvl );
			$classes     = array( 'wpspk-card' );
			if ( $p['highlight'] ) {
				$classes[] = 'wpspk-card--highlight';
			}
			if ( $is_current ) {
				$classes[] = 'wpspk-card--current';
			}

			$cta_label = $p['cta'];
			$disabled  = false;
			if ( $is_current ) {
				$cta_label = __( 'Current plan', 'wp-stripe-plans-kit' );
				$disabled  = true;
			} elseif ( $is_lower ) {
				$cta_label = __( 'Downgrade', 'wp-stripe-plans-kit' );
				$disabled  = (bool) apply_filters( 'wpspk_block_downgrade', true, $slug, $current );
			} elseif ( ! $cta_label ) {
				$cta_label = sprintf(
					/* translators: %s: plan name */
					__( 'Choose %s', 'wp-stripe-plans-kit' ),
					$p['name']
				);
			}

			if ( ! $p['purchasable'] ) {
				$disabled  = true;
				$cta_label = $is_current ? __( 'Current plan', 'wp-stripe-plans-kit' ) : $cta_label;
			}

			echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-plan="' . esc_attr( $slug ) . '">';

			if ( $p['badge'] ) {
				echo '<span class="wpspk-card__badge">' . esc_html( $p['badge'] ) . '</span>';
			}

			echo '<div class="wpspk-card__name">' . esc_html( $p['name'] ) . '</div>';
			echo '<div class="wpspk-card__price"><span class="wpspk-card__amt">' . esc_html( $p['price'] ) . '</span>';
			if ( $p['period'] ) {
				echo '<span class="wpspk-card__per">' . esc_html( $p['period'] ) . '</span>';
			}
			echo '</div>';

			if ( $p['tagline'] ) {
				echo '<div class="wpspk-card__tagline">' . esc_html( $p['tagline'] ) . '</div>';
			}

			// Feature list = everything this tier grants cumulatively.
			$features = WPSPK_Plans::features_up_to( (int) $p['level'] );
			/**
			 * Map feature slugs to human labels for the card list.
			 *
			 * @param array  $labels slug => label.
			 * @param string $slug   Plan slug.
			 */
			$labels = apply_filters( 'wpspk_feature_labels', array(), $slug );

			if ( $features ) {
				echo '<ul class="wpspk-card__features">';
				foreach ( $features as $f ) {
					$label = isset( $labels[ $f ] ) ? $labels[ $f ] : self::humanize( $f );
					echo '<li>' . esc_html( $label ) . '</li>';
				}
				echo '</ul>';
			}

			printf(
				'<button type="button" class="wpspk-btn %1$s wpspk-choose" data-plan="%2$s" %3$s>%4$s</button>',
				$p['highlight'] ? 'wpspk-btn--primary' : 'wpspk-btn--ghost',
				esc_attr( $slug ),
				$disabled ? 'disabled aria-disabled="true"' : '',
				esc_html( $cta_label )
			);

			echo '</div>';
		}
	}

	/**
	 * Turn a feature slug into a readable label fallback.
	 *
	 * @param string $slug Feature slug.
	 * @return string
	 */
	protected static function humanize( $slug ) {
		return ucwords( str_replace( array( '_', '-' ), ' ', $slug ) );
	}
}
