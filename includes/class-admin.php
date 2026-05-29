<?php
/**
 * Admin: settings page and per-user plan controls.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

class WPSPK_Admin {

	const OPTION_GROUP = 'wpspk_options';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . WPSPK_BASENAME, array( $this, 'action_links' ) );

		// Per-user plan field on profile screens.
		add_action( 'show_user_profile', array( $this, 'user_field' ) );
		add_action( 'edit_user_profile', array( $this, 'user_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_field' ) );
	}

	/**
	 * Add a "Settings" link on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=wpspk' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wp-stripe-plans-kit' ) . '</a>' );
		return $links;
	}

	/**
	 * Register the settings page under Settings.
	 */
	public function menu() {
		add_options_page(
			__( 'Stripe Plans Kit', 'wp-stripe-plans-kit' ),
			__( 'Stripe Plans Kit', 'wp-stripe-plans-kit' ),
			'manage_options',
			'wpspk',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings + sanitizers.
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			'wpspk_settings',
			array( 'sanitize_callback' => array( $this, 'sanitize_settings' ) )
		);
		register_setting(
			self::OPTION_GROUP,
			'wpspk_prices',
			array( 'sanitize_callback' => array( $this, 'sanitize_prices' ) )
		);
	}

	/**
	 * Sanitize the settings array.
	 *
	 * @param array $in Raw input.
	 * @return array
	 */
	public function sanitize_settings( $in ) {
		$in = (array) $in;
		return array(
			'mode'           => ( isset( $in['mode'] ) && 'live' === $in['mode'] ) ? 'live' : 'test',
			'test_secret'    => isset( $in['test_secret'] ) ? trim( sanitize_text_field( $in['test_secret'] ) ) : '',
			'test_pub'       => isset( $in['test_pub'] ) ? trim( sanitize_text_field( $in['test_pub'] ) ) : '',
			'live_secret'    => isset( $in['live_secret'] ) ? trim( sanitize_text_field( $in['live_secret'] ) ) : '',
			'live_pub'       => isset( $in['live_pub'] ) ? trim( sanitize_text_field( $in['live_pub'] ) ) : '',
			'webhook_secret' => isset( $in['webhook_secret'] ) ? trim( sanitize_text_field( $in['webhook_secret'] ) ) : '',
			'checkout_mode'  => ( isset( $in['checkout_mode'] ) && 'payment' === $in['checkout_mode'] ) ? 'payment' : 'subscription',
			'success_url'    => isset( $in['success_url'] ) ? esc_url_raw( $in['success_url'] ) : '',
			'cancel_url'     => isset( $in['cancel_url'] ) ? esc_url_raw( $in['cancel_url'] ) : '',
		);
	}

	/**
	 * Sanitize the plan => price-id map.
	 *
	 * @param array $in Raw input.
	 * @return array
	 */
	public function sanitize_prices( $in ) {
		$out = array();
		foreach ( (array) $in as $slug => $price ) {
			$out[ sanitize_key( $slug ) ] = trim( sanitize_text_field( $price ) );
		}
		WPSPK_Plans::flush();
		return $out;
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		$s      = WPSPK_Stripe::settings();
		$prices = get_option( 'wpspk_prices', array() );
		$hook   = rest_url( WPSPK_Webhook::NAMESPACE . WPSPK_Webhook::ROUTE );
		?>
		<div class="wrap wpspk-admin">
			<h1><?php esc_html_e( 'WP Stripe Plans Kit', 'wp-stripe-plans-kit' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Connect Stripe and map each plan to a Stripe Price ID. No keys are ever exposed to the browser.', 'wp-stripe-plans-kit' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( self::OPTION_GROUP ); ?>

				<h2 class="title"><?php esc_html_e( 'Stripe connection', 'wp-stripe-plans-kit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Mode', 'wp-stripe-plans-kit' ); ?></th>
						<td>
							<label><input type="radio" name="wpspk_settings[mode]" value="test" <?php checked( $s['mode'], 'test' ); ?>> <?php esc_html_e( 'Test', 'wp-stripe-plans-kit' ); ?></label>
							&nbsp;&nbsp;
							<label><input type="radio" name="wpspk_settings[mode]" value="live" <?php checked( $s['mode'], 'live' ); ?>> <?php esc_html_e( 'Live', 'wp-stripe-plans-kit' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_test_secret"><?php esc_html_e( 'Test secret key', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="password" id="wpspk_test_secret" class="regular-text" name="wpspk_settings[test_secret]" value="<?php echo esc_attr( $s['test_secret'] ); ?>" autocomplete="off" placeholder="sk_test_…"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_test_pub"><?php esc_html_e( 'Test publishable key', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="text" id="wpspk_test_pub" class="regular-text" name="wpspk_settings[test_pub]" value="<?php echo esc_attr( $s['test_pub'] ); ?>" placeholder="pk_test_…"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_live_secret"><?php esc_html_e( 'Live secret key', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="password" id="wpspk_live_secret" class="regular-text" name="wpspk_settings[live_secret]" value="<?php echo esc_attr( $s['live_secret'] ); ?>" autocomplete="off" placeholder="sk_live_…"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_live_pub"><?php esc_html_e( 'Live publishable key', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="text" id="wpspk_live_pub" class="regular-text" name="wpspk_settings[live_pub]" value="<?php echo esc_attr( $s['live_pub'] ); ?>" placeholder="pk_live_…"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_webhook_secret"><?php esc_html_e( 'Webhook signing secret', 'wp-stripe-plans-kit' ); ?></label></th>
						<td>
							<input type="password" id="wpspk_webhook_secret" class="regular-text" name="wpspk_settings[webhook_secret]" value="<?php echo esc_attr( $s['webhook_secret'] ); ?>" autocomplete="off" placeholder="whsec_…">
							<p class="description">
								<?php esc_html_e( 'In Stripe → Developers → Webhooks, add an endpoint pointing to:', 'wp-stripe-plans-kit' ); ?><br>
								<code><?php echo esc_html( $hook ); ?></code><br>
								<?php esc_html_e( 'Listen for: checkout.session.completed (and optionally customer.subscription.deleted).', 'wp-stripe-plans-kit' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Checkout behaviour', 'wp-stripe-plans-kit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Checkout mode', 'wp-stripe-plans-kit' ); ?></th>
						<td>
							<select name="wpspk_settings[checkout_mode]">
								<option value="subscription" <?php selected( $s['checkout_mode'], 'subscription' ); ?>><?php esc_html_e( 'Subscription (recurring)', 'wp-stripe-plans-kit' ); ?></option>
								<option value="payment" <?php selected( $s['checkout_mode'], 'payment' ); ?>><?php esc_html_e( 'One-time payment', 'wp-stripe-plans-kit' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_success_url"><?php esc_html_e( 'Success URL', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="url" id="wpspk_success_url" class="regular-text" name="wpspk_settings[success_url]" value="<?php echo esc_attr( $s['success_url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/welcome/' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="wpspk_cancel_url"><?php esc_html_e( 'Cancel URL', 'wp-stripe-plans-kit' ); ?></label></th>
						<td><input type="url" id="wpspk_cancel_url" class="regular-text" name="wpspk_settings[cancel_url]" value="<?php echo esc_attr( $s['cancel_url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/pricing/' ) ); ?>"></td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Plan → Stripe Price mapping', 'wp-stripe-plans-kit' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php foreach ( WPSPK_Plans::all() as $slug => $p ) : ?>
						<?php if ( empty( $p['purchasable'] ) ) { continue; } ?>
						<tr>
							<th scope="row">
								<label for="wpspk_price_<?php echo esc_attr( $slug ); ?>">
									<?php echo esc_html( $p['name'] ); ?>
									<span class="description">(<?php echo esc_html( $slug ); ?>)</span>
								</label>
							</th>
							<td>
								<input type="text" id="wpspk_price_<?php echo esc_attr( $slug ); ?>" class="regular-text"
									name="wpspk_prices[<?php echo esc_attr( $slug ); ?>]"
									value="<?php echo esc_attr( isset( $prices[ $slug ] ) ? $prices[ $slug ] : '' ); ?>"
									placeholder="price_…">
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Plan + override controls on the user profile screen.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function user_field( $user ) {
		if ( ! current_user_can( 'edit_users' ) && get_current_user_id() !== $user->ID ) {
			return;
		}
		$can_manage = current_user_can( 'manage_options' );
		$plan       = WPSPK_Membership::get_plan( $user->ID );
		$override   = get_user_meta( $user->ID, WPSPK_Membership::META_OVERRIDE, true );
		?>
		<h2><?php esc_html_e( 'Membership plan', 'wp-stripe-plans-kit' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label><?php esc_html_e( 'Current plan', 'wp-stripe-plans-kit' ); ?></label></th>
				<td>
					<?php if ( $can_manage ) : ?>
						<select name="wpspk_plan">
							<?php foreach ( WPSPK_Plans::all() as $slug => $p ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( get_user_meta( $user->ID, WPSPK_Membership::META_KEY, true ), $slug ); ?>>
									<?php echo esc_html( $p['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Manually set the stored plan. Normally this is updated automatically by Stripe.', 'wp-stripe-plans-kit' ); ?></p>
					<?php else : ?>
						<strong><?php echo esc_html( WPSPK_Plans::get( $plan )['name'] ); ?></strong>
					<?php endif; ?>
				</td>
			</tr>
			<?php if ( $can_manage ) : ?>
			<tr>
				<th><label><?php esc_html_e( 'Override (comp / grant)', 'wp-stripe-plans-kit' ); ?></label></th>
				<td>
					<select name="wpspk_plan_override">
						<option value=""><?php esc_html_e( '— No override —', 'wp-stripe-plans-kit' ); ?></option>
						<?php foreach ( WPSPK_Plans::all() as $slug => $p ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $override, $slug ); ?>>
								<?php echo esc_html( $p['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Force a plan regardless of payment (e.g. staff, comped accounts). Equivalent of a VIP grant.', 'wp-stripe-plans-kit' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<?php
		wp_nonce_field( 'wpspk_user_plan', 'wpspk_user_plan_nonce' );
	}

	/**
	 * Save the per-user plan fields.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_user_field( $user_id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['wpspk_user_plan_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wpspk_user_plan_nonce'] ), 'wpspk_user_plan' ) ) {
			return;
		}

		if ( isset( $_POST['wpspk_plan'] ) ) {
			$slug = sanitize_key( wp_unslash( $_POST['wpspk_plan'] ) );
			if ( WPSPK_Plans::exists( $slug ) ) {
				WPSPK_Membership::set_plan( $user_id, $slug );
			}
		}

		if ( isset( $_POST['wpspk_plan_override'] ) ) {
			$ov = sanitize_key( wp_unslash( $_POST['wpspk_plan_override'] ) );
			if ( '' === $ov ) {
				delete_user_meta( $user_id, WPSPK_Membership::META_OVERRIDE );
			} elseif ( WPSPK_Plans::exists( $ov ) ) {
				update_user_meta( $user_id, WPSPK_Membership::META_OVERRIDE, $ov );
			}
		}
	}
}
