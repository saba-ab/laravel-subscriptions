<?php

declare(strict_types=1);

namespace Saba\Subscriptions;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Saba\Subscriptions\Commands\TickCommand;
use Saba\Subscriptions\Contracts\Subscribable;
use Saba\Subscriptions\Http\Middleware\RequireFeature;
use Saba\Subscriptions\Http\Middleware\RequireSubscription;
use Saba\Subscriptions\Services\AddonManager;
use Saba\Subscriptions\Services\AuditLogger;
use Saba\Subscriptions\Services\EntitlementResolver;
use Saba\Subscriptions\Services\FeatureConsumer;
use Saba\Subscriptions\Services\LifecycleTicker;
use Saba\Subscriptions\Services\SubscriptionManager;
use Saba\Subscriptions\View\BladeDirectives;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class SubscriptionsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('subscriptions')
            ->hasConfigFile()
            ->hasMigrations([
                '2025_01_01_000001_create_plans_table',
                '2025_01_01_000002_create_features_table',
                '2025_01_01_000003_create_plan_features_table',
                '2025_01_01_000004_create_addons_table',
                '2025_01_01_000005_create_addon_features_table',
                '2025_01_01_000006_create_subscriptions_table',
                '2025_01_01_000007_create_subscription_items_table',
                '2025_01_01_000008_create_feature_consumptions_table',
                '2025_01_01_000009_create_subscription_events_table',
            ])
            ->hasCommand(TickCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(EntitlementResolver::class);
        $this->app->singleton(SubscriptionManager::class);
        $this->app->singleton(FeatureConsumer::class);
        $this->app->singleton(AddonManager::class);
        $this->app->singleton(LifecycleTicker::class);
    }

    public function packageBooted(): void
    {
        $this->registerBladeDirectives();
        $this->registerMiddleware();
        $this->registerGate();
        $this->registerSchedule();
    }

    private function registerBladeDirectives(): void
    {
        Blade::if('subscribed', function (?string $slug = null) {
            return BladeDirectives::subscribed($slug);
        });

        Blade::if('feature', function (string $featureSlug) {
            return BladeDirectives::feature($featureSlug);
        });

        Blade::if('notfeature', function (string $featureSlug) {
            return BladeDirectives::notfeature($featureSlug);
        });
    }

    private function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('subscription', RequireSubscription::class);
        $router->aliasMiddleware('feature', RequireFeature::class);
    }

    private function registerGate(): void
    {
        Gate::before(function ($user, string $ability) {
            if (! str_starts_with($ability, 'feature.')) {
                return null;
            }

            if (! ($user instanceof Subscribable)) {
                return null;
            }

            $featureSlug = substr($ability, 8);

            return $user->canUseFeature($featureSlug) ?: null;
        });
    }

    private function registerSchedule(): void
    {
        if (! config('subscriptions.tick.enabled', true)) {
            return;
        }

        $this->app->afterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('subs:tick')->hourly();
        });
    }
}
