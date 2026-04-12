<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Exceptions;

final class DuplicateSubscriptionSlugException extends SubscriptionException
{
    public function __construct(public readonly string $slug)
    {
        parent::__construct(sprintf(
            'An active subscription with slug "%s" already exists.',
            $slug,
        ));
    }
}
