<?php

use Saba\Subscriptions\Models\Addon;
use Saba\Subscriptions\Models\AddonFeature;
use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Models\FeatureConsumption;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\PlanFeature;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionEvent;
use Saba\Subscriptions\Models\SubscriptionItem;

return [
    'tables' => [
        'plans' => 'plans',
        'features' => 'features',
        'plan_features' => 'plan_features',
        'addons' => 'addons',
        'addon_features' => 'addon_features',
        'subscriptions' => 'subscriptions',
        'subscription_items' => 'subscription_items',
        'feature_consumptions' => 'feature_consumptions',
        'subscription_events' => 'subscription_events',
    ],

    'models' => [
        'plan' => Plan::class,
        'feature' => Feature::class,
        'plan_feature' => PlanFeature::class,
        'addon' => Addon::class,
        'addon_feature' => AddonFeature::class,
        'subscription' => Subscription::class,
        'subscription_item' => SubscriptionItem::class,
        'feature_consumption' => FeatureConsumption::class,
        'subscription_event' => SubscriptionEvent::class,
    ],

    'defaults' => [
        'currency' => 'USD',
        'subscription_slug' => 'default',
    ],

    'tick' => [
        'enabled' => true,
        'schedule' => 'hourly',
        'batch_size' => 100,
    ],

    'audit' => [
        'enabled' => true,
        'capture_actor' => true,
    ],

    'cache' => [
        'entitlements' => [
            'enabled' => true,
            'ttl' => 60,
        ],
    ],
];
