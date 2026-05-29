# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/) and this project adheres to
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-05-29
### Added
- Plan hierarchy with integer levels and cumulative feature access (`wpspk_plans` filter).
- Effective-plan resolution with manual + programmatic override (`wpspk_user_plan`).
- Plan-picker popup modal (themeable, accessible) plus inline `[wpspk_plans]` grid.
- Feature gating via `wpspk_can()`, `wpspk_lock()`, and `[wpspk_gate]`.
- Current-plan banner component and `[wpspk_banner]` shortcode.
- Dependency-free Stripe Checkout Session creation over the REST API.
- Signature-verified Stripe webhook endpoint (`/wp-json/wpspk/v1/webhook`).
- Admin settings page: Stripe keys, test/live mode, checkout mode, plan→price mapping.
- Per-user plan + override controls on the profile screen.
- Public template-tag API and extensive action/filter hooks.
