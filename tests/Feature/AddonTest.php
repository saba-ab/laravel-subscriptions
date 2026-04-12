<?php

declare(strict_types=1);

use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\AddonFeature;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Models\SubscriptionItem;
use Saba\Subscriptions\Services\AddonManager;
use Saba\Subscriptions\Services\EntitlementResolver;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->addonManager = app(AddonManager::class);
    $this->subManager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('attaching an addon creates a subscription_item', function () {
    $plan = Plan::factory()->create();
    $addon = Addon::factory()->create();

    $subscription = $this->subManager->subscribe($this->user, $plan);

    $item = $this->addonManager->attach($subscription, $addon);

    expect($item)->toBeInstanceOf(SubscriptionItem::class)
        ->and($item->itemable_type)->toBe(Addon::class)
        ->and($item->itemable_id)->toBe($addon->id)
        ->and($item->subscription_id)->toBe($subscription->id);

    // Verify it exists in the database
    $addonItems = $subscription->items()
        ->where('itemable_type', Addon::class)
        ->where('itemable_id', $addon->id)
        ->count();
    expect($addonItems)->toBe(1);
});

it('detaching an addon removes the item', function () {
    $plan = Plan::factory()->create();
    $addon = Addon::factory()->create();

    $subscription = $this->subManager->subscribe($this->user, $plan);
    $this->addonManager->attach($subscription, $addon);

    $this->addonManager->detach($subscription, $addon);

    $addonItems = $subscription->items()
        ->where('itemable_type', Addon::class)
        ->where('itemable_id', $addon->id)
        ->count();
    expect($addonItems)->toBe(0);
});

it('addon features count toward the entitlement total', function () {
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

    $subscription = $this->subManager->subscribe($this->user, $plan);
    $this->addonManager->attach($subscription, $addon);

    $resolver = app(EntitlementResolver::class);
    $entitlement = $resolver->resolve($subscription, $feature);

    // Plan gives 100 + addon gives 50 = 150 total
    expect($entitlement->limit)->toBe(150);
});

it('a gifted addon is marked in metadata', function () {
    $plan = Plan::factory()->create();
    $addon = Addon::factory()->create();

    $subscription = $this->subManager->subscribe($this->user, $plan);
    $item = $this->addonManager->gift($subscription, $addon);

    expect($item->metadata)->toBeArray()
        ->and($item->metadata['gifted'])->toBeTrue();
});

it('detaching an addon does not affect the plan item', function () {
    $plan = Plan::factory()->create();
    $addon = Addon::factory()->create();

    $subscription = $this->subManager->subscribe($this->user, $plan);
    $this->addonManager->attach($subscription, $addon);

    // Count plan items before detach
    $planItemsBefore = $subscription->items()
        ->where('itemable_type', Plan::class)
        ->count();

    $this->addonManager->detach($subscription, $addon);

    // Plan items should be unchanged
    $planItemsAfter = $subscription->items()
        ->where('itemable_type', Plan::class)
        ->count();

    expect($planItemsAfter)->toBe($planItemsBefore)
        ->and($planItemsAfter)->toBeGreaterThanOrEqual(1);
});
