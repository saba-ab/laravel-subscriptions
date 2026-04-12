<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Saba\Subscriptions\Models\Subscription;

interface Subscribable
{
    /** @return MorphMany<Subscription, Model> */
    public function subscriptions(): MorphMany;

    public function currentSubscription(?string $slug = 'default'): ?Subscription;

    /** @return Collection<int, Subscription> */
    public function activeSubscriptions(): Collection;

    public function isSubscribed(?string $slug = null): bool;

    public function canUseFeature(string $featureSlug, ?string $slug = null): bool;

    /** @return string */
    public function getMorphClass();

    /** @return mixed */
    public function getKey();
}
