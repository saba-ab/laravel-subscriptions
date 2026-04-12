<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Subscription;

final class SubscriptionResumed
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly int $pausedSeconds,
    ) {}
}
