<?php
/**
 * Membership resolution and capability checks.
 *
 * This is the heart of the kit: it answers "what plan is this user on?" and
 * "can this user do X?". The effective-plan resolution includes an override
 * hook (`wpspk_user_plan`) — that's the generic equivalent of SCGE's
 * "PP Client grants everything" escape hatch.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Membership {

	const META_KEY          = '_wpspk_plan';
	const META_OVERRIDE     = '_wpspk_plan_override'; // optional manual override slug.
	const META_STRIPE_CUST  = '_wpspk_stripe_customer';
	const META_STRIPE_SUB   = '_wpspk_stripe_subscription';

	/**
	 * Resolve a user ID, defaulting to the current user.
	 *
	 * @param int|null $user_id User ID or null.
	 * @return int
	 */
	protected static function uid( $user_id = null ) {
		return $user_id ? (int) $user_id : get_current_user_id();
	}

	/**
	 * Get a user's effective plan slug.
	 *
	 * Resolution order:
	 *   1. Manual override meta (admin-set), if it points to a real plan.
	 *   2. Stored plan meta.
	 *   3. The default plan.
	 * Then the `wpspk_user_plan` filter gets the final say — use it for
	 * programmatic grants (e.g. "all staff users are VIP").
	 *
	 * @param int|null $user_id User ID.
	 * @return string Plan slug.
	 */
	public static function get_plan( $user_id = null ) {
		$user_id = self::uid( $user_id );

		$plan = '';

		if ( $user_id ) {
			$override = get_user_meta( $user_id, self::META_OVERRIDE, true );
			if ( $override && WPSPK_Plans::exists( $override ) ) {
				$plan = $override;
			} else {
				$stored = get_user_meta( $user_id, self::META_KEY, true );
				$plan   = ( $stored && WPSPK_Plans::exists( $stored ) ) ? $stored : '';
			}
		}

		if ( ! $plan ) {
			$plan = WPSPK_Plans::default_slug();
		}

		/**
		 * Final say on a user's effective plan.
		 *
		 * @param string $plan    Resolved plan slug.
		 * @param int    $user_id User ID (0 for logged-out).
		 */
		$plan = apply_filters( 'wpspk_user_plan', $plan, $user_id );

		return WPSPK_Plans::exists( $plan ) ? $plan : WPSPK_Plans::default_slug();
	}

	/**
	 * The user's plan config array.
	 *
	 * @param int|null $user_id User ID.
	 * @return array
	 */
	public static function get_plan_data( $user_id = null ) {
		return WPSPK_Plans::get( self::get_plan( $user_id ) );
	}

	/**
	 * The user's plan level (int).
	 *
	 * @param int|null $user_id User ID.
	 * @return int
	 */
	public static function get_level( $user_id = null ) {
		return WPSPK_Plans::level( self::get_plan( $user_id ) );
	}

	/**
	 * Assign a plan to a user. Fires `wpspk_plan_changed` on a real change.
	 *
	 * @param int    $user_id User ID.
	 * @param string $slug    Plan slug.
	 * @return bool True on success.
	 */
	public static function set_plan( $user_id, $slug ) {
		$user_id = (int) $user_id;
		if ( ! $user_id || ! WPSPK_Plans::exists( $slug ) ) {
			return false;
		}

		$old = get_user_meta( $user_id, self::META_KEY, true );
		update_user_meta( $user_id, self::META_KEY, $slug );

		if ( $old !== $slug ) {
			/**
			 * Fires when a user's stored plan changes.
			 *
			 * @param int    $user_id User ID.
			 * @param string $slug    New plan slug.
			 * @param string $old     Previous plan slug.
			 */
			do_action( 'wpspk_plan_changed', $user_id, $slug, $old );
		}
		return true;
	}

	/**
	 * Capability check by feature slug (cumulative across levels).
	 *
	 * @param string   $feature Feature slug, e.g. 'analytics'.
	 * @param int|null $user_id User ID.
	 * @return bool
	 */
	public static function can( $feature, $user_id = null ) {
		$level    = self::get_level( $user_id );
		$granted  = WPSPK_Plans::features_up_to( $level );
		$can      = in_array( $feature, $granted, true );

		/**
		 * Override any capability decision.
		 *
		 * @param bool     $can     Whether access is granted.
		 * @param string   $feature Feature slug.
		 * @param int      $user_id User ID.
		 */
		return (bool) apply_filters( 'wpspk_can', $can, $feature, self::uid( $user_id ) );
	}

	/**
	 * Capability check by minimum plan level.
	 *
	 * @param int|string $min     Minimum level (int) or plan slug.
	 * @param int|null   $user_id User ID.
	 * @return bool
	 */
	public static function can_level( $min, $user_id = null ) {
		$min = is_numeric( $min ) ? (int) $min : WPSPK_Plans::level( $min );
		return self::get_level( $user_id ) >= $min;
	}

	/**
	 * Should the upgrade UI (banner button, modal triggers) be shown to this
	 * user? True for anyone below the top tier.
	 *
	 * @param int|null $user_id User ID.
	 * @return bool
	 */
	public static function can_upgrade( $user_id = null ) {
		$show = self::get_level( $user_id ) < WPSPK_Plans::level( WPSPK_Plans::top_slug() );
		/**
		 * Filter whether upgrade UI shows.
		 *
		 * @param bool $show
		 * @param int  $user_id
		 */
		return (bool) apply_filters( 'wpspk_can_upgrade', $show, self::uid( $user_id ) );
	}
}
