<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Support;

use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Exceptions\InvalidStateTransitionException;

final class StateTransition
{
    /**
     * State machine transition table.
     *
     * Maps [status.value][trigger] => target status.
     *
     * @var array<string, array<string, SubscriptionStatus>>
     */
    private static array $transitions = [];

    private static bool $initialized = false;

    private static function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        self::$transitions = [
            SubscriptionStatus::Trialing->value => [
                'renew' => SubscriptionStatus::Active,
                'tick_trial_expired' => SubscriptionStatus::Ended,
                'cancel' => SubscriptionStatus::Canceled,
                'cancel_immediately' => SubscriptionStatus::Ended,
            ],
            SubscriptionStatus::Active->value => [
                'renew' => SubscriptionStatus::Active,
                'tick_period_ended_with_grace' => SubscriptionStatus::Grace,
                'tick_period_ended_without_grace' => SubscriptionStatus::Ended,
                'cancel' => SubscriptionStatus::Canceled,
                'cancel_immediately' => SubscriptionStatus::Ended,
                'pause' => SubscriptionStatus::Paused,
                'change_plan' => SubscriptionStatus::Active,
            ],
            SubscriptionStatus::Grace->value => [
                'renew' => SubscriptionStatus::Active,
                'tick_grace_expired' => SubscriptionStatus::Ended,
            ],
            SubscriptionStatus::Paused->value => [
                'resume' => SubscriptionStatus::Active,
                'cancel_immediately' => SubscriptionStatus::Ended,
            ],
            SubscriptionStatus::Canceled->value => [
                'tick_period_ended' => SubscriptionStatus::Ended,
                'uncancel' => SubscriptionStatus::Active,
            ],
        ];

        self::$initialized = true;
    }

    public static function resolve(SubscriptionStatus $from, string $trigger): SubscriptionStatus
    {
        self::initialize();

        $statusTransitions = self::$transitions[$from->value] ?? null;

        if ($statusTransitions === null || ! isset($statusTransitions[$trigger])) {
            throw new InvalidStateTransitionException($from, $trigger);
        }

        return $statusTransitions[$trigger];
    }
}
