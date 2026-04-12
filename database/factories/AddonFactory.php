<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Saba\Subscriptions\Enums\AddonType;
use Saba\Subscriptions\Enums\BillingInterval;
use Saba\Subscriptions\Models\Addon;

/** @extends Factory<Addon> */
class AddonFactory extends Factory
{
    protected $model = Addon::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'type' => AddonType::Recurring,
            'amount' => fake()->numberBetween(100, 5000),
            'currency' => 'USD',
            'billing_interval' => BillingInterval::Month,
            'billing_interval_count' => 1,
            'is_active' => true,
        ];
    }
}
