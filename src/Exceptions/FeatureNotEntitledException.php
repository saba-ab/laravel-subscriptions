<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Exceptions;

use Saba\Subscriptions\Models\Subscription;

final class FeatureNotEntitledException extends SubscriptionException
{
    public function __construct(
        public readonly string $featureSlug,
        public readonly Subscription $subscription,
    ) {
        parent::__construct(sprintf(
            'Feature "%s" is not entitled on subscription #%s.',
            $featureSlug,
            $subscription->getKey(),
        ));
    }
}
