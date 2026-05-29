<?php
/**
 * Asset loading.
 *
 * Assets are registered always but only enqueued on demand (when a banner,
 * modal trigger, gate, or the [wpspk_plans] shortcode actually renders). This
 * keeps the kit invisible on pages that don't use it.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Assets {

	/**
	 * @var bool Whether front assets have been enqueued this request.
	 */
	protected static $enqueued = false;

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) );
	}

	/**
	 * Register (not enqueue) the front-end assets.
	 */
	public function register() {
		wp_register_style(
			'wpspk',
			WPSPK_URL . 'assets/css/wpspk.css',
			array(),
			WPSPK_VERSION
		);

		wp_register_script(
			'wpspk',
			WPSPK_URL . 'assets/js/wpspk.js',
			array(),
			WPSPK_VERSION,
			true
		);

		wp_localize_script(
			'wpspk',
			'WPSPK',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpspk_checkout' ),
				'loggedIn'=> is_user_logged_in(),
				'loginUrl'=> wp_login_url( wpspk_current_url() ),
				'i18n'    => array(
					'redirecting' => __( 'Redirecting to secure checkout…', 'wp-stripe-plans-kit' ),
					'error'       => __( 'Something went wrong. Please try again.', 'wp-stripe-plans-kit' ),
					'loginFirst'  => __( 'Please sign in to continue.', 'wp-stripe-plans-kit' ),
				),
			)
		);
	}

	/**
	 * Enqueue front-end assets once. Components call this lazily.
	 */
	public static function ensure() {
		if ( self::$enqueued ) {
			return;
		}
		// register() runs on wp_enqueue_scripts; if a component fires earlier,
		// enqueue will still resolve once that hook runs.
		wp_enqueue_style( 'wpspk' );
		wp_enqueue_script( 'wpspk' );
		self::$enqueued = true;
	}

	/**
	 * @return bool
	 */
	public static function is_enqueued() {
		return self::$enqueued;
	}

	/**
	 * Admin settings page assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function admin( $hook ) {
		if ( 'settings_page_wpspk' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wpspk-admin', WPSPK_URL . 'assets/css/wpspk.css', array(), WPSPK_VERSION );
		wp_enqueue_script( 'wpspk-admin', WPSPK_URL . 'assets/js/wpspk-admin.js', array(), WPSPK_VERSION, true );
	}
}
