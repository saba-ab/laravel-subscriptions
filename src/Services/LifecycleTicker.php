<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Carbon\Carbon;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Support\TickResult;

class LifecycleTicker
{
    public function __construct(
        private readonly SubscriptionManager $manager,
    ) {}

    public function tick(?Carbon $now = null): TickResult
    {
        $now = $now ?? Carbon::now();
        $batchSize = (int) config('subscriptions.tick.batch_size', 100);

        /** @var class-string<Subscription> $subscriptionClass */
        $subscriptionClass = config('subscriptions.models.subscription', Subscription::class);

        $trialingExpired = 0;
        $enteredGrace = 0;
        $graceExpired = 0;
        $canceledEnded = 0;

        // 1. Trialing subscriptions whose trial_ends_at has passed
        $subscriptionClass::where('status', SubscriptionStatus::Trialing)
            ->where('trial_ends_at', '<=', $now)
            ->chunkById($batchSize, function ($subscriptions) use (&$trialingExpired) {
                foreach ($subscriptions as $subscription) {
                    $this->manager->end($subscription, 'trial_expired');
                    $trialingExpired++;
                }
            });

        // 2. Active subscriptions whose current_period_end has passed
        $subscriptionClass::where('status', SubscriptionStatus::Active)
            ->where('current_period_end', '<=', $now)
            ->chunkById($batchSize, function ($subscriptions) use (&$enteredGrace) {
                foreach ($subscriptions as $subscription) {
                    $plan = $subscription->plan;

                    if ($plan !== null && $plan->grace_days > 0) {
                        $this->manager->enterGrace($subscription);
                        $enteredGrace++;
                    } else {
                        $this->manager->end($subscription, 'period_expired');
                    }
                }
            });

        // 3. Grace subscriptions whose grace_ends_at has passed
        $subscriptionClass::where('status', SubscriptionStatus::Grace)
            ->where('grace_ends_at', '<=', $now)
            ->chunkById($batchSize, function ($subscriptions) use (&$graceExpired) {
                foreach ($subscriptions as $subscription) {
                    $this->manager->end($subscription, 'grace_expired');
                    $graceExpired++;
                }
            });

        // 4. Canceled subscriptions whose current_period_end has passed
        $subscriptionClass::where('status', SubscriptionStatus::Canceled)
            ->where('current_period_end', '<=', $now)
            ->chunkById($batchSize, function ($subscriptions) use (&$canceledEnded) {
                foreach ($subscriptions as $subscription) {
                    $this->manager->end($subscription, 'canceled');
                    $canceledEnded++;
                }
            });

        return new TickResult(
            trialingExpired: $trialingExpired,
            enteredGrace: $enteredGrace,
            graceExpired: $graceExpired,
            canceledEnded: $canceledEnded,
        );
    }
}
