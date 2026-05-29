# Contributing to WP Stripe Plans Kit

Thanks for helping out! This project stays deliberately small. Before opening a PR, please read the design principles below — features that contradict them are unlikely to be merged.

## Design principles

1. **Zero runtime dependencies.** No Composer packages, no Stripe SDK. If you need to call Stripe, use `WPSPK_Stripe::request()` (a thin `wp_remote_post` wrapper).
2. **The webhook is the source of truth.** Never upgrade a user from a browser request. Plan changes that involve money happen in `class-webhook.php` after signature verification.
3. **Everything is filterable.** New behaviour should be overridable via a documented hook rather than hard-coded.
4. **Themeable, not opinionated.** Default styles must be neutral and driven by CSS variables.
5. **Accessibility is not optional.** Keep the modal keyboard-navigable and screen-reader friendly.

## Getting set up

- A local WordPress (e.g. `wp-env`, LocalWP, or Docker).
- The [Stripe CLI](https://stripe.com/docs/stripe-cli) for forwarding webhooks during development:
  ```
  stripe listen --forward-to https://your-local-site.test/wp-json/wpspk/v1/webhook
  ```

## Before you push

- `php -l` passes on every changed file.
- Code follows [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/). PHPCS config is in `phpcs.xml.dist` if present.
- All user-facing strings use the `wp-stripe-plans-kit` text domain.
- All output is escaped; all input is sanitized and nonce-checked.
- New hooks are documented in `README.md`.

## Reporting security issues

Please do **not** open a public issue for security problems. Email the maintainer listed in the plugin header instead.

## Commit / PR style

- One logical change per PR.
- Reference the issue number where relevant.
- Update `CHANGELOG.md` under an `## [Unreleased]` heading.
