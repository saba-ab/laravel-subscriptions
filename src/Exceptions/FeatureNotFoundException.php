<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Exceptions;

final class FeatureNotFoundException extends SubscriptionException
{
    public function __construct(public readonly string $featureSlug)
    {
        parent::__construct(sprintf('Feature "%s" not found.', $featureSlug));
    }
}
