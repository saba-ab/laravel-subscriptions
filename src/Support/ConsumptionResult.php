<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Support;

use Saba\Subscriptions\Models\FeatureConsumption;

final readonly class ConsumptionResult
{
    public function __construct(
        public bool $success,
        public bool $deduplicated,
        public int $remaining,
        public ?FeatureConsumption $consumption,
    ) {}
}
