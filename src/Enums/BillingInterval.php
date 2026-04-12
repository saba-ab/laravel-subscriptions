<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Enums;

enum BillingInterval: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
}
