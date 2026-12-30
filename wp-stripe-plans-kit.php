<?php
/**
 * Plugin Name:       WP Stripe Plans Kit
 * Plugin URI:        https://github.com/faizanmanzooor/wp-stripe-plans-kit
 * Description:        A lightweight, dependency-free toolkit for tiered membership plans (free → starter → pro → vip), a plan-picker popup modal, feature gating, and native Stripe Checkout. Built for developers as a drop-in foundation, not a bloated membership suite.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Faizan Media
 * Author URI:        https://github.com/faizanmanzooor
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-stripe-plans-kit
 * Domain Path:       /languages
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSPK_VERSION', '1.0.0' );
define( 'WPSPK_FILE', __FILE__ );
define( 'WPSPK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSPK_URL', plugin_dir_url( __FILE__ ) );
define( 'WPSPK_BASENAME', plugin_basename( __FILE__ ) );

// --- Autoload the includes (no Composer required) ---------------------------
require_once WPSPK_DIR . 'includes/class-plans.php';
require_once WPSPK_DIR . 'includes/class-membership.php';
require_once WPSPK_DIR . 'includes/class-gate.php';
require_once WPSPK_DIR . 'includes/class-modal.php';
require_once WPSPK_DIR . 'includes/class-banner.php';
require_once WPSPK_DIR . 'includes/class-assets.php';
require_once WPSPK_DIR . 'includes/class-stripe.php';
require_once WPSPK_DIR . 'includes/class-webhook.php';
require_once WPSPK_DIR . 'includes/class-admin.php';
require_once WPSPK_DIR . 'includes/template-functions.php';
require_once WPSPK_DIR . 'includes/class-plugin.php';

/**
 * Main accessor.
 *
 * @return WPSPK_Plugin
 */
function wpspk() {
	return WPSPK_Plugin::instance();
}

// Boot.
wpspk();

// --- Activation: seed default settings, flush rewrite for webhook route ------
register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( 'wpspk_settings' ) ) {
			add_option(
				'wpspk_settings',
				array(
					'mode'           => 'test',
					'test_secret'    => '',
					'test_pub'       => '',
					'live_secret'    => '',
					'live_pub'       => '',
					'webhook_secret' => '',
					'checkout_mode'  => 'subscription', // or 'payment'
					'success_url'    => '',
					'cancel_url'     => '',
				)
			);
		}
		// The webhook route registers on rest_api_init; flushing here makes the
		// permalink resolve immediately after activation.
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		flush_rewrite_rules();
	}
);
