<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\SubscriptionEvent;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Tests\Fixtures\User;

beforeEach(function () {
    $this->manager = app(SubscriptionManager::class);
    $this->user = User::create(['name' => 'Test', 'email' => 'test@example.com', 'password' => 'secret']);
});

it('every state transition writes a row with the correct from_status and to_status', function () {
    $plan = Plan::factory()->create();

    // Subscribe creates an active subscription (from null to active)
    $subscription = $this->manager->subscribe($this->user, $plan);

    // Cancel transitions from active to canceled
    $this->manager->cancel($subscription);

    $events = SubscriptionEvent::where('subscription_id', $subscription->id)
        ->orderBy('id')
        ->get();

    // At minimum we should have events for subscribe and cancel
    expect($events->count())->toBeGreaterThanOrEqual(2);

    // Find the cancel event
    $cancelEvent = $events->firstWhere('event_type', 'subscription_canceled');
    expect($cancelEvent)->not->toBeNull()
        ->and($cancelEvent->from_status)->toBe(SubscriptionStatus::Active->value)
        ->and($cancelEvent->to_status)->toBe(SubscriptionStatus::Canceled->value);
});

it('the actor is captured when authenticated', function () {
    $plan = Plan::factory()->create();

    // Simulate authentication
    Auth::login($this->user);

    $subscription = $this->manager->subscribe($this->user, $plan);

    $event = SubscriptionEvent::where('subscription_id', $subscription->id)
        ->first();

    expect($event->actor_type)->not->toBeNull()
        ->and($event->actor_id)->toBe($this->user->id);

    Auth::logout();
});

it('the actor is null when no auth context', function () {
    $plan = Plan::factory()->create();

    // Ensure no user is authenticated
    Auth::logout();

    $subscription = $this->manager->subscribe($this->user, $plan);

    $event = SubscriptionEvent::where('subscription_id', $subscription->id)
        ->first();

    expect($event->actor_type)->toBeNull()
        ->and($event->actor_id)->toBeNull();
});
