<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Events;

use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\FeatureConsumption;
use Saba\Subscriptions\Models\Subscription;

final class FeatureConsumed
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Feature $feature,
        public readonly int $amount,
        public readonly FeatureConsumption $consumption,
    ) {}
}
