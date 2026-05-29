<?php
/**
 * Stripe Checkout — dependency-free.
 *
 * Talks to the Stripe REST API with wp_remote_post(). No Composer, no Stripe
 * PHP SDK. Creates a Checkout Session and returns its hosted URL; the JS
 * redirects the browser there. The plan is applied server-side later by the
 * webhook (class-webhook.php), which is the only trustworthy signal that
 * payment actually succeeded.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Stripe {

	const API = 'https://api.stripe.com/v1/';

	public function __construct() {
		add_action( 'wp_ajax_wpspk_checkout', array( $this, 'ajax_checkout' ) );
		add_action( 'wp_ajax_nopriv_wpspk_checkout', array( $this, 'ajax_checkout' ) );
	}

	/**
	 * Read settings.
	 *
	 * @return array
	 */
	public static function settings() {
		return wp_parse_args(
			get_option( 'wpspk_settings', array() ),
			array(
				'mode'           => 'test',
				'test_secret'    => '',
				'test_pub'       => '',
				'live_secret'    => '',
				'live_pub'       => '',
				'webhook_secret' => '',
				'checkout_mode'  => 'subscription',
				'success_url'    => '',
				'cancel_url'     => '',
			)
		);
	}

	/**
	 * The active secret key for the configured mode.
	 *
	 * @return string
	 */
	public static function secret_key() {
		$s = self::settings();
		$key = ( 'live' === $s['mode'] ) ? $s['live_secret'] : $s['test_secret'];
		return apply_filters( 'wpspk_stripe_secret', $key );
	}

	/**
	 * Is Stripe configured enough to attempt checkout?
	 *
	 * @return bool
	 */
	public static function is_ready() {
		return '' !== self::secret_key();
	}

	/**
	 * AJAX: create a Checkout Session for a chosen plan.
	 */
	public function ajax_checkout() {
		check_ajax_referer( 'wpspk_checkout', 'nonce' );

		$plan = isset( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : '';
		$cfg  = WPSPK_Plans::get( $plan );

		if ( ! $cfg || empty( $cfg['purchasable'] ) ) {
			wp_send_json_error( array( 'message' => __( 'This plan is not available for purchase.', 'wp-stripe-plans-kit' ) ), 400 );
		}

		if ( ! is_user_logged_in() ) {
			wp_send_json_error(
				array(
					'message'  => __( 'Please sign in to continue.', 'wp-stripe-plans-kit' ),
					'login'    => true,
					'loginUrl' => wp_login_url( wpspk_current_url() ),
				),
				401
			);
		}

		if ( ! self::is_ready() ) {
			wp_send_json_error( array( 'message' => __( 'Payments are not configured yet.', 'wp-stripe-plans-kit' ) ), 500 );
		}

		if ( empty( $cfg['stripe_price'] ) ) {
			wp_send_json_error( array( 'message' => __( 'This plan has no Stripe price set.', 'wp-stripe-plans-kit' ) ), 500 );
		}

		$session = self::create_session( get_current_user_id(), $plan );

		if ( is_wp_error( $session ) ) {
			wp_send_json_error( array( 'message' => $session->get_error_message() ), 500 );
		}

		wp_send_json_success( array( 'url' => $session ) );
	}

	/**
	 * Create a Stripe Checkout Session and return its hosted URL.
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $plan    Plan slug.
	 * @return string|WP_Error Hosted checkout URL or error.
	 */
	public static function create_session( $user_id, $plan ) {
		$cfg  = WPSPK_Plans::get( $plan );
		$s    = self::settings();
		$user = get_userdata( $user_id );

		$success = $s['success_url'] ? $s['success_url'] : home_url( '/?wpspk_checkout=success' );
		$cancel  = $s['cancel_url'] ? $s['cancel_url'] : home_url( '/?wpspk_checkout=cancel' );

		// Append the Stripe session placeholder so the success page can confirm.
		$success = add_query_arg( 'session_id', '{CHECKOUT_SESSION_ID}', $success );

		$body = array(
			'mode'                 => in_array( $s['checkout_mode'], array( 'subscription', 'payment' ), true ) ? $s['checkout_mode'] : 'subscription',
			'success_url'          => $success,
			'cancel_url'           => $cancel,
			'client_reference_id'  => (string) $user_id,
			'line_items[0][price]' => $cfg['stripe_price'],
			'line_items[0][quantity]' => 1,
			'metadata[user_id]'    => (string) $user_id,
			'metadata[plan]'       => $plan,
		);

		if ( $user && is_email( $user->user_email ) ) {
			$existing = get_user_meta( $user_id, WPSPK_Membership::META_STRIPE_CUST, true );
			if ( $existing ) {
				$body['customer'] = $existing;
			} else {
				$body['customer_email'] = $user->user_email;
			}
		}

		/**
		 * Filter the raw Checkout Session request body before it's sent.
		 *
		 * @param array  $body
		 * @param int    $user_id
		 * @param string $plan
		 */
		$body = apply_filters( 'wpspk_checkout_session_args', $body, $user_id, $plan );

		$res = self::request( 'checkout/sessions', $body );

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( empty( $res['url'] ) ) {
			return new WP_Error( 'wpspk_no_url', __( 'Stripe did not return a checkout URL.', 'wp-stripe-plans-kit' ) );
		}
		return $res['url'];
	}

	/**
	 * Minimal Stripe API POST. Returns the decoded body or WP_Error.
	 *
	 * @param string $endpoint API path after /v1/.
	 * @param array  $body     Form-encoded params.
	 * @return array|WP_Error
	 */
	public static function request( $endpoint, $body ) {
		$key = self::secret_key();
		if ( ! $key ) {
			return new WP_Error( 'wpspk_no_key', __( 'Stripe secret key missing.', 'wp-stripe-plans-kit' ) );
		}

		$response = wp_remote_post(
			self::API . ltrim( $endpoint, '/' ),
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Stripe request failed.', 'wp-stripe-plans-kit' );
			return new WP_Error( 'wpspk_stripe_http', $msg, array( 'status' => $code ) );
		}

		return is_array( $data ) ? $data : array();
	}
}
