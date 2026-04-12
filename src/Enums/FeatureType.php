<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Enums;

enum FeatureType: string
{
    case Boolean = 'boolean';
    case Metered = 'metered';
    case Quota = 'quota';
    case RateLimit = 'rate_limit';
}
