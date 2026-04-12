<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Facades;

use Illuminate\Support\Facades\Facade;
use Saba\Subscriptions\Services\SubscriptionManager;

/**
 * @method static \Saba\Subscriptions\Models\Subscription subscribe(\Saba\Subscriptions\Contracts\Subscribable $subscriber, \Saba\Subscriptions\Models\Plan $plan, string $slug = 'default', ?int $quantity = null, ?\Carbon\Carbon $startAt = null, ?array<string, mixed> $metadata = null)
 * @method static \Saba\Subscriptions\Models\Subscription renew(\Saba\Subscriptions\Models\Subscription $subscription)
 * @method static \Saba\Subscriptions\Models\Subscription changePlan(\Saba\Subscriptions\Models\Subscription $subscription, \Saba\Subscriptions\Models\Plan $newPlan)
 * @method static \Saba\Subscriptions\Models\Subscription cancel(\Saba\Subscriptions\Models\Subscription $subscription, bool $immediately = false)
 * @method static \Saba\Subscriptions\Models\Subscription uncancel(\Saba\Subscriptions\Models\Subscription $subscription)
 * @method static \Saba\Subscriptions\Models\Subscription pause(\Saba\Subscriptions\Models\Subscription $subscription)
 * @method static \Saba\Subscriptions\Models\Subscription resume(\Saba\Subscriptions\Models\Subscription $subscription)
 * @method static \Saba\Subscriptions\Models\Subscription end(\Saba\Subscriptions\Models\Subscription $subscription, string $reason = 'manual')
 *
 * @see SubscriptionManager
 */
class Subscriptions extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SubscriptionManager::class;
    }
}
