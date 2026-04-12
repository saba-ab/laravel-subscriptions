<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Exceptions\FeatureNotEntitledException;
use Saba\Subscriptions\Exceptions\FeatureNotFoundException;
use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Support\EntitlementSet;

class EntitlementResolver
{
    /** @var array<string, EntitlementSet> */
    private array $cache = [];

    public function resolve(
        Subscription $subscription,
        Feature|string $feature,
    ): EntitlementSet {
        if (is_string($feature)) {
            /** @var class-string<Feature> $featureClass */
            $featureClass = config('subscriptions.models.feature', Feature::class);
            $featureModel = $featureClass::where('slug', $feature)->first();

            if ($featureModel === null) {
                throw new FeatureNotFoundException($feature);
            }

            $feature = $featureModel;
        }

        $cacheKey = $subscription->id.':'.$feature->id;

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $plan = $subscription->plan ?? throw new \RuntimeException('Subscription has no associated plan.');

        $planFeature = $plan->planFeatures()
            ->where('feature_id', $feature->id)
            ->first();

        if ($planFeature === null) {
            $addonEntitlement = $this->resolveAddonEntitlement($subscription, $feature);

            if ($addonEntitlement === null) {
                throw new FeatureNotEntitledException($feature->slug, $subscription);
            }

            $this->cache[$cacheKey] = $addonEntitlement;

            return $addonEntitlement;
        }

        $totalLimit = (int) $planFeature->included_quantity;
        $isUnlimited = (bool) $planFeature->is_unlimited;
        $isPostpaid = (bool) $planFeature->is_postpaid;

        // Merge addon features
        $addonItems = $subscription->items()
            ->where('itemable_type', config('subscriptions.models.addon', Addon::class))
            ->get();

        foreach ($addonItems as $addonItem) {
            $addon = $addonItem->itemable;

            if (! $addon instanceof Addon) {
                continue;
            }

            $addonFeature = $addon->addonFeatures()
                ->where('feature_id', $feature->id)
                ->first();

            if ($addonFeature !== null) {
                $totalLimit += (int) $addonFeature->included_quantity;
                $isUnlimited = $isUnlimited || (bool) $addonFeature->is_unlimited;
            }
        }

        // Get used quantity from plan item
        $planItem = $subscription->items()
            ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
            ->where('itemable_id', $subscription->plan_id)
            ->first();

        $used = $planItem ? (int) $planItem->used_quantity : 0;

        // For boolean features, special handling
        if ($feature->type === FeatureType::Boolean) {
            $entitlement = new EntitlementSet(
                feature: $feature,
                limit: PHP_INT_MAX,
                used: 0,
                isUnlimited: true,
                isPostpaid: false,
            );

            $this->cache[$cacheKey] = $entitlement;

            return $entitlement;
        }

        $entitlement = new EntitlementSet(
            feature: $feature,
            limit: $totalLimit,
            used: $used,
            isUnlimited: $isUnlimited,
            isPostpaid: $isPostpaid,
        );

        $this->cache[$cacheKey] = $entitlement;

        return $entitlement;
    }

    public function can(
        Subscription $subscription,
        string $featureSlug,
    ): bool {
        try {
            $entitlement = $this->resolve($subscription, $featureSlug);

            if ($entitlement->isUnlimited) {
                return true;
            }

            return $entitlement->remaining() > 0;
        } catch (FeatureNotFoundException|FeatureNotEntitledException) {
            return false;
        }
    }

    public function invalidate(int $subscriptionId, int $featureId): void
    {
        $cacheKey = $subscriptionId.':'.$featureId;
        unset($this->cache[$cacheKey]);
    }

    public function flush(): void
    {
        $this->cache = [];
    }

    private function resolveAddonEntitlement(Subscription $subscription, Feature $feature): ?EntitlementSet
    {
        $totalLimit = 0;
        $isUnlimited = false;
        $found = false;

        $addonItems = $subscription->items()
            ->where('itemable_type', config('subscriptions.models.addon', Addon::class))
            ->get();

        foreach ($addonItems as $addonItem) {
            $addon = $addonItem->itemable;

            if (! $addon instanceof Addon) {
                continue;
            }

            $addonFeature = $addon->addonFeatures()
                ->where('feature_id', $feature->id)
                ->first();

            if ($addonFeature !== null) {
                $found = true;
                $totalLimit += (int) $addonFeature->included_quantity;
                $isUnlimited = $isUnlimited || (bool) $addonFeature->is_unlimited;
            }
        }

        if (! $found) {
            return null;
        }

        $planItem = $subscription->items()
            ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
            ->where('itemable_id', $subscription->plan_id)
            ->first();

        $used = $planItem ? (int) $planItem->used_quantity : 0;

        if ($feature->type === FeatureType::Boolean) {
            return new EntitlementSet(
                feature: $feature,
                limit: PHP_INT_MAX,
                used: 0,
                isUnlimited: true,
                isPostpaid: false,
            );
        }

        return new EntitlementSet(
            feature: $feature,
            limit: $totalLimit,
            used: $used,
            isUnlimited: $isUnlimited,
            isPostpaid: false,
        );
    }
}
