# WP Stripe Plans Kit

A lightweight, **dependency-free** WordPress toolkit for tiered membership plans, a plan-picker popup modal, feature gating, and native Stripe Checkout.

It is **not** a membership suite. There is no bloat, no page builder, no 40 add-ons. It's the clean, hookable foundation that most "free → starter → pro → vip" sites actually need — the part you'd otherwise rebuild from scratch every time.

```
free  →  starter  →  pro  →  vip        (define as many tiers as you like)
 lvl 0     lvl 1     lvl 2    lvl 3
```

- 🪶 **Zero dependencies.** No Composer, no Stripe PHP SDK. Talks to the Stripe REST API directly via `wp_remote_post()`.
- 🔐 **Secure by design.** Plans are only ever upgraded by a **signature-verified Stripe webhook**, never by trusting a browser redirect.
- 🎨 **Themeable popup modal** driven entirely by CSS variables. Drop it on any theme and recolor with two lines of CSS.
- 🧱 **One filter to define your whole plan ladder** (`wpspk_plans`).
- 🪝 **Hooks everywhere** — override a user's plan, gate features, comp accounts, react to upgrades.
- ♿ **Accessible** modal: focus trap, ESC-to-close, keyboard triggers, reduced-motion support.

---

## Why this exists

Every SaaS-style WordPress build re-implements the same three things: a plan hierarchy with cumulative feature access, a "pick your tier" popup, and a Stripe handoff that actually upgrades the user when payment clears. The existing options are either heavyweight membership plugins you have to fight, or abandoned gists. This kit packages just that pattern, cleanly, for developers.

## Requirements

- WordPress 5.8+
- PHP 7.4+
- A Stripe account (test mode works out of the box)

## Install

1. Copy the `wp-stripe-plans-kit` folder into `wp-content/plugins/` (or upload the zip).
2. Activate **WP Stripe Plans Kit**.
3. Go to **Settings → Stripe Plans Kit**, add your Stripe keys, and map each plan to a Stripe **Price ID**.
4. Add the webhook endpoint shown on that page to Stripe and paste the signing secret back in.

That's it — the default `free / starter / pro / vip` ladder is live.

## Quick start

Drop a plan picker button anywhere:

```php
<?php wpspk_upgrade_button( 'See plans' ); ?>
```

Show the current-plan banner on a dashboard:

```php
<?php wpspk_banner(); ?>
```

Gate a feature in a template:

```php
<?php if ( wpspk_can( 'analytics' ) ) : ?>
    <?php // …render the analytics widget… ?>
<?php else : ?>
    <?php echo wpspk_lock( 'analytics', $widget_html, array(
        'title'   => 'Analytics',
        'message' => 'Upgrade to Pro to see your numbers.',
    ) ); ?>
<?php endif; ?>
```

Shortcodes (for page builders / the block editor):

```
[wpspk_banner]
[wpspk_modal label="Upgrade"]
[wpspk_plans]                         <!-- inline pricing grid -->
[wpspk_gate feature="analytics" title="Analytics"]…premium content…[/wpspk_gate]
```

## Define your own plans

Override the entire ladder with one filter. Only list the features each tier **adds** — access is cumulative by level automatically.

```php
add_filter( 'wpspk_plans', function () {
    return array(
        'free' => array(
            'name' => 'Free', 'level' => 0, 'price' => '$0',
            'features' => array( 'basic_profile' ), 'purchasable' => false,
        ),
        'creator' => array(
            'name' => 'Creator', 'level' => 1, 'price' => '£12', 'period' => '/mo',
            'tagline' => 'For solo creators',
            'features' => array( 'uploads', 'custom_url' ),
        ),
        'studio' => array(
            'name' => 'Studio', 'level' => 2, 'price' => '£29', 'period' => '/mo',
            'tagline' => 'For small teams',
            'highlight' => true, 'badge' => 'Most popular',
            'features' => array( 'team_seats', 'analytics' ),
        ),
    );
} );
```

Give human labels to feature slugs shown on the cards:

```php
add_filter( 'wpspk_feature_labels', function ( $labels ) {
    return array(
        'uploads'    => 'Unlimited uploads',
        'custom_url' => 'Custom profile URL',
        'analytics'  => 'Advanced analytics',
    );
} );
```

## Comp / grant an account (the "VIP override")

Force a plan regardless of payment — staff, partners, lifetime accounts. Either set it per-user on the profile screen, or programmatically:

```php
add_filter( 'wpspk_user_plan', function ( $plan, $user_id ) {
    if ( user_can( $user_id, 'manage_options' ) ) {
        return 'vip'; // admins always get the top tier
    }
    return $plan;
}, 10, 2 );
```

## Public API

| Function | Returns | Purpose |
|---|---|---|
| `wpspk_get_plan( $user_id = null )` | `string` | Effective plan slug |
| `wpspk_get_plan_level( $user_id = null )` | `int` | Plan level |
| `wpspk_can( $feature, $user_id = null )` | `bool` | Feature access check |
| `wpspk_can_level( $min, $user_id = null )` | `bool` | Min-level / min-plan check |
| `wpspk_set_plan( $user_id, $slug )` | `bool` | Assign a plan |
| `wpspk_plans()` | `array` | All plan configs |
| `wpspk_lock( $feature, $html, $args )` | `string` | Gated-content wrapper |
| `wpspk_banner( $user_id = null )` | echoes | Current-plan banner |
| `wpspk_upgrade_button( $label, $class )` | echoes | Modal trigger button |

## Hooks

**Filters:** `wpspk_plans`, `wpspk_default_plan`, `wpspk_user_plan`, `wpspk_can`, `wpspk_can_upgrade`, `wpspk_feature_labels`, `wpspk_modal_plans`, `wpspk_modal_title`, `wpspk_modal_subtitle`, `wpspk_banner_message`, `wpspk_block_downgrade`, `wpspk_checkout_session_args`, `wpspk_subscription_ended_plan`, `wpspk_stripe_secret`.

**Actions:** `wpspk_loaded`, `wpspk_plan_changed`, `wpspk_checkout_completed`, `wpspk_subscription_ended`, `wpspk_stripe_event`.

```php
add_action( 'wpspk_checkout_completed', function ( $user_id, $plan, $session ) {
    // send a welcome email, provision something, etc.
}, 10, 3 );
```

## How the payment flow works

```
 Modal button ──▶ admin-ajax (wpspk_checkout)
                     │  creates a Stripe Checkout Session (server-side)
                     ▼
              Stripe hosted checkout  ──▶ user pays
                     │
                     ▼
        Stripe webhook ──▶ /wp-json/wpspk/v1/webhook
                     │  signature verified with hash_hmac
                     ▼
              wpspk_set_plan() upgrades the user
```

The browser redirect to your success URL is **only** for UX. The actual upgrade always comes from the verified webhook, so a user can't fake an upgrade by hitting the success URL directly.

## Theming the modal

Override any CSS variable in your theme:

```css
:root {
    --wpspk-accent: #0ea5e9;
    --wpspk-radius: 8px;
    --wpspk-tier-pro: #7c3aed;
}
```

Or override the template entirely by copying `templates/modal.php` to `your-theme/wp-stripe-plans-kit/modal.php`.

## Contributing

PRs welcome — see [CONTRIBUTING.md](CONTRIBUTING.md). Run `php -l` on changed files and keep the zero-dependency promise (no Composer runtime deps).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
