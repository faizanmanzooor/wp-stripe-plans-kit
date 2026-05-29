<?php
/**
 * Template Name: WPSPK Demo — Pricing Page
 *
 * A real, drop-in WordPress page template that exercises the whole kit:
 * a current-plan banner, the inline pricing grid, a feature-gated block, and
 * the popup-trigger button. Assign it to a Page in the editor, or copy the
 * relevant calls into your own template.
 *
 * It also shows how to reshape the default ladder into a believable product
 * using the `wpspk_plans` and `wpspk_feature_labels` filters. Move these two
 * add_filter() calls into your theme's functions.php for a permanent setup.
 *
 * @package WP_Stripe_Plans_Kit
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * 1. Define the plan ladder (a sample membership community).
 * ---------------------------------------------------------------------- */
add_filter(
	'wpspk_plans',
	function () {
		return array(
			'free'    => array(
				'name'        => 'Free',
				'level'       => 0,
				'price'       => '$0',
				'period'      => '',
				'tagline'     => 'Join the community',
				'features'    => array( 'community' ),
				'purchasable' => false,
			),
			'starter' => array(
				'name'     => 'Starter',
				'level'    => 1,
				'price'    => '$9',
				'period'   => '/mo',
				'tagline'  => 'For curious members',
				'features' => array( 'directory', 'newsletter' ),
			),
			'pro'     => array(
				'name'      => 'Pro',
				'level'     => 2,
				'price'     => '$29',
				'period'    => '/mo',
				'tagline'   => 'For active learners',
				'highlight' => true,
				'badge'     => 'Most Popular',
				'features'  => array( 'courses', 'workshops', 'priority' ),
			),
			'vip'     => array(
				'name'     => 'VIP',
				'level'    => 3,
				'price'    => '$99',
				'period'   => '/mo',
				'tagline'  => 'White-glove, everything in',
				'features' => array( 'coaching', 'featured' ),
			),
		);
	}
);

/* -------------------------------------------------------------------------
 * 2. Human labels for the feature slugs shown on the cards.
 * ---------------------------------------------------------------------- */
add_filter(
	'wpspk_feature_labels',
	function () {
		return array(
			'community'  => 'Community forum access',
			'directory'  => 'Member directory listing',
			'newsletter' => 'Monthly members newsletter',
			'courses'    => 'Full course library',
			'workshops'  => 'Live monthly workshops',
			'priority'   => 'Priority support',
			'coaching'   => '1-on-1 coaching call',
			'featured'   => 'Featured member profile',
		);
	}
);

get_header();
?>

<main class="wpspk-demo" style="max-width:1040px;margin:0 auto;padding:48px 20px;">

	<header style="text-align:center;margin-bottom:32px;">
		<h1 style="margin:0 0 8px;">Membership plans</h1>
		<p style="color:#6b7280;margin:0;">Pick the tier that fits. Upgrade or cancel any time.</p>
	</header>

	<?php
	// Current-plan banner (only meaningful for logged-in users).
	if ( is_user_logged_in() ) {
		wpspk_banner();
		echo '<div style="height:24px;"></div>';
	}
	?>

	<!-- Inline pricing grid -->
	<?php echo do_shortcode( '[wpspk_plans]' ); ?>

	<!-- A feature-gated teaser block -->
	<section style="margin-top:48px;">
		<h2>Members-only resource</h2>
		<?php
		$premium = '<div style="padding:24px;background:#f8fafc;border-radius:12px;">'
			. '<h3 style="margin-top:0;">The 2026 Creator Playbook (PDF)</h3>'
			. '<p>A 60-page deep dive available to Pro members and above.</p>'
			. '<a class="wpspk-btn wpspk-btn--ghost" href="#">Download</a>'
			. '</div>';

		echo wpspk_lock(
			'courses',
			$premium,
			array(
				'title'   => 'Pro members only',
				'message' => 'Upgrade to Pro to download the playbook.',
			)
		);
		?>
	</section>

	<!-- Standalone popup trigger -->
	<p style="text-align:center;margin-top:40px;">
		<?php wpspk_upgrade_button( 'Compare all plans' ); ?>
	</p>

</main>

<?php
get_footer();
