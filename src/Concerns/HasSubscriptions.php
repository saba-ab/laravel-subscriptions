<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Services\EntitlementResolver;
use Saba\Subscriptions\Services\FeatureConsumer;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\Support\ConsumptionResult;

/**
 * @mixin Model
 *
 * @phpstan-require-extends Model
 */
trait HasSubscriptions
{
    /** @return MorphMany<Subscription, $this> */
    public function subscriptions(): MorphMany
    {
        /** @var class-string<Subscription> $class */
        $class = config('subscriptions.models.subscription', Subscription::class);

        return $this->morphMany($class, 'subscriber');
    }

    public function currentSubscription(?string $slug = 'default'): ?Subscription
    {
        /** @var Subscription|null */
        return $this->subscriptions()
            ->where('slug', $slug)
            ->where('status', '!=', SubscriptionStatus::Ended)
            ->first();
    }

    /** @return Collection<int, Subscription> */
    public function activeSubscriptions(): Collection
    {
        return $this->subscriptions()
            ->whereIn('status', [
                SubscriptionStatus::Trialing,
                SubscriptionStatus::Active,
                SubscriptionStatus::Grace,
                SubscriptionStatus::Canceled,
            ])
            ->get();
    }

    public function subscribeTo(
        Plan $plan,
        string $slug = 'default',
        ?int $quantity = null,
    ): Subscription {
        return app(SubscriptionManager::class)->subscribe($this, $plan, $slug, $quantity);
    }

    public function isSubscribed(?string $slug = null): bool
    {
        if ($slug === null) {
            return $this->subscriptions()
                ->where('status', '!=', SubscriptionStatus::Ended)
                ->exists();
        }

        return $this->currentSubscription($slug) !== null;
    }

    public function canUseFeature(string $featureSlug, ?string $slug = null): bool
    {
        $subscription = $this->currentSubscription($slug ?? 'default');

        if ($subscription === null) {
            return false;
        }

        return app(EntitlementResolver::class)->can($subscription, $featureSlug);
    }

    public function consume(
        string $featureSlug,
        int $amount = 1,
        ?string $idempotencyKey = null,
        ?string $slug = null,
    ): ConsumptionResult {
        $subscription = $this->currentSubscription($slug ?? 'default');

        if ($subscription === null) {
            throw new \RuntimeException('No active subscription found.');
        }

        return app(FeatureConsumer::class)->consume($subscription, $featureSlug, $amount, $idempotencyKey);
    }
}
