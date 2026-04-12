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
 * @property int $subscription_id
 * @property int $feature_id
 * @property int $amount
 * @property string|null $idempotency_key
 * @property Carbon $consumed_at
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FeatureConsumption extends Model
{
    /** @use HasFactory<Factory<FeatureConsumption>> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.feature_consumptions', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'consumed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        /** @var class-string<Subscription> $class */
        $class = config('subscriptions.models.subscription', Subscription::class);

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
