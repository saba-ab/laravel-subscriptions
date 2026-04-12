<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Exceptions;

use Saba\Subscriptions\Support\EntitlementSet;

final class OverConsumptionException extends SubscriptionException
{
    public function __construct(
        public readonly EntitlementSet $entitlement,
        public readonly int $requestedAmount,
    ) {
        parent::__construct(sprintf(
            'Cannot consume %d of %s: limit %d, used %d.',
            $requestedAmount,
            $entitlement->feature->slug,
            $entitlement->limit,
            $entitlement->used,
        ));
    }
}
