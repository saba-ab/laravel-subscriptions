<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Saba\Subscriptions\Database\Factories\PlanFactory;
use Saba\Subscriptions\Enums\BillingInterval;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property int $amount
 * @property string $currency
 * @property BillingInterval $billing_interval
 * @property int $billing_interval_count
 * @property int $trial_days
 * @property int $grace_days
 * @property bool $is_active
 * @property int $sort_order
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.plans', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'billing_interval' => BillingInterval::class,
            'is_active' => 'boolean',
            'metadata' => 'array',
            'amount' => 'integer',
            'trial_days' => 'integer',
            'grace_days' => 'integer',
        ];
    }

    /** @return BelongsToMany<Feature, $this> */
    public function features(): BelongsToMany
    {
        /** @var class-string<Feature> $featureClass */
        $featureClass = config('subscriptions.models.feature', Feature::class);
        /** @var string $table */
        $table = config('subscriptions.tables.plan_features', 'plan_features');

        return $this->belongsToMany(
            $featureClass,
            $table,
            'plan_id',
            'feature_id',
        )
            ->withPivot('included_quantity', 'is_unlimited', 'is_postpaid', 'reset_cycle', 'metadata')
            ->withTimestamps();
    }

    /** @return HasMany<PlanFeature, $this> */
    public function planFeatures(): HasMany
    {
        /** @var class-string<PlanFeature> $class */
        $class = config('subscriptions.models.plan_feature', PlanFeature::class);

        return $this->hasMany($class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        /** @var class-string<Subscription> $class */
        $class = config('subscriptions.models.subscription', Subscription::class);

        return $this->hasMany($class);
    }

    protected static function newFactory(): PlanFactory
    {
        return PlanFactory::new();
    }
}
