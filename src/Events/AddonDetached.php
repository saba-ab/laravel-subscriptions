<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\Subscription;

final class AddonDetached
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Addon $addon,
    ) {}
}
