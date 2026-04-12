<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'subscriber_type' => 'Saba\\Subscriptions\\Tests\\Fixtures\\User',
            'subscriber_id' => 1,
            'plan_id' => Plan::factory(),
            'slug' => 'default',
            'status' => SubscriptionStatus::Active,
            'quantity' => 1,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ];
    }
}
