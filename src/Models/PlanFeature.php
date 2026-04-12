<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Saba\Subscriptions\Enums\ResetCycle;

/**
 * @property int $id
 * @property int $plan_id
 * @property int $feature_id
 * @property int $included_quantity
 * @property bool $is_unlimited
 * @property bool $is_postpaid
 * @property ResetCycle|null $reset_cycle
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PlanFeature extends Model
{
    /** @use HasFactory<Factory<PlanFeature>> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.plan_features', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'included_quantity' => 'integer',
            'is_unlimited' => 'boolean',
            'is_postpaid' => 'boolean',
            'reset_cycle' => ResetCycle::class,
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        /** @var class-string<Plan> $class */
        $class = config('subscriptions.models.plan', Plan::class);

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
