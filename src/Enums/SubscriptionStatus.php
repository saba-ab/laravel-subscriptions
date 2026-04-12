<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case Grace = 'grace';
    case Paused = 'paused';
    case Canceled = 'canceled';
    case Ended = 'ended';

    public function isLive(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::Grace, self::Canceled]);
    }

    public function isEntitled(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::Grace, self::Canceled]);
    }
}
