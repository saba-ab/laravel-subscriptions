<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Enums;

enum ResetCycle: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';
}
