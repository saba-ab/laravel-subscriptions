<?php

declare(strict_types=1);

use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Exceptions\FeatureNotEntitledException;
use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\AddonFeature;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Services\AddonManager;
use Saba\Subscriptions\Services\EntitlementResolver;
use Saba\Subscriptions\Services\FeatureConsumer;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->resolver = app(EntitlementResolver::class);
    $this->manager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('resolving a feature in the plan returns its included_quantity', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $entitlement = $this->resolver->resolve($subscription, $feature);

    expect($entitlement->limit)->toBe(100)
        ->and($entitlement->used)->toBe(0)
        ->and($entitlement->remaining())->toBe(100);
});

it('resolving a feature with attached addons sums quantities', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $addon = Addon::factory()->create();
    AddonFeature::create([
        'addon_id' => $addon->id,
        'feature_id' => $feature->id,
        'included_quantity' => 50,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    app(AddonManager::class)->attach($subscription, $addon);

    $entitlement = $this->resolver->resolve($subscription, $feature);

    expect($entitlement->limit)->toBe(150)
        ->and($entitlement->remaining())->toBe(150);
});

it('resolving an unlimited addon makes the feature unlimited even if the plan caps it', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
        'is_unlimited' => false,
    ]);

    $addon = Addon::factory()->create();
    AddonFeature::create([
        'addon_id' => $addon->id,
        'feature_id' => $feature->id,
        'included_quantity' => 0,
        'is_unlimited' => true,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    app(AddonManager::class)->attach($subscription, $addon);

    $entitlement = $this->resolver->resolve($subscription, $feature);

    expect($entitlement->isUnlimited)->toBeTrue()
        ->and($entitlement->remaining())->toBe(PHP_INT_MAX);
});

it('resolving a feature not in plan or addons throws FeatureNotEntitledException', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'premium', 'type' => FeatureType::Metered]);
    // No PlanFeature and no addon

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->resolver->resolve($subscription, $feature);
})->throws(FeatureNotEntitledException::class);

it('resolving caches results within the request', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    // First call populates the cache
    $entitlement1 = $this->resolver->resolve($subscription, $feature);

    // Manually change the database behind the resolver's back
    PlanFeature::where('plan_id', $plan->id)
        ->where('feature_id', $feature->id)
        ->update(['included_quantity' => 200]);

    // Second call should return cached result (still 100, not 200)
    $entitlement2 = $this->resolver->resolve($subscription, $feature);

    expect($entitlement2->limit)->toBe(100);
});

it('cache invalidates after a consumption', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $consumer = app(FeatureConsumer::class);

    // Resolve once to populate cache
    $entitlement1 = $this->resolver->resolve($subscription, $feature);
    expect($entitlement1->used)->toBe(0);

    // Consume triggers cache invalidation
    $consumer->consume($subscription, 'api-calls', 10);

    // After invalidation, resolver should see the updated used_quantity
    $entitlement2 = $this->resolver->resolve($subscription, $feature);
    expect($entitlement2->used)->toBe(10)
        ->and($entitlement2->remaining())->toBe(90);
});
