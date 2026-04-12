<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Enums;

enum AddonType: string
{
    case OneTime = 'one_time';
    case Recurring = 'recurring';
    case Gift = 'gift';
}
