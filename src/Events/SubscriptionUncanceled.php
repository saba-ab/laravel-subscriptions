<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Subscription;

final class SubscriptionUncanceled
{
    public function __construct(
        public readonly Subscription $subscription,
    ) {}
}
