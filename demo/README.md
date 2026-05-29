# Demo

Two ways to see the kit in action.

## 1. `standalone.html` — no WordPress required

Open `standalone.html` directly in a browser. It loads the **real** shipped
stylesheet (`../assets/css/wpspk.css`), so the banner, pricing grid, locked
block, and popup modal all look exactly as they would on a live site. The
checkout button is shimmed to a toast (there's no server to talk to here).

Great for tweaking CSS variables and taking screenshots for your README.

## 2. `pricing-page.php` — the real thing inside WordPress

A drop-in page template. To use it:

1. Copy `pricing-page.php` into your **active theme** folder (or a child theme).
2. In the WordPress admin, create a new Page and, under **Page Attributes →
   Template**, choose **"WPSPK Demo — Pricing Page"**.
3. Publish and visit the page.

It demonstrates, with live data:

- `wpspk_banner()` — the current-plan banner (logged-in users).
- `[wpspk_plans]` — the inline pricing grid.
- `wpspk_lock()` — a Pro-gated download block.
- `wpspk_upgrade_button()` — a standalone popup trigger.

It also shows how to reshape the default ladder into a real product using the
`wpspk_plans` and `wpspk_feature_labels` filters. For a permanent setup, move
those two `add_filter()` calls from the top of the template into your theme's
`functions.php`.

> The two files share the **same sample config** (a membership community with
> Free / Starter / Pro / VIP), so the standalone preview matches what the PHP
> template renders.
