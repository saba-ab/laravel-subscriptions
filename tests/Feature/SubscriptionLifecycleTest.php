<?php

declare(strict_types=1);

use Carbon\Carbon;
use Saba\Subscriptions\Enums\BillingInterval;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Exceptions\DuplicateSubscriptionSlugException;
use Saba\Subscriptions\Exceptions\InvalidStateTransitionException;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\SubscriptionEvent;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->manager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('creates an active subscription without trial', function () {
    $plan = Plan::factory()->create(['trial_days' => 0]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->trial_ends_at)->toBeNull()
        ->and($subscription->plan_id)->toBe($plan->id)
        ->and($subscription->slug)->toBe('default');
});

it('creates a trialing subscription with trial_days', function () {
    $plan = Plan::factory()->create(['trial_days' => 14]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    expect($subscription->status)->toBe(SubscriptionStatus::Trialing)
        ->and($subscription->trial_ends_at)->not->toBeNull();
});

it('throws DuplicateSubscriptionSlugException when subscribing twice with the same slug', function () {
    $plan = Plan::factory()->create();

    $this->manager->subscribe($this->user, $plan, 'default');
    $this->manager->subscribe($this->user, $plan, 'default');
})->throws(DuplicateSubscriptionSlugException::class);

it('allows subscribing twice with different slugs', function () {
    $plan = Plan::factory()->create();

    $sub1 = $this->manager->subscribe($this->user, $plan, 'primary');
    $sub2 = $this->manager->subscribe($this->user, $plan, 'secondary');

    expect($sub1->slug)->toBe('primary')
        ->and($sub2->slug)->toBe('secondary')
        ->and($sub1->id)->not->toBe($sub2->id);
});

it('allows subscribing with the same slug after the previous subscription ended', function () {
    $plan = Plan::factory()->create();

    $sub1 = $this->manager->subscribe($this->user, $plan, 'default');
    $this->manager->cancel($sub1, immediately: true);

    $sub2 = $this->manager->subscribe($this->user, $plan, 'default');

    expect($sub2->status)->toBe(SubscriptionStatus::Active)
        ->and($sub2->id)->not->toBe($sub1->id);
});

it('renew rolls the period forward by the billing interval', function () {
    $plan = Plan::factory()->create([
        'billing_interval' => BillingInterval::Month,
        'billing_interval_count' => 1,
    ]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $originalPeriodEnd = $subscription->current_period_end->copy();

    $renewed = $this->manager->renew($subscription);

    expect($renewed->status)->toBe(SubscriptionStatus::Active)
        ->and($renewed->current_period_start->toDateString())
        ->toBe($originalPeriodEnd->toDateString())
        ->and($renewed->current_period_end->gt($originalPeriodEnd))->toBeTrue();
});

it('renew on a trialing subscription transitions to active', function () {
    $plan = Plan::factory()->create(['trial_days' => 14]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    expect($subscription->status)->toBe(SubscriptionStatus::Trialing);

    $renewed = $this->manager->renew($subscription);

    expect($renewed->status)->toBe(SubscriptionStatus::Active)
        ->and($renewed->trial_ends_at)->toBeNull();
});

it('cancel without immediately keeps status as canceled', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $canceled = $this->manager->cancel($subscription);

    expect($canceled->status)->toBe(SubscriptionStatus::Canceled)
        ->and($canceled->canceled_at)->not->toBeNull()
        ->and($canceled->ends_at)->toBeNull();
});

it('cancel with immediately transitions straight to ended', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $canceled = $this->manager->cancel($subscription, immediately: true);

    expect($canceled->status)->toBe(SubscriptionStatus::Ended)
        ->and($canceled->canceled_at)->not->toBeNull()
        ->and($canceled->ends_at)->not->toBeNull();
});

it('uncancel during cancellation window restores active status', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $this->manager->cancel($subscription);
    expect($subscription->status)->toBe(SubscriptionStatus::Canceled);

    $restored = $this->manager->uncancel($subscription);

    expect($restored->status)->toBe(SubscriptionStatus::Active)
        ->and($restored->canceled_at)->toBeNull();
});

it('pause sets paused_at and transitions to paused', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $paused = $this->manager->pause($subscription);

    expect($paused->status)->toBe(SubscriptionStatus::Paused)
        ->and($paused->paused_at)->not->toBeNull();
});

it('resume clears paused_at and extends period_end by the paused duration', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $originalPeriodEnd = $subscription->current_period_end->copy();

    Carbon::setTestNow(now());
    $this->manager->pause($subscription);

    // Simulate 2 days of being paused
    Carbon::setTestNow(now()->addDays(2));
    $resumed = $this->manager->resume($subscription);

    expect($resumed->status)->toBe(SubscriptionStatus::Active)
        ->and($resumed->paused_at)->toBeNull()
        ->and($resumed->current_period_end->gt($originalPeriodEnd))->toBeTrue();

    Carbon::setTestNow();
});

it('changePlan updates plan_id and resets used_quantity to 0', function () {
    $plan1 = Plan::factory()->create();
    $plan2 = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan1);

    // Simulate some usage on the plan item
    $subscription->items()
        ->where('itemable_type', Plan::class)
        ->update(['used_quantity' => 50]);

    $changed = $this->manager->changePlan($subscription, $plan2);

    expect($changed->plan_id)->toBe($plan2->id);

    $planItem = $changed->items()
        ->where('itemable_type', Plan::class)
        ->where('itemable_id', $plan2->id)
        ->first();

    expect($planItem->used_quantity)->toBe(0);
});

it('every state transition writes a subscription_events row', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);

    $eventsCount = SubscriptionEvent::where('subscription_id', $subscription->id)->count();
    expect($eventsCount)->toBeGreaterThanOrEqual(1);

    $this->manager->cancel($subscription);

    $eventsAfterCancel = SubscriptionEvent::where('subscription_id', $subscription->id)->count();
    expect($eventsAfterCancel)->toBeGreaterThan($eventsCount);
});

it('an invalid transition throws InvalidStateTransitionException', function () {
    $plan = Plan::factory()->create();

    $subscription = $this->manager->subscribe($this->user, $plan);
    $this->manager->cancel($subscription, immediately: true);

    // Ended subscription cannot be paused
    $this->manager->pause($subscription);
})->throws(InvalidStateTransitionException::class);
