<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Support;

final readonly class TickResult
{
    public function __construct(
        public int $trialingExpired,
        public int $enteredGrace,
        public int $graceExpired,
        public int $canceledEnded,
    ) {}

    public function total(): int
    {
        return $this->trialingExpired + $this->enteredGrace + $this->graceExpired + $this->canceledEnded;
    }
}
