<?php
/**
 * Uninstall — remove plugin options. User plan meta is intentionally kept by
 * default so a reinstall doesn't wipe paying members; delete the constant
 * guard below if you want a full purge.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpspk_settings' );
delete_option( 'wpspk_prices' );

// To also remove all user plan assignments, define WPSPK_PURGE_USER_META truthy
// somewhere before uninstall, or uncomment the block below.
/*
global $wpdb;
$wpdb->query(
	"DELETE FROM {$wpdb->usermeta}
	 WHERE meta_key IN ('_wpspk_plan','_wpspk_plan_override','_wpspk_stripe_customer','_wpspk_stripe_subscription')"
);
*/
