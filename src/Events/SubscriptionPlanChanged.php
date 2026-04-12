<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;

final class SubscriptionPlanChanged
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Plan $previousPlan,
        public readonly Plan $newPlan,
    ) {}
}
