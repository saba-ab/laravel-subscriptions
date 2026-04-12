<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Saba\Subscriptions\Contracts\Subscribable;
use Saba\Subscriptions\Enums\SubscriptionStatus;
use Saba\Subscriptions\Events\GraceEntered;
use Saba\Subscriptions\Events\SubscriptionCanceled;
use Saba\Subscriptions\Events\SubscriptionEnded;
use Saba\Subscriptions\Events\SubscriptionPaused;
use Saba\Subscriptions\Events\SubscriptionPlanChanged;
use Saba\Subscriptions\Events\SubscriptionRenewed;
use Saba\Subscriptions\Events\SubscriptionResumed;
use Saba\Subscriptions\Events\SubscriptionStarted;
use Saba\Subscriptions\Events\SubscriptionUncanceled;
use Saba\Subscriptions\Events\TrialEnded;
use Saba\Subscriptions\Exceptions\DuplicateSubscriptionSlugException;
use Saba\Subscriptions\Exceptions\InvalidStateTransitionException;
use Saba\Subscriptions\Models\Plan;
use Saba\Subscriptions\Models\Subscription;
use Saba\Subscriptions\Models\SubscriptionItem;
use Saba\Subscriptions\Support\Period;
use Saba\Subscriptions\Support\StateTransition;

