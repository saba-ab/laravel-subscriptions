<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Saba\Subscriptions\Enums\BillingInterval;
use Saba\Subscriptions\Models\Plan;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'amount' => fake()->numberBetween(500, 10000),
            'currency' => 'USD',
            'billing_interval' => BillingInterval::Month,
            'billing_interval_count' => 1,
            'trial_days' => 0,
            'grace_days' => 0,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
