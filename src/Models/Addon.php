<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Saba\Subscriptions\Database\Factories\AddonFactory;
use Saba\Subscriptions\Enums\AddonType;
use Saba\Subscriptions\Enums\BillingInterval;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property AddonType $type
 * @property int $amount
 * @property string $currency
 * @property BillingInterval|null $billing_interval
 * @property int|null $billing_interval_count
 * @property bool $is_active
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Addon extends Model
{
    /** @use HasFactory<AddonFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.addons', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => AddonType::class,
            'is_active' => 'boolean',
            'metadata' => 'array',
            'amount' => 'integer',
            'billing_interval' => BillingInterval::class,
        ];
    }

    /** @return BelongsToMany<Feature, $this> */
    public function features(): BelongsToMany
    {
        /** @var class-string<Feature> $featureClass */
        $featureClass = config('subscriptions.models.feature', Feature::class);
        /** @var string $table */
        $table = config('subscriptions.tables.addon_features', 'addon_features');

        return $this->belongsToMany(
            $featureClass,
            $table,
            'addon_id',
            'feature_id',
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

    protected static function newFactory(): AddonFactory
    {
        return AddonFactory::new();
    }
}