class SubscriptionManager
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Dispatcher $events,
    ) {}

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function subscribe(
        Subscribable $subscriber,
        Plan $plan,
        string $slug = 'default',
        ?int $quantity = null,
        ?Carbon $startAt = null,
        ?array $metadata = null,
    ): Subscription {
        return DB::transaction(function () use ($subscriber, $plan, $slug, $quantity, $startAt, $metadata) {
            /** @var class-string<Subscription> $subscriptionClass */
            $subscriptionClass = config('subscriptions.models.subscription', Subscription::class);

            $existing = $subscriptionClass::where('subscriber_type', $subscriber->getMorphClass())
                ->where('subscriber_id', $subscriber->getKey())
                ->where('slug', $slug)
                ->where('status', '!=', SubscriptionStatus::Ended)
                ->exists();

            if ($existing) {
                throw new DuplicateSubscriptionSlugException($slug);
            }

            $startAt = $startAt ?? Carbon::now();
            $period = new Period($plan->billing_interval, $plan->billing_interval_count);
            $periodEnd = $period->end($startAt);

            $hasTrial = $plan->trial_days > 0;
            $status = $hasTrial ? SubscriptionStatus::Trialing : SubscriptionStatus::Active;

            $subscription = $subscriptionClass::create([
                'subscriber_type' => $subscriber->getMorphClass(),
                'subscriber_id' => $subscriber->getKey(),
                'plan_id' => $plan->id,
                'slug' => $slug,
                'status' => $status,
                'quantity' => $quantity ?? 1,
                'current_period_start' => $startAt,
                'current_period_end' => $hasTrial ? $startAt->copy()->addDays($plan->trial_days) : $periodEnd,
                'trial_ends_at' => $hasTrial ? $startAt->copy()->addDays($plan->trial_days) : null,
                'metadata' => $metadata,
            ]);

            /** @var class-string<SubscriptionItem> $itemClass */
            $itemClass = config('subscriptions.models.subscription_item', SubscriptionItem::class);

            $itemClass::create([
                'subscription_id' => $subscription->id,
                'itemable_type' => config('subscriptions.models.plan', Plan::class),
                'itemable_id' => $plan->id,
                'quantity' => $quantity ?? 1,
                'period_start' => $subscription->current_period_start,
                'period_end' => $subscription->current_period_end,
            ]);

            $this->audit->log(
                $subscription,
                'subscription_started',
                ['plan_slug' => $plan->slug, 'trial' => $hasTrial],
                fromStatus: null,
                toStatus: $status->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionStarted($subscription)
            ));

            return $subscription;
        });
    }

    public function renew(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $fromStatus = $subscription->status;
            $plan = $this->loadPlan($subscription);

            if ($fromStatus === SubscriptionStatus::Trialing) {
                $newStatus = StateTransition::resolve($fromStatus, 'renew');
                $previousPeriodEnd = $this->requirePeriodEnd($subscription);

                $period = new Period($plan->billing_interval, $plan->billing_interval_count);
                $newStart = Carbon::now();
                $newEnd = $period->end($newStart);

                $subscription->update([
                    'status' => $newStatus,
                    'current_period_start' => $newStart,
                    'current_period_end' => $newEnd,
                    'trial_ends_at' => null,
                ]);

                $subscription->items()
                    ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                    ->where('itemable_id', $plan->id)
                    ->update([
                        'period_start' => $newStart,
                        'period_end' => $newEnd,
                        'used_quantity' => 0,
                    ]);

                $this->audit->log(
                    $subscription,
                    'trial_ended_and_renewed',
                    ['converted_to_active' => true],
                    fromStatus: $fromStatus->value,
                    toStatus: $newStatus->value,
                );

                DB::afterCommit(function () use ($subscription, $previousPeriodEnd, $newEnd) {
                    $this->events->dispatch(new TrialEnded($subscription, convertedToActive: true));
                    $this->events->dispatch(new SubscriptionRenewed($subscription, $previousPeriodEnd, $newEnd));
                });

                return $subscription;
            }

            $newStatus = StateTransition::resolve($fromStatus, 'renew');
            $previousPeriodEnd = $this->requirePeriodEnd($subscription);

            $period = new Period($plan->billing_interval, $plan->billing_interval_count);
            $newStart = $previousPeriodEnd->copy();
            $newEnd = $period->end($newStart);

            $updateData = [
                'status' => $newStatus,
                'current_period_start' => $newStart,
                'current_period_end' => $newEnd,
            ];

            if ($fromStatus === SubscriptionStatus::Grace) {
                $updateData['grace_ends_at'] = null;
            }

            $subscription->update($updateData);

            $subscription->items()
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->where('itemable_id', $plan->id)
                ->update([
                    'period_start' => $newStart,
                    'period_end' => $newEnd,
                    'used_quantity' => 0,
                ]);

            $this->audit->log(
                $subscription,
                'subscription_renewed',
                ['previous_period_end' => $previousPeriodEnd->toIso8601String(), 'new_period_end' => $newEnd->toIso8601String()],
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionRenewed($subscription, $previousPeriodEnd, $newEnd)
            ));

            return $subscription;
        });
    }

    public function changePlan(
        Subscription $subscription,
        Plan $newPlan,
    ): Subscription {
        return DB::transaction(function () use ($subscription, $newPlan) {
            $fromStatus = $subscription->status;
            StateTransition::resolve($fromStatus, 'change_plan');

            $previousPlan = $this->loadPlan($subscription);

            $subscription->update([
                'plan_id' => $newPlan->id,
            ]);

            $planItem = $subscription->items()
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->where('itemable_id', $previousPlan->id)
                ->first();

            if ($planItem) {
                $planItem->update([
                    'itemable_id' => $newPlan->id,
                    'used_quantity' => 0,
                ]);
            }

            $subscription->load('plan');

            $this->audit->log(
                $subscription,
                'plan_changed',
                ['previous_plan' => $previousPlan->slug, 'new_plan' => $newPlan->slug],
                fromStatus: $fromStatus->value,
                toStatus: $fromStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionPlanChanged($subscription, $previousPlan, $newPlan)
            ));

            return $subscription;
        });
    }

    public function cancel(
        Subscription $subscription,
        bool $immediately = false,
    ): Subscription {
        return DB::transaction(function () use ($subscription, $immediately) {
            $fromStatus = $subscription->status;

            if ($immediately) {
                $newStatus = StateTransition::resolve($fromStatus, 'cancel_immediately');

                $subscription->update([
                    'status' => $newStatus,
                    'canceled_at' => Carbon::now(),
                    'ends_at' => Carbon::now(),
                ]);

                $this->audit->log(
                    $subscription,
                    'subscription_canceled',
                    ['immediately' => true],
                    fromStatus: $fromStatus->value,
                    toStatus: $newStatus->value,
                );

                DB::afterCommit(function () use ($subscription) {
                    $this->events->dispatch(new SubscriptionCanceled($subscription, immediately: true));
                    $this->events->dispatch(new SubscriptionEnded($subscription, reason: 'canceled'));
                });

                return $subscription;
            }

            $newStatus = StateTransition::resolve($fromStatus, 'cancel');

            $subscription->update([
                'status' => $newStatus,
                'canceled_at' => Carbon::now(),
            ]);

            $this->audit->log(
                $subscription,
                'subscription_canceled',
                ['immediately' => false],
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionCanceled($subscription, immediately: false)
            ));

            return $subscription;
        });
    }

    public function uncancel(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $fromStatus = $subscription->status;
            $newStatus = StateTransition::resolve($fromStatus, 'uncancel');

            $subscription->update([
                'status' => $newStatus,
                'canceled_at' => null,
            ]);

            $this->audit->log(
                $subscription,
                'subscription_uncanceled',
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionUncanceled($subscription)
            ));

            return $subscription;
        });
    }

    public function pause(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $fromStatus = $subscription->status;
            $newStatus = StateTransition::resolve($fromStatus, 'pause');

            $subscription->update([
                'status' => $newStatus,
                'paused_at' => Carbon::now(),
            ]);

            $this->audit->log(
                $subscription,
                'subscription_paused',
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionPaused($subscription)
            ));

            return $subscription;
        });
    }

    public function resume(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $fromStatus = $subscription->status;
            $newStatus = StateTransition::resolve($fromStatus, 'resume');

            $pausedAt = $subscription->paused_at ?? throw new \RuntimeException('Subscription has no paused_at date.');
            $now = Carbon::now();
            $pausedSeconds = (int) $pausedAt->diffInSeconds($now);

            $currentPeriodEnd = $subscription->current_period_end ?? throw new \RuntimeException('Subscription has no current_period_end date.');
            $newPeriodEnd = $currentPeriodEnd->copy()->addSeconds($pausedSeconds);

            $subscription->update([
                'status' => $newStatus,
                'paused_at' => null,
                'current_period_end' => $newPeriodEnd,
            ]);

            $subscription->items()
                ->where('itemable_type', config('subscriptions.models.plan', Plan::class))
                ->where('itemable_id', $subscription->plan_id)
                ->update([
                    'period_end' => $newPeriodEnd,
                ]);

            $this->audit->log(
                $subscription,
                'subscription_resumed',
                ['paused_seconds' => $pausedSeconds],
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionResumed($subscription, $pausedSeconds)
            ));

            return $subscription;
        });
    }

    public function end(Subscription $subscription, string $reason = 'manual'): Subscription
    {
        return DB::transaction(function () use ($subscription, $reason) {
            $fromStatus = $subscription->status;

            $trigger = match ($fromStatus) {
                SubscriptionStatus::Trialing => 'tick_trial_expired',
                SubscriptionStatus::Active => 'tick_period_ended_without_grace',
                SubscriptionStatus::Grace => 'tick_grace_expired',
                SubscriptionStatus::Canceled => 'tick_period_ended',
                default => throw new InvalidStateTransitionException($fromStatus, 'end'),
            };

            $newStatus = StateTransition::resolve($fromStatus, $trigger);

            $subscription->update([
                'status' => $newStatus,
                'ends_at' => Carbon::now(),
            ]);

            $this->audit->log(
                $subscription,
                'subscription_ended',
                ['reason' => $reason],
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new SubscriptionEnded($subscription, reason: $reason)
            ));

            return $subscription;
        });
    }

    public function enterGrace(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $fromStatus = $subscription->status;
            $newStatus = StateTransition::resolve($fromStatus, 'tick_period_ended_with_grace');

            $plan = $this->loadPlan($subscription);
            $graceDays = $plan->grace_days;

            // Grace period starts from the end of the billing period, not from now()
            $currentPeriodEnd = $subscription->current_period_end ?? throw new \RuntimeException('Subscription has no current_period_end date.');
            $graceEndsAt = $currentPeriodEnd->copy()->addDays($graceDays);

            $subscription->update([
                'status' => $newStatus,
                'grace_ends_at' => $graceEndsAt,
            ]);

            $this->audit->log(
                $subscription,
                'grace_entered',
                ['grace_days' => $graceDays],
                fromStatus: $fromStatus->value,
                toStatus: $newStatus->value,
            );

            DB::afterCommit(fn () => $this->events->dispatch(
                new GraceEntered($subscription)
            ));

            return $subscription;
        });
    }

    private function loadPlan(Subscription $subscription): Plan
    {
        return $subscription->plan ?? throw new \RuntimeException('Subscription has no associated plan.');
    }

    private function requirePeriodEnd(Subscription $subscription): Carbon
    {
        return $subscription->current_period_end ?? throw new \RuntimeException('Subscription has no current_period_end date.');
    }
}
