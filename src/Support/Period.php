<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Support;

use Carbon\Carbon;
use Saba\Subscriptions\Enums\BillingInterval;

final readonly class Period
{
    public function __construct(
        public BillingInterval $interval,
        public int $count = 1,
    ) {}

    public function start(Carbon $from): Carbon
    {
        return $from->copy();
    }

    public function end(Carbon $from): Carbon
    {
        return match ($this->interval) {
            BillingInterval::Day => $from->copy()->addDays($this->count),
            BillingInterval::Week => $from->copy()->addWeeks($this->count),
            BillingInterval::Month => $from->copy()->addMonths($this->count),
            BillingInterval::Year => $from->copy()->addYears($this->count),
        };
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function next(Carbon $from): array
    {
        $start = $this->end($from);
        $end = $this->end($start);

        return ['start' => $start, 'end' => $end];
    }
}
