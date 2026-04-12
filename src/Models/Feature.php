<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Saba\Subscriptions\Database\Factories\FeatureFactory;
use Saba\Subscriptions\Enums\FeatureType;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property FeatureType $type
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.features', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => FeatureType::class,
            'metadata' => 'array',
        ];
    }

    /** @return BelongsToMany<Plan, $this> */
    public function plans(): BelongsToMany
    {
        /** @var class-string<Plan> $planClass */
        $planClass = config('subscriptions.models.plan', Plan::class);
        /** @var string $table */
        $table = config('subscriptions.tables.plan_features', 'plan_features');

        return $this->belongsToMany(
            $planClass,
            $table,
            'feature_id',
            'plan_id',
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

    /** @return BelongsToMany<Addon, $this> */
    public function addons(): BelongsToMany
    {
        /** @var class-string<Addon> $addonClass */
        $addonClass = config('subscriptions.models.addon', Addon::class);
        /** @var string $table */
        $table = config('subscriptions.tables.addon_features', 'addon_features');

        return $this->belongsToMany(
            $addonClass,
            $table,
            'feature_id',
            'addon_id',
        )
            ->withPivot('included_quantity', 'is_unlimited', 'metadata')
            ->withTimestamps();
    }

    /** @return HasMany<AddonFeature, $this> */
    public function addonFeatures(): HasMany
    {
        /** @var class-string<AddonFeature> $class */
        $class = config('subscriptions.models.addon_feature', AddonFeature::class);

        return $this->hasMany($class);
    }

    protected static function newFactory(): FeatureFactory
    {
        return FeatureFactory::new();
    }
}
