<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Saba\Subscriptions\Database\Factories\SubscriptionFactory;
use Saba\Subscriptions\Enums\SubscriptionStatus;

/**
 * @property int $id
 * @property string $subscriber_type
 * @property int $subscriber_id
 * @property int $plan_id
 * @property string $slug
 * @property SubscriptionStatus $status
 * @property int $quantity
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $grace_ends_at
 * @property Carbon|null $paused_at
 * @property Carbon|null $canceled_at
 * @property Carbon|null $ends_at
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getTable(): string
    {
        /** @var string */
        return config('subscriptions.tables.subscriptions', parent::getTable());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'quantity' => 'integer',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'paused_at' => 'datetime',
            'canceled_at' => 'datetime',
            'ends_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        /** @var class-string<Plan> $class */
        $class = config('subscriptions.models.plan', Plan::class);

        return $this->belongsTo($class);
    }

    /** @return HasMany<SubscriptionItem, $this> */
    public function items(): HasMany
    {
        /** @var class-string<SubscriptionItem> $class */
        $class = config('subscriptions.models.subscription_item', SubscriptionItem::class);

        return $this->hasMany($class);
    }

    /** @return HasMany<FeatureConsumption, $this> */
    public function consumptions(): HasMany
    {
        /** @var class-string<FeatureConsumption> $class */
        $class = config('subscriptions.models.feature_consumption', FeatureConsumption::class);

        return $this->hasMany($class);
    }

    /** @return HasMany<SubscriptionEvent, $this> */
    public function events(): HasMany
    {
        /** @var class-string<SubscriptionEvent> $class */
        $class = config('subscriptions.models.subscription_event', SubscriptionEvent::class);

        return $this->hasMany($class);
    }

    // Read-only accessors

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }

    public function isTrialing(): bool
    {
        return $this->status === SubscriptionStatus::Trialing;
    }

    public function isGrace(): bool
    {
        return $this->status === SubscriptionStatus::Grace;
    }

    public function isPaused(): bool
    {
        return $this->status === SubscriptionStatus::Paused;
    }

    public function isCanceled(): bool
    {
        return $this->status === SubscriptionStatus::Canceled;
    }

    public function isEnded(): bool
    {
        return $this->status === SubscriptionStatus::Ended;
    }

    public function isLive(): bool
    {
        return $this->status->isLive();
    }

    public function isEntitled(): bool
    {
        return $this->status->isEntitled();
    }

    // Scopes

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            SubscriptionStatus::Trialing,
            SubscriptionStatus::Active,
            SubscriptionStatus::Grace,
            SubscriptionStatus::Canceled,
        ]);
    }

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }
}
