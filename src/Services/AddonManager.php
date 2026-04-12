<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Saba\Subscriptions\Events\AddonAttached;
use Saba\Subscriptions\Events\AddonDetached;
use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionItem;

class AddonManager
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Dispatcher $events,
    ) {}

    public function attach(
        Subscription $subscription,
        Addon $addon,
        int $quantity = 1,
    ): SubscriptionItem {
        return DB::transaction(function () use ($subscription, $addon, $quantity) {
            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $item = $itemClass::create([
                'subscription_id' => $subscription->id,
                'itemable_type' => config('subscriptions.models.addon', Addon::class),
                'itemable_id' => $addon->id,
                'quantity' => $quantity,
                'period_start' => $subscription->current_period_start,
                'period_end' => $subscription->current_period_end,
            ]);

            $this->audit->log($subscription, 'addon_attached', [
                'addon_slug' => $addon->slug,
                'quantity' => $quantity,
            ]);

            DB::afterCommit(fn () => $this->events->dispatch(
                new AddonAttached($subscription, $addon, $item)
            ));

            return $item;
        });
    }

    public function detach(
        Subscription $subscription,
        Addon $addon,
    ): void {
        DB::transaction(function () use ($subscription, $addon) {
            $subscription->items()
                ->where('itemable_type', config('subscriptions.models.addon', Addon::class))
                ->where('itemable_id', $addon->id)
                ->delete();

            $this->audit->log($subscription, 'addon_detached', [
                'addon_slug' => $addon->slug,
            ]);

            DB::afterCommit(fn () => $this->events->dispatch(
                new AddonDetached($subscription, $addon)
            ));
        });
    }

    public function gift(
        Subscription $subscription,
        Addon $addon,
        ?Carbon $expiresAt = null,
    ): SubscriptionItem {
        return DB::transaction(function () use ($subscription, $addon, $expiresAt) {
            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $item = $itemClass::create([
                'subscription_id' => $subscription->id,
                'itemable_type' => config('subscriptions.models.addon', Addon::class),
                'itemable_id' => $addon->id,
                'quantity' => 1,
                'period_start' => Carbon::now(),
                'period_end' => $expiresAt,
                'metadata' => ['gifted' => true, 'expires_at' => $expiresAt?->toIso8601String()],
            ]);

            $this->audit->log($subscription, 'addon_gifted', [
                'addon_slug' => $addon->slug,
                'expires_at' => $expiresAt?->toIso8601String(),
            ]);

            DB::afterCommit(fn () => $this->events->dispatch(
                new AddonAttached($subscription, $addon, $item)
            ));

            return $item;
        });
    }
}
