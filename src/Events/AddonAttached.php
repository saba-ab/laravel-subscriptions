<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionItem;

final class AddonAttached
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Addon $addon,
        public readonly SubscriptionItem $item,
    ) {}
}
