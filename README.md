# Laravel Subscriptions

Subscription lifecycle and feature entitlement for Laravel SaaS applications. This package owns **state** (who has what, for how long, used how much) but not **money** (no payment provider integration in v1).

## Features

- Service-layer architecture (models are dumb data carriers)
- Atomic, idempotent feature consumption with row-level locking
- Real lifecycle state machine: `trialing`, `active`, `grace`, `paused`, `canceled`, `ended`
- Immutable audit log of every state change
- First-class addons with their own SKUs
- Multiple parallel subscriptions per subscriber via slug
- Feature taxonomy: `boolean`, `metered`, `quota` (+ `rate_limit` stub for v1.1)
- Events catalog for future billing driver integration
- Blade directives, middleware, and Gate integration

## Requirements

- PHP ^8.3
- Laravel ^11.0 or ^12.0
- MySQL 8.0+ or PostgreSQL 14+

## Installation

```bash
composer require saba/laravel-subscriptions
```

Publish and run migrations:

```bash
php artisan vendor:publish --tag="subscriptions-migrations"
php artisan migrate
```

Optionally publish the config:

```bash
php artisan vendor:publish --tag="subscriptions-config"
```

## Configuration

The config file (`config/subscriptions.php`) lets you customize table names, model classes, defaults, tick schedule, audit settings, and cache TTL.

## Quick Start

### 1. Prepare your User model

```php
use Saba\Subscriptions\Concerns\HasSubscriptions;
use Saba\Subscriptions\Contracts\Subscribable;

class User extends Authenticatable implements Subscribable
{
    use HasSubscriptions;
}
```

### 2. Define plans and features

```php
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Enums\BillingInterval;

$plan = Plan::create([
    'slug' => 'pro',
    'name' => 'Pro Plan',
    'amount' => 2999, // cents
    'currency' => 'USD',
    'billing_interval' => BillingInterval::Month,
    'billing_interval_count' => 1,
    'trial_days' => 14,
    'grace_days' => 3,
]);

$feature = Feature::create([
    'slug' => 'api-calls',
    'name' => 'API Calls',
    'type' => FeatureType::Metered,
]);

PlanFeature::create([
    'plan_id' => $plan->id,
    'feature_id' => $feature->id,
    'included_quantity' => 10000,
]);
```

### 3. Subscribe a user

```php
// Via the trait (one-line proxy to the service layer)
$subscription = $user->subscribeTo($plan);

// Or via the service layer directly
$subscription = app(SubscriptionManager::class)->subscribe($user, $plan);

// Or via the facade
$subscription = Subscriptions::subscribe($user, $plan);
```

### 4. Check entitlements

```php
// Can the user use a feature?
$user->canUseFeature('api-calls');

// Via Gate
$user->can('feature.api-calls');

// Via the resolver
app(EntitlementResolver::class)->can($subscription, 'api-calls');
```

### 5. Consume features

```php
// Via the trait
$result = $user->consume('api-calls', amount: 1, idempotencyKey: 'req-123');

// Or via the service
$result = app(FeatureConsumer::class)->consume($subscription, 'api-calls', 1, 'req-123');

$result->success;      // true
$result->deduplicated; // false (true if idempotency key was seen before)
$result->remaining;    // 9999
```

## Working with Addons

```php
use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Enums\AddonType;

$addon = Addon::create([
    'slug' => 'extra-api-calls',
    'name' => 'Extra API Calls',
    'type' => AddonType::Recurring,
    'amount' => 999,
]);

// Attach to a subscription
app(AddonManager::class)->attach($subscription, $addon);

// Addon features are automatically merged into entitlement totals
```

## Lifecycle State Machine

```
(none) --subscribe(trial)--> trialing --renew--> active
(none) --subscribe()-------> active

active --renew----------> active
active --cancel---------> canceled --tick(period_end)--> ended
active --cancel(now)----> ended
active --pause----------> paused --resume--> active
active --changePlan-----> active
active --tick(period_end, grace_days>0)--> grace --renew--> active
active --tick(period_end, grace_days=0)--> ended

trialing --renew--------> active
trialing --tick(trial_end)--> ended
trialing --cancel-------> canceled
trialing --cancel(now)--> ended

grace --tick(grace_end)--> ended
canceled --uncancel-----> active
paused --cancel(now)----> ended
ended ----> (terminal, no transitions)
```

Every transition:
- Runs inside a database transaction
- Validates via `StateTransition::resolve()`
- Writes an audit row
- Dispatches an event after commit

## Events

All events are dispatched via `DB::afterCommit()`:

| Event | Payload |
|-------|---------|
| `SubscriptionStarted` | subscription |
| `SubscriptionRenewed` | subscription, previousPeriodEnd, newPeriodEnd |
| `SubscriptionCanceled` | subscription, immediately |
| `SubscriptionUncanceled` | subscription |
| `SubscriptionPaused` | subscription |
| `SubscriptionResumed` | subscription, pausedSeconds |
| `SubscriptionEnded` | subscription, reason |
| `SubscriptionPlanChanged` | subscription, previousPlan, newPlan |
| `TrialEnded` | subscription, convertedToActive |
| `GraceEntered` | subscription |
| `GraceExpired` | subscription |
| `FeatureConsumed` | subscription, feature, amount, consumption |
| `AddonAttached` | subscription, addon, item |
| `AddonDetached` | subscription, addon |

## Blade Directives

```blade
@subscribed
    You have an active subscription.
@endsubscribed

@subscribed('main')
    You have a "main" subscription.
@endsubscribed

@feature('uploads')
    You can upload files.
@endfeature

@notfeature('uploads')
    Upgrade to upload files.
@endnotfeature
```

## Middleware

```php
// Require any active subscription
Route::middleware('subscription')->group(function () { ... });

// Require subscription with specific slug
Route::middleware('subscription:main')->group(function () { ... });

// Require a specific feature
Route::middleware('feature:uploads')->group(function () { ... });
```

## Scheduled Lifecycle Tick

The `subs:tick` command processes lifecycle transitions (trial expiry, grace periods, cancellation windows). It's automatically scheduled hourly when `config('subscriptions.tick.enabled')` is true.

```bash
php artisan subs:tick
php artisan subs:tick --dry-run
```

## Testing

```bash
composer test          # Run tests
composer analyse       # PHPStan level 8
composer format        # Laravel Pint
```

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
