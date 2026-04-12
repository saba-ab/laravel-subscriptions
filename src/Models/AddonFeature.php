<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $addon_id
 * @property int $feature_id
 * @property int $included_quantity
 * @property bool $is_unlimited
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AddonFeature extends Model
{
    /** @use HasFactory<Factory<AddonFeature>> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.addon_features', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'included_quantity' => 'integer',
            'is_unlimited' => 'boolean',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Addon, $this> */
    public function addon(): BelongsTo
    {
        /** @var class-string<Addon> $class */
        $class = config('subscriptions.models.addon', Addon::class);

        return $this->belongsTo($class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function feature(): BelongsTo
    {
        /** @var class-string<Feature> $class */
        $class = config('subscriptions.models.feature', Feature::class);

        return $this->belongsTo($class);
    }
}
