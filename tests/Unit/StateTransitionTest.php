<?php

declare(strict_types=1);

use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Exceptions\InvalidStateTransitionException;
use Saba\Subscriptions\Support\StateTransition;

// --- Valid transitions from Trialing ---

it('transitions trialing + renew to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Trialing, 'renew'))
        ->toBe(SubscriptionStatus::Active);
});

it('transitions trialing + tick_trial_expired to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Trialing, 'tick_trial_expired'))
        ->toBe(SubscriptionStatus::Ended);
});

it('transitions trialing + cancel to canceled', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Trialing, 'cancel'))
        ->toBe(SubscriptionStatus::Canceled);
});

it('transitions trialing + cancel_immediately to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Trialing, 'cancel_immediately'))
        ->toBe(SubscriptionStatus::Ended);
});

// --- Valid transitions from Active ---

it('transitions active + renew to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'renew'))
        ->toBe(SubscriptionStatus::Active);
});

it('transitions active + tick_period_ended_with_grace to grace', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'tick_period_ended_with_grace'))
        ->toBe(SubscriptionStatus::Grace);
});

it('transitions active + tick_period_ended_without_grace to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'tick_period_ended_without_grace'))
        ->toBe(SubscriptionStatus::Ended);
});

it('transitions active + cancel to canceled', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'cancel'))
        ->toBe(SubscriptionStatus::Canceled);
});

it('transitions active + cancel_immediately to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'cancel_immediately'))
        ->toBe(SubscriptionStatus::Ended);
});

it('transitions active + pause to paused', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'pause'))
        ->toBe(SubscriptionStatus::Paused);
});

it('transitions active + change_plan to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Active, 'change_plan'))
        ->toBe(SubscriptionStatus::Active);
});

// --- Valid transitions from Grace ---

it('transitions grace + renew to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Grace, 'renew'))
        ->toBe(SubscriptionStatus::Active);
});

it('transitions grace + tick_grace_expired to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Grace, 'tick_grace_expired'))
        ->toBe(SubscriptionStatus::Ended);
});

// --- Valid transitions from Paused ---

it('transitions paused + resume to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Paused, 'resume'))
        ->toBe(SubscriptionStatus::Active);
});

it('transitions paused + cancel_immediately to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Paused, 'cancel_immediately'))
        ->toBe(SubscriptionStatus::Ended);
});

// --- Valid transitions from Canceled ---

it('transitions canceled + tick_period_ended to ended', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Canceled, 'tick_period_ended'))
        ->toBe(SubscriptionStatus::Ended);
});

it('transitions canceled + uncancel to active', function () {
    expect(StateTransition::resolve(SubscriptionStatus::Canceled, 'uncancel'))
        ->toBe(SubscriptionStatus::Active);
});

// --- Invalid transitions ---

it('throws for ended status with any trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Ended, 'renew');
})->throws(InvalidStateTransitionException::class);

it('throws for trialing with an undefined trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Trialing, 'pause');
})->throws(InvalidStateTransitionException::class);

it('throws for active with an undefined trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Active, 'resume');
})->throws(InvalidStateTransitionException::class);

it('throws for grace with an undefined trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Grace, 'cancel');
})->throws(InvalidStateTransitionException::class);

it('throws for paused with an undefined trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Paused, 'renew');
})->throws(InvalidStateTransitionException::class);

it('throws for canceled with an undefined trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Canceled, 'pause');
})->throws(InvalidStateTransitionException::class);

it('throws for a completely unknown trigger', function () {
    StateTransition::resolve(SubscriptionStatus::Active, 'nonexistent_trigger');
})->throws(InvalidStateTransitionException::class);
