# Changelog

All notable changes to `laravel-subscriptions` will be documented in this file.

## v1.0.0

- Service-layer architecture with `SubscriptionManager`, `FeatureConsumer`, `EntitlementResolver`, `AddonManager`, `LifecycleTicker`, and `AuditLogger`
- Lifecycle state machine: trialing, active, grace, paused, canceled, ended
- Atomic, idempotent feature consumption with `SELECT ... FOR UPDATE` row locking
- Feature taxonomy: boolean, metered, quota (rate_limit stubbed for v1.1)
- First-class addons with polymorphic subscription items
- Multiple parallel subscriptions per subscriber via slug
- Immutable audit log of every state change
- 14-event catalog dispatched via `DB::afterCommit()`
- `HasSubscriptions` trait for subscriber models
- Blade directives: `@subscribed`, `@feature`, `@notfeature`
- Middleware: `subscription`, `feature`
- Gate integration: `$user->can('feature.uploads')`
- `subs:tick` Artisan command for scheduled lifecycle transitions
- Fully configurable table names, model classes, and defaults
- PHPStan level 8 clean, Laravel Pint formatted
