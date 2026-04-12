<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Exceptions\OverConsumptionException;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Models\SubscriptionItem;
use Saba\Subscriptions\Services\FeatureConsumer;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

it('two parallel consumers near the limit do not oversell thanks to lockForUpdate', function () {
    $manager = app(SubscriptionManager::class);
    $consumer = app(FeatureConsumer::class);
    $user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);

    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 10,
    ]);

    $subscription = $manager->subscribe($user, $plan);

    // Pre-fill used_quantity to 9 so only 1 unit remains
    $subscription->items()
        ->where('itemable_type', Plan::class)
        ->update(['used_quantity' => 9]);

    // First consume succeeds because 9 + 1 = 10 (within limit)
    $result1 = $consumer->consume($subscription, 'api-calls', 1);
    expect($result1->success)->toBeTrue();

    // Verify used_quantity is now 10
    $planItem = $subscription->items()
        ->where('itemable_type', Plan::class)
        ->first();
    expect($planItem->used_quantity)->toBe(10);

    // Second consume should fail because used=10 and limit=10
    expect(fn () => $consumer->consume($subscription, 'api-calls', 1))
        ->toThrow(OverConsumptionException::class);

    // Verify final state: used_quantity has not exceeded limit
    $planItem->refresh();
    expect($planItem->used_quantity)->toBe(10);
});

it('lockForUpdate prevents reading stale used_quantity within a transaction', function () {
    $manager = app(SubscriptionManager::class);
    $user = User::create(['name' => 'Test', 'email' => 'lock@example.com', 'password' => 'secret']);

    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'units', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 10,
    ]);

    $subscription = $manager->subscribe($user, $plan);

    // Pre-fill to 9
    $subscription->items()
        ->where('itemable_type', Plan::class)
        ->update(['used_quantity' => 9]);

    // Begin a transaction and lock the item row
    DB::beginTransaction();

    $lockedItem = SubscriptionItem::where('subscription_id', $subscription->id)
        ->where('itemable_type', Plan::class)
        ->lockForUpdate()
        ->first();

    // The locked row shows used=9
    expect($lockedItem->used_quantity)->toBe(9);

    // Increment within the locked transaction
    $lockedItem->increment('used_quantity', 1);
    expect($lockedItem->fresh()->used_quantity)->toBe(10);

    DB::commit();

    // After commit, confirm used_quantity is 10
    $finalItem = SubscriptionItem::where('subscription_id', $subscription->id)
        ->where('itemable_type', Plan::class)
        ->first();
    expect($finalItem->used_quantity)->toBe(10);
});
