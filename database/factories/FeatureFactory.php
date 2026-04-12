<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Saba\Subscriptions\Enums\FeatureType;
use Saba\Subscriptions\Models\Feature;

/** @extends Factory<Feature> */
class FeatureFactory extends Factory
{
    protected $model = Feature::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'type' => FeatureType::Metered,
        ];
    }
}
