<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Support;

use Saba\Subscriptions\Models\Feature;

final readonly class EntitlementSet
{
    public function __construct(
        public Feature $feature,
        public int $limit,
        public int $used,
        public bool $isUnlimited,
        public bool $isPostpaid,
    ) {}

    public function remaining(): int
    {
        if ($this->isUnlimited) {
            return PHP_INT_MAX;
        }

        return max(0, $this->limit - $this->used);
    }

    public function remainingAfter(int $amount): int
    {
        if ($this->isUnlimited) {
            return PHP_INT_MAX;
        }

        return max(0, $this->limit - $this->used - $amount);
    }

    public function wouldExceed(int $amount): bool
    {
        if ($this->isUnlimited) {
            return false;
        }

        return ($this->used + $amount) > $this->limit;
    }
}
