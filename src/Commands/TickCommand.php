<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Commands;

use Illuminate\Console\Command;
use Saba\Subscriptions\Services\LifecycleTicker;

class TickCommand extends Command
{
    protected $signature = 'subs:tick {--dry-run}';

    protected $description = 'Process subscription lifecycle transitions';

    public function handle(LifecycleTicker $ticker): int
    {
        if ($this->option('dry-run')) {
            $this->info('Dry run mode — no changes will be made.');

            return self::SUCCESS;
        }

        $result = $ticker->tick();

        $this->table(
            ['Transition', 'Count'],
            [
                ['Trialing expired', $result->trialingExpired],
                ['Entered grace', $result->enteredGrace],
                ['Grace expired', $result->graceExpired],
                ['Canceled ended', $result->canceledEnded],
            ],
        );

        return self::SUCCESS;
    }
}
