<?php
/**
 * Plan registry.
 *
 * Defines the plan hierarchy and exposes it through the `wpspk_plans` filter.
 * Everything else in the kit reads from here, so a site can redefine the
 * entire ladder by filtering one array.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Plans {

	/**
	 * Cached, fully-resolved plan map (slug => config).
	 *
	 * @var array|null
	 */
	protected static $cache = null;

	/**
	 * The hard-coded defaults. A site overrides these via the `wpspk_plans`
	 * filter — it never has to edit this file.
	 *
	 * Schema per plan:
	 *   name      (string) Display label.
	 *   level     (int)    Hierarchy rank. Higher = more access. MUST be unique.
	 *   price     (string) Display price, e.g. "$29".
	 *   period    (string) Display period, e.g. "/mo". Empty for one-off / free.
	 *   tagline   (string) One-line description under the price.
	 *   features  (array)  Feature slugs THIS tier introduces. Access is
	 *                      cumulative by level (see WPSPK_Membership::can()),
	 *                      so only list what each tier *adds*.
	 *   highlight (bool)   Render this card as the recommended one.
	 *   badge     (string) Ribbon text, e.g. "Most Popular".
	 *   cta       (string) Button label. Defaults are auto-generated if empty.
	 *   purchasable (bool) Whether this tier can be bought via Stripe. The
	 *                      lowest/free tier is usually false.
	 *
	 * @return array
	 */
	protected static function defaults() {
		return array(
			'free'    => array(
				'name'        => __( 'Free', 'wp-stripe-plans-kit' ),
				'level'       => 0,
				'price'       => '$0',
				'period'      => '',
				'tagline'     => __( 'Get started, no card required', 'wp-stripe-plans-kit' ),
				'features'    => array( 'basic_profile' ),
				'highlight'   => false,
				'badge'       => '',
				'cta'         => '',
				'purchasable' => false,
			),
			'starter' => array(
				'name'        => __( 'Starter', 'wp-stripe-plans-kit' ),
				'level'       => 1,
				'price'       => '$29',
				'period'      => __( '/mo', 'wp-stripe-plans-kit' ),
				'tagline'     => __( 'For individuals getting going', 'wp-stripe-plans-kit' ),
				'features'    => array( 'full_profile', 'support_basic' ),
				'highlight'   => false,
				'badge'       => '',
				'cta'         => '',
				'purchasable' => true,
			),
			'pro'     => array(
				'name'        => __( 'Pro', 'wp-stripe-plans-kit' ),
				'level'       => 2,
				'price'       => '$49',
				'period'      => __( '/mo', 'wp-stripe-plans-kit' ),
				'tagline'     => __( 'For power users who need more', 'wp-stripe-plans-kit' ),
				'features'    => array( 'advanced_tools', 'analytics', 'priority_support' ),
				'highlight'   => true,
				'badge'       => __( 'Most Popular', 'wp-stripe-plans-kit' ),
				'cta'         => '',
				'purchasable' => true,
			),
			'vip'     => array(
				'name'        => __( 'VIP', 'wp-stripe-plans-kit' ),
				'level'       => 3,
				'price'       => '$99',
				'period'      => __( '/mo', 'wp-stripe-plans-kit' ),
				'tagline'     => __( 'Everything, plus white-glove support', 'wp-stripe-plans-kit' ),
				'features'    => array( 'dedicated_support', 'featured_placement' ),
				'highlight'   => false,
				'badge'       => '',
				'cta'         => '',
				'purchasable' => true,
			),
		);
	}

	/**
	 * Get all plans, normalised and sorted by level ascending.
	 *
	 * @return array slug => config
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		/**
		 * Filter the entire plan ladder.
		 *
		 * @param array $plans slug => config.
		 */
		$plans = apply_filters( 'wpspk_plans', self::defaults() );

		// Merge admin-configured Stripe Price IDs into each plan.
		$prices = get_option( 'wpspk_prices', array() );

		foreach ( $plans as $slug => &$p ) {
			$p = wp_parse_args(
				$p,
				array(
					'name'        => ucfirst( $slug ),
					'level'       => 0,
					'price'       => '',
					'period'      => '',
					'tagline'     => '',
					'features'    => array(),
					'highlight'   => false,
					'badge'       => '',
					'cta'         => '',
					'purchasable' => true,
				)
			);
			$p['slug']         = $slug;
			$p['features']     = array_values( array_unique( (array) $p['features'] ) );
			$p['stripe_price'] = isset( $prices[ $slug ] ) ? $prices[ $slug ] : '';
		}
		unset( $p );

		uasort(
			$plans,
			static function ( $a, $b ) {
				return (int) $a['level'] <=> (int) $b['level'];
			}
		);

		self::$cache = $plans;
		return $plans;
	}

	/**
	 * Get a single plan config, or null.
	 *
	 * @param string $slug Plan slug.
	 * @return array|null
	 */
	public static function get( $slug ) {
		$all = self::all();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Does a plan slug exist?
	 *
	 * @param string $slug Plan slug.
	 * @return bool
	 */
	public static function exists( $slug ) {
		return null !== self::get( $slug );
	}

	/**
	 * The default (lowest-level) plan slug — what brand-new users get.
	 *
	 * @return string
	 */
	public static function default_slug() {
		$all = self::all();
		$first = array_key_first( $all ); // already sorted by level asc.
		/**
		 * Filter the default plan assigned to new users.
		 *
		 * @param string $slug
		 */
		return apply_filters( 'wpspk_default_plan', $first ? $first : 'free' );
	}

	/**
	 * The highest-level plan slug.
	 *
	 * @return string
	 */
	public static function top_slug() {
		$all = self::all();
		return array_key_last( $all );
	}

	/**
	 * Level (int) for a slug. Unknown slug returns -1.
	 *
	 * @param string $slug Plan slug.
	 * @return int
	 */
	public static function level( $slug ) {
		$p = self::get( $slug );
		return $p ? (int) $p['level'] : -1;
	}

	/**
	 * The union of features granted at or below a given level (cumulative).
	 *
	 * @param int $level Level threshold.
	 * @return array Feature slugs.
	 */
	public static function features_up_to( $level ) {
		$features = array();
		foreach ( self::all() as $p ) {
			if ( (int) $p['level'] <= (int) $level ) {
				$features = array_merge( $features, $p['features'] );
			}
		}
		return array_values( array_unique( $features ) );
	}

	/**
	 * Reset the internal cache (useful in tests or after a runtime filter add).
	 */
	public static function flush() {
		self::$cache = null;
	}
}
