=== WP Stripe Plans Kit ===
Contributors: faizanmedia
Tags: stripe, membership, plans, pricing, paywall, subscriptions, feature gating
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, dependency-free toolkit for tiered plans, a plan-picker popup, feature gating, and native Stripe Checkout. Built for developers.

== Description ==

WP Stripe Plans Kit gives developers the reusable core of a "free → starter → pro → vip" site without the bloat of a full membership suite:

* Define your entire plan ladder with one filter.
* Cumulative feature access by level.
* A themeable, accessible plan-picker popup modal.
* Feature gating via a function, a wrapper, or a shortcode.
* Native Stripe Checkout — no Composer, no Stripe SDK.
* A signature-verified webhook that is the only thing that upgrades a user.

It is intentionally small and hookable. Use it as a foundation, not a kitchen sink.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` and activate it.
2. Go to Settings → Stripe Plans Kit.
3. Add your Stripe keys and map each plan to a Stripe Price ID.
4. Add the shown webhook endpoint in Stripe and paste back the signing secret.

== Frequently Asked Questions ==

= Does it require Composer or the Stripe PHP SDK? =
No. It calls the Stripe REST API directly and verifies webhooks with hash_hmac.

= Can a user fake an upgrade by visiting the success URL? =
No. Plans are only changed by the signature-verified webhook.

= Can I define more or fewer tiers? =
Yes. Use the `wpspk_plans` filter to define any number of tiers.

== Changelog ==

= 1.0.0 =
* Initial release.
