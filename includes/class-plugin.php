<?php
/**
 * Plugin orchestrator.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

final class WPSPK_Plugin {

	/**
	 * @var WPSPK_Plugin|null
	 */
	protected static $instance = null;

	/** @var WPSPK_Assets */
	public $assets;
	/** @var WPSPK_Gate */
	public $gate;
	/** @var WPSPK_Modal */
	public $modal;
	/** @var WPSPK_Banner */
	public $banner;
	/** @var WPSPK_Stripe */
	public $stripe;
	/** @var WPSPK_Webhook */
	public $webhook;
	/** @var WPSPK_Admin */
	public $admin;

	/**
	 * Singleton.
	 *
	 * @return WPSPK_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'boot' ), 5 );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-stripe-plans-kit', false, dirname( WPSPK_BASENAME ) . '/languages' );
	}

	/**
	 * Instantiate components.
	 */
	public function boot() {
		$this->assets  = new WPSPK_Assets();
		$this->gate    = new WPSPK_Gate();
		$this->modal   = new WPSPK_Modal();
		$this->banner  = new WPSPK_Banner();
		$this->stripe  = new WPSPK_Stripe();
		$this->webhook = new WPSPK_Webhook();

		if ( is_admin() ) {
			$this->admin = new WPSPK_Admin();
		}

		/**
		 * Fires once the kit has booted. Good place to add `wpspk_plans` etc.
		 *
		 * @param WPSPK_Plugin $plugin
		 */
		do_action( 'wpspk_loaded', $this );
	}
}
