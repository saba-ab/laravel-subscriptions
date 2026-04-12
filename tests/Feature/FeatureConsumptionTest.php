<?php

declare(strict_types=1);

use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Exceptions\FeatureNotEntitledException;
use Saba\Subscriptions\Exceptions\OverConsumptionException;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\FeatureConsumption;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Services\FeatureConsumer;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->consumer = app(FeatureConsumer::class);
    $this->manager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('consuming a metered feature within limits succeeds and increments used_quantity', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $result = $this->consumer->consume($subscription, 'api-calls', 5);

    expect($result->success)->toBeTrue()
        ->and($result->deduplicated)->toBeFalse()
        ->and($result->remaining)->toBe(95);

    $planItem = $subscription->items()->where('itemable_type', Plan::class)->first();
    expect($planItem->used_quantity)->toBe(5);
});

it('consuming past the limit throws OverConsumptionException', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 10,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->consumer->consume($subscription, 'api-calls', 11);
})->throws(OverConsumptionException::class);

it('consuming past the limit on a postpaid feature succeeds', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 10,
        'is_postpaid' => true,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $result = $this->consumer->consume($subscription, 'api-calls', 15);

    expect($result->success)->toBeTrue();
});

it('consuming an unlimited feature always succeeds', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'storage', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 0,
        'is_unlimited' => true,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $result = $this->consumer->consume($subscription, 'storage', 999999);

    expect($result->success)->toBeTrue()
        ->and($result->remaining)->toBe(PHP_INT_MAX);
});

it('consuming a boolean feature does not write a consumption row', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'dark-mode', 'type' => FeatureType::Boolean]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 0,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $result = $this->consumer->consume($subscription, 'dark-mode');

    expect($result->success)->toBeTrue()
        ->and($result->consumption)->toBeNull();

    $consumptionCount = FeatureConsumption::where('subscription_id', $subscription->id)
        ->where('feature_id', $feature->id)
        ->count();
    expect($consumptionCount)->toBe(0);
});

it('setQuota overwrites used_quantity', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'seats', 'type' => FeatureType::Quota]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 50,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->consumer->consume($subscription, 'seats', 10);
    $result = $this->consumer->setQuota($subscription, 'seats', 25);

    expect($result->success)->toBeTrue()
        ->and($result->remaining)->toBe(25);

    $planItem = $subscription->items()->where('itemable_type', Plan::class)->first();
    expect($planItem->used_quantity)->toBe(25);
});

it('refund decrements used_quantity', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->consumer->consume($subscription, 'api-calls', 20);
    $result = $this->consumer->refund($subscription, 'api-calls', 5);

    expect($result->success)->toBeTrue()
        ->and($result->remaining)->toBe(85);

    $planItem = $subscription->items()->where('itemable_type', Plan::class)->first();
    expect($planItem->used_quantity)->toBe(15);
});

it('refund below zero throws an exception', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->consumer->consume($subscription, 'api-calls', 5);
    $this->consumer->refund($subscription, 'api-calls', 10);
})->throws(InvalidArgumentException::class);

it('consuming with the same idempotency key twice returns deduplicated and does not double-increment', function () {
    $plan = Plan::factory()->create();
    $feature = Feature::factory()->create(['slug' => 'api-calls', 'type' => FeatureType::Metered]);
    PlanFeature::create([
        'plan_id' => $plan->id,
        'feature_id' => $feature->id,
        'included_quantity' => 100,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $result1 = $this->consumer->consume($subscription, 'api-calls', 5, 'unique-key-123');
    expect($result1->deduplicated)->toBeFalse();

    $result2 = $this->consumer->consume($subscription, 'api-calls', 5, 'unique-key-123');
    expect($result2->deduplicated)->toBeTrue();

    $planItem = $subscription->items()->where('itemable_type', Plan::class)->first();
    expect($planItem->used_quantity)->toBe(5);
});

it('consuming a feature not in the plan throws FeatureNotEntitledException', function () {
    $plan = Plan::factory()->create();
    Feature::factory()->create(['slug' => 'premium-feature', 'type' => FeatureType::Metered]);
    // Deliberately do NOT create a PlanFeature

    $subscription = $this->manager->subscribe($this->user, $plan);

    $this->consumer->consume($subscription, 'premium-feature', 1);
})->throws(FeatureNotEntitledException::class);
