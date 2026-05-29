<?php
/**
 * Stripe webhook handler.
 *
 * Exposes a REST route at /wp-json/wpspk/v1/webhook. Verifies the Stripe
 * signature with hash_hmac (no SDK) and applies the purchased plan to the
 * user. This is the ONLY place a plan upgrade is trusted from — never trust
 * the browser redirect alone.
 *
 * Point your Stripe webhook at:
 *   https://example.com/wp-json/wpspk/v1/webhook
 * and listen for at least: checkout.session.completed
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Webhook {

	const NAMESPACE = 'wpspk/v1';
	const ROUTE     = '/webhook';

	public function __construct() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register the REST route.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true', // Auth is the Stripe signature.
			)
		);
	}

	/**
	 * Handle an incoming webhook.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function handle( WP_REST_Request $request ) {
		$payload = $request->get_body();
		$sig     = $request->get_header( 'stripe_signature' ); // "stripe-signature" normalised.
		$secret  = WPSPK_Stripe::settings()['webhook_secret'];

		if ( $secret ) {
			$verified = self::verify_signature( $payload, $sig, $secret );
			if ( is_wp_error( $verified ) ) {
				return new WP_REST_Response( array( 'error' => $verified->get_error_message() ), 400 );
			}
		}
		// If no secret is configured we still process (useful for local dev with
		// the Stripe CLI), but log a notice.
		elseif ( WP_DEBUG ) {
			error_log( 'WPSPK: webhook received with no signing secret configured — skipping verification.' );
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) || empty( $event['type'] ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid payload' ), 400 );
		}

		/**
		 * Fires for every verified Stripe event, before built-in handling.
		 *
		 * @param array $event Decoded event.
		 */
		do_action( 'wpspk_stripe_event', $event );

		switch ( $event['type'] ) {
			case 'checkout.session.completed':
				self::on_checkout_completed( $event['data']['object'] ?? array() );
				break;

			case 'customer.subscription.deleted':
			case 'customer.subscription.canceled':
				self::on_subscription_ended( $event['data']['object'] ?? array() );
				break;
		}

		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	/**
	 * Apply the purchased plan once checkout completes.
	 *
	 * @param array $session Checkout Session object.
	 */
	protected static function on_checkout_completed( $session ) {
		$user_id = 0;
		$plan    = '';

		if ( ! empty( $session['metadata']['user_id'] ) ) {
			$user_id = (int) $session['metadata']['user_id'];
		} elseif ( ! empty( $session['client_reference_id'] ) ) {
			$user_id = (int) $session['client_reference_id'];
		}

		if ( ! empty( $session['metadata']['plan'] ) ) {
			$plan = sanitize_key( $session['metadata']['plan'] );
		}

		if ( ! $user_id || ! WPSPK_Plans::exists( $plan ) ) {
			return;
		}

		// Persist Stripe identifiers for future portal/cancellation flows.
		if ( ! empty( $session['customer'] ) ) {
			update_user_meta( $user_id, WPSPK_Membership::META_STRIPE_CUST, sanitize_text_field( $session['customer'] ) );
		}
		if ( ! empty( $session['subscription'] ) ) {
			update_user_meta( $user_id, WPSPK_Membership::META_STRIPE_SUB, sanitize_text_field( $session['subscription'] ) );
		}

		WPSPK_Membership::set_plan( $user_id, $plan );

		/**
		 * Fires after a successful checkout has upgraded a user.
		 *
		 * @param int    $user_id
		 * @param string $plan
		 * @param array  $session
		 */
		do_action( 'wpspk_checkout_completed', $user_id, $plan, $session );
	}

	/**
	 * Downgrade a user to the default plan when their subscription ends.
	 *
	 * @param array $subscription Subscription object.
	 */
	protected static function on_subscription_ended( $subscription ) {
		$customer = $subscription['customer'] ?? '';
		if ( ! $customer ) {
			return;
		}

		$users = get_users(
			array(
				'meta_key'   => WPSPK_Membership::META_STRIPE_CUST,
				'meta_value' => $customer,
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		if ( empty( $users ) ) {
			return;
		}

		$user_id = (int) $users[0];
		$default = WPSPK_Plans::default_slug();

		/**
		 * Filter what plan a user drops to when their subscription ends.
		 *
		 * @param string $default
		 * @param int    $user_id
		 */
		$target = apply_filters( 'wpspk_subscription_ended_plan', $default, $user_id );

		WPSPK_Membership::set_plan( $user_id, $target );

		/**
		 * Fires after a user is downgraded due to subscription end.
		 *
		 * @param int    $user_id
		 * @param string $target
		 */
		do_action( 'wpspk_subscription_ended', $user_id, $target );
	}

	/**
	 * Verify the Stripe-Signature header.
	 *
	 * Implements the same scheme Stripe's SDK uses:
	 *   signed_payload = "{t}.{raw_body}"
	 *   expected       = HMAC-SHA256(signed_payload, signing_secret)
	 * compared against each v1 signature in the header.
	 *
	 * @param string $payload Raw request body.
	 * @param string $header  Stripe-Signature header value.
	 * @param string $secret  Webhook signing secret (whsec_...).
	 * @param int    $tolerance Max age in seconds (default 5 min).
	 * @return true|WP_Error
	 */
	public static function verify_signature( $payload, $header, $secret, $tolerance = 300 ) {
		if ( empty( $header ) ) {
			return new WP_Error( 'wpspk_no_sig', 'Missing signature header.' );
		}

		$timestamp = '';
		$sigs      = array();

		foreach ( explode( ',', $header ) as $part ) {
			$kv = explode( '=', trim( $part ), 2 );
			if ( 2 !== count( $kv ) ) {
				continue;
			}
			if ( 't' === $kv[0] ) {
				$timestamp = $kv[1];
			} elseif ( 'v1' === $kv[0] ) {
				$sigs[] = $kv[1];
			}
		}

		if ( ! $timestamp || empty( $sigs ) ) {
			return new WP_Error( 'wpspk_bad_sig', 'Malformed signature header.' );
		}

		if ( $tolerance > 0 && abs( time() - (int) $timestamp ) > $tolerance ) {
			return new WP_Error( 'wpspk_stale_sig', 'Timestamp outside tolerance window.' );
		}

		$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );

		foreach ( $sigs as $candidate ) {
			if ( hash_equals( $expected, $candidate ) ) {
				return true;
			}
		}

		return new WP_Error( 'wpspk_sig_mismatch', 'Signature verification failed.' );
	}
}
