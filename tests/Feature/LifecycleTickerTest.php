<?php

declare(strict_types=1);

use Carbon\Carbon;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Services\LifecycleTicker;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->ticker = app(LifecycleTicker::class);
    $this->manager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('tick transitions trialing subscriptions whose trial_ends_at has passed', function () {
    $plan = Plan::factory()->create(['trial_days' => 7]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    expect($subscription->status)->toBe(SubscriptionStatus::Trialing);

    // Tick at a time after the trial ends
    $futureDate = Carbon::now()->addDays(8);
    $result = $this->ticker->tick($futureDate);

    expect($result->trialingExpired)->toBe(1);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Ended);
});

it('tick transitions active subscriptions to grace when period_end passes and grace_days > 0', function () {
    $plan = Plan::factory()->create(['grace_days' => 5, 'trial_days' => 0]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    expect($subscription->status)->toBe(SubscriptionStatus::Active);

    // Tick at a time after the period ends
    $futureDate = $subscription->current_period_end->copy()->addDay();
    $result = $this->ticker->tick($futureDate);

    expect($result->enteredGrace)->toBe(1);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Grace)
        ->and($subscription->grace_ends_at)->not->toBeNull();
});

it('tick transitions active subscriptions to ended when period_end passes and grace_days = 0', function () {
    $plan = Plan::factory()->create(['grace_days' => 0, 'trial_days' => 0]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    expect($subscription->status)->toBe(SubscriptionStatus::Active);

    // Tick at a time after the period ends
    $futureDate = $subscription->current_period_end->copy()->addDay();
    $result = $this->ticker->tick($futureDate);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Ended);
});

it('tick transitions grace subscriptions to ended when grace_ends_at passes', function () {
    $plan = Plan::factory()->create(['grace_days' => 3, 'trial_days' => 0]);

    $subscription = $this->manager->subscribe($this->user, $plan);

    // Manually enter grace period
    $this->manager->enterGrace($subscription);
    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Grace);

    // Tick at a time after grace ends
    $futureDate = $subscription->grace_ends_at->copy()->addDay();
    $result = $this->ticker->tick($futureDate);

    expect($result->graceExpired)->toBe(1);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Ended);
});

it('tick transitions canceled subscriptions to ended when current_period_end passes', function () {
    $plan = Plan::factory()->create(['trial_days' => 0]);

    $subscription = $this->manager->subscribe($this->user, $plan);
    $this->manager->cancel($subscription);
    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Canceled);

    // Tick at a time after the period ends
    $futureDate = $subscription->current_period_end->copy()->addDay();
    $result = $this->ticker->tick($futureDate);

    expect($result->canceledEnded)->toBe(1);

    $subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Ended);
});

it('tick processes batches of the configured size', function () {
    // Set a small batch size
    config()->set('subscriptions.tick.batch_size', 2);

    $plan = Plan::factory()->create(['trial_days' => 7]);

    // Create 5 trialing subscriptions that have expired
    for ($i = 0; $i < 5; $i++) {
        $user = User::create([
            'name' => "User {$i}",
            'email' => "user{$i}@example.com",
            'password' => 'secret',
        ]);
        $this->manager->subscribe($user, $plan);
    }

    $trialingCount = Subscription::where('status', SubscriptionStatus::Trialing)->count();
    expect($trialingCount)->toBe(5);

    // Tick in the future
    $futureDate = Carbon::now()->addDays(8);
    $result = $this->ticker->tick($futureDate);

    expect($result->trialingExpired)->toBe(5);

    $endedCount = Subscription::where('status', SubscriptionStatus::Ended)->count();
    expect($endedCount)->toBe(5);
});
