<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionEvent;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function log(
        Subscription $subscription,
        string $eventType,
        array $payload = [],
        ?Authenticatable $actor = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
    ): SubscriptionEvent {
        if (! config('subscriptions.audit.enabled', true)) {
            /** @var SubscriptionEvent */
            return new (config('subscriptions.models.subscription_event', SubscriptionEvent::class));
        }

        $actor = $actor ?? (config('subscriptions.audit.capture_actor', true) ? Auth::user() : null);

        $resolvedToStatus = $toStatus ?? $subscription->getAttribute('status');

        /** @var class-string<SubscriptionEvent> $eventClass */
        $eventClass = config('subscriptions.models.subscription_event', SubscriptionEvent::class);

        return $eventClass::create([
            'subscription_id' => $subscription->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $resolvedToStatus instanceof \BackedEnum ? $resolvedToStatus->value : $resolvedToStatus,
            'payload' => $payload,
            'actor_type' => $actor ? $actor->getMorphClass() : null,
            'actor_id' => $actor?->getAuthIdentifier(),
            'occurred_at' => now(),
        ]);
    }
}
