<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Exceptions;

use Saba\Subscriptions\Enums\SubscriptionStatus;

final class InvalidStateTransitionException extends SubscriptionException
{
    public function __construct(
        public readonly SubscriptionStatus $from,
        public readonly string $trigger,
    ) {
        parent::__construct(sprintf(
            'Invalid state transition: cannot apply trigger "%s" from status "%s".',
            $trigger,
            $from->value,
        ));
    }
}
