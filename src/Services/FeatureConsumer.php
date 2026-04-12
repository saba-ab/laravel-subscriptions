<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Events\FeatureConsumed;
use Saba\Subscriptions\Exceptions\OverConsumptionException;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\FeatureConsumption;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionItem;
use Saba\Subscriptions\Support\ConsumptionResult;

class FeatureConsumer
{
    public function __construct(
        private readonly EntitlementResolver $resolver,
        private readonly AuditLogger $audit,
        private readonly Dispatcher $events,
    ) {}

    public function consume(
        Subscription $subscription,
        string $featureSlug,
        int $amount = 1,
        ?string $idempotencyKey = null,
    ): ConsumptionResult {
        return DB::transaction(function () use ($subscription, $featureSlug, $amount, $idempotencyKey) {
            /** @var class-string<Feature> $featureClass */
            $featureClass = config('subscriptions.models.feature', Feature::class);
            $feature = $featureClass::where('slug', $featureSlug)->firstOrFail();

            if ($feature->type === FeatureType::RateLimit) {
                throw new \LogicException('rate_limit features not yet implemented');
            }

            // For boolean features, succeed without consumption tracking
            if ($feature->type === FeatureType::Boolean) {
                $entitlement = $this->resolver->resolve($subscription, $feature);

                $this->audit->log(
                    $subscription,
                    'feature_consumed',
                    ['feature_slug' => $featureSlug, 'amount' => $amount, 'type' => 'boolean'],
                );

                /** @var FeatureConsumption $emptyConsumption */
                $emptyConsumption = new (config('subscriptions.models.feature_consumption', FeatureConsumption::class));

                DB::afterCommit(fn () => $this->events->dispatch(
                    new FeatureConsumed($subscription, $feature, $amount, $emptyConsumption)
                ));

                return new ConsumptionResult(
                    success: true,
                    deduplicated: false,
                    remaining: PHP_INT_MAX,
                    consumption: null,
                );
            }

            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $item = $itemClass::where('subscription_id', $subscription->id)
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->lockForUpdate()
                ->firstOrFail();

            // Check idempotency
            if ($idempotencyKey !== null) {
                /** @var class-string<FeatureConsumption> $consumptionClass */
                $consumptionClass = config('subscriptions.models.feature_consumption', FeatureConsumption::class);

                $existing = $consumptionClass::where('subscription_id', $subscription->id)
                    ->where('feature_id', $feature->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    return new ConsumptionResult(
                        success: true,
                        deduplicated: true,
                        remaining: $this->resolver->resolve($subscription, $feature)->remaining(),
                        consumption: $existing,
                    );
                }
            }

            $entitlement = $this->resolver->resolve($subscription, $feature);

            if ($entitlement->wouldExceed($amount) && ! $entitlement->isPostpaid) {
                throw new OverConsumptionException($entitlement, $amount);
            }

            /** @var class-string<FeatureConsumption> $consumptionClass */
            $consumptionClass = config('subscriptions.models.feature_consumption', FeatureConsumption::class);

            $consumption = $consumptionClass::create([
                'subscription_id' => $subscription->id,
                'feature_id' => $feature->id,
                'amount' => $amount,
                'idempotency_key' => $idempotencyKey,
                'consumed_at' => now(),
            ]);

            $item->increment('used_quantity', $amount);

            // Invalidate resolver cache
            $this->resolver->invalidate($subscription->id, $feature->id);

            $this->audit->log(
                $subscription,
                'feature_consumed',
                ['feature_slug' => $featureSlug, 'amount' => $amount],
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new FeatureConsumed($subscription, $feature, $amount, $consumption)
            ));

            return new ConsumptionResult(
                success: true,
                deduplicated: false,
                remaining: $entitlement->remainingAfter($amount),
                consumption: $consumption,
            );
        });
    }

    public function setQuota(
        Subscription $subscription,
        string $featureSlug,
        int $amount,
    ): ConsumptionResult {
        return DB::transaction(function () use ($subscription, $featureSlug, $amount) {
            /** @var class-string<Feature> $featureClass */
            $featureClass = config('subscriptions.models.feature', Feature::class);
            $feature = $featureClass::where('slug', $featureSlug)->firstOrFail();

            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $item = $itemClass::where('subscription_id', $subscription->id)
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->lockForUpdate()
                ->firstOrFail();

            $item->update(['used_quantity' => $amount]);

            $this->resolver->invalidate($subscription->id, $feature->id);

            $this->audit->log(
                $subscription,
                'quota_set',
                ['feature_slug' => $featureSlug, 'amount' => $amount],
            );

            $entitlement = $this->resolver->resolve($subscription, $feature);

            return new ConsumptionResult(
                success: true,
                deduplicated: false,
                remaining: $entitlement->remaining(),
                consumption: null,
            );
        });
    }

    public function refund(
        Subscription $subscription,
        string $featureSlug,
        int $amount,
        ?string $idempotencyKey = null,
    ): ConsumptionResult {
        return DB::transaction(function () use ($subscription, $featureSlug, $amount, $idempotencyKey) {
            /** @var class-string<Feature> $featureClass */
            $featureClass = config('subscriptions.models.feature', Feature::class);
            $feature = $featureClass::where('slug', $featureSlug)->firstOrFail();

            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $item = $itemClass::where('subscription_id', $subscription->id)
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->lockForUpdate()
                ->firstOrFail();

            // Check idempotency
            if ($idempotencyKey !== null) {
                /** @var class-string<FeatureConsumption> $consumptionClass */
                $consumptionClass = config('subscriptions.models.feature_consumption', FeatureConsumption::class);

                $existing = $consumptionClass::where('subscription_id', $subscription->id)
                    ->where('feature_id', $feature->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    return new ConsumptionResult(
                        success: true,
                        deduplicated: true,
                        remaining: $this->resolver->resolve($subscription, $feature)->remaining(),
                        consumption: $existing,
                    );
                }
            }

            if ((int) $item->used_quantity < $amount) {
                throw new \InvalidArgumentException(
                    sprintf('Cannot refund %d: only %d used.', $amount, $item->used_quantity)
                );
            }

            $item->decrement('used_quantity', $amount);

            $this->resolver->invalidate($subscription->id, $feature->id);

            $this->audit->log(
                $subscription,
                'feature_refunded',
                ['feature_slug' => $featureSlug, 'amount' => $amount],
            );

            $entitlement = $this->resolver->resolve($subscription, $feature);

            return new ConsumptionResult(
                success: true,
                deduplicated: false,
                remaining: $entitlement->remaining(),
                consumption: null,
            );
        });
    }
}
