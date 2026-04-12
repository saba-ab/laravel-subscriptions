<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Carbon\Carbon;
use Saba\Subscriptions\Models\Subscription;

final class SubscriptionRenewed
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Carbon $previousPeriodEnd,
        public readonly Carbon $newPeriodEnd,
    ) {}
}
