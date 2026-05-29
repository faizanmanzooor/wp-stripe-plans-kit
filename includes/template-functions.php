<?php
/**
 * Public template tags.
 *
 * These are the functions theme/plugin developers actually call. Everything
 * here is a thin wrapper over the classes so the public API stays stable even
 * if internals change.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get a user's effective plan slug.
 *
 * @param int|null $user_id User ID (defaults to current user).
 * @return string
 */
function wpspk_get_plan( $user_id = null ) {
	return WPSPK_Membership::get_plan( $user_id );
}

/**
 * Get a user's plan level (int).
 *
 * @param int|null $user_id User ID.
 * @return int
 */
function wpspk_get_plan_level( $user_id = null ) {
	return WPSPK_Membership::get_level( $user_id );
}

/**
 * Assign a plan to a user.
 *
 * @param int    $user_id User ID.
 * @param string $slug    Plan slug.
 * @return bool
 */
function wpspk_set_plan( $user_id, $slug ) {
	return WPSPK_Membership::set_plan( $user_id, $slug );
}

/**
 * Can a user access a feature?
 *
 * @param string   $feature Feature slug.
 * @param int|null $user_id User ID.
 * @return bool
 */
function wpspk_can( $feature, $user_id = null ) {
	return WPSPK_Membership::can( $feature, $user_id );
}

/**
 * Is a user at or above a minimum level/plan?
 *
 * @param int|string $min     Level int or plan slug.
 * @param int|null   $user_id User ID.
 * @return bool
 */
function wpspk_can_level( $min, $user_id = null ) {
	return WPSPK_Membership::can_level( $min, $user_id );
}

/**
 * All plan configs (sorted by level asc).
 *
 * @return array
 */
function wpspk_plans() {
	return WPSPK_Plans::all();
}

/**
 * Echo/return a feature-gated content wrapper.
 *
 * @param string $feature Feature slug.
 * @param string $content Inner HTML.
 * @param array  $args    See WPSPK_Gate::wrap().
 * @return string
 */
function wpspk_lock( $feature, $content, $args = array() ) {
	return WPSPK_Gate::wrap( $feature, $content, $args );
}

/**
 * Echo the current-plan banner.
 *
 * @param int|null $user_id User ID.
 */
function wpspk_banner( $user_id = null ) {
	WPSPK_Banner::render(
		array(
			'user_id' => $user_id,
			'echo'    => true,
		)
	);
}

/**
 * Output an "open the plan picker" button.
 *
 * @param string $label Button label.
 * @param string $class Extra classes.
 */
function wpspk_upgrade_button( $label = '', $class = '' ) {
	WPSPK_Assets::ensure();
	add_filter( 'wpspk_force_modal', '__return_true' );
	$label = $label ? $label : __( 'View plans', 'wp-stripe-plans-kit' );
	printf(
		'<button type="button" class="wpspk-btn wpspk-btn--primary %1$s" data-wpspk-open>%2$s</button>',
		esc_attr( $class ),
		esc_html( $label )
	);
}

/**
 * Current front-end URL (used for login redirects). Safe, schemed.
 *
 * @return string
 */
function wpspk_current_url() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$url  = ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
	return esc_url_raw( $url );
}
