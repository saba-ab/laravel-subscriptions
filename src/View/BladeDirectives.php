<?php

declare(strict_types=1);

namespace Saba\Subscriptions\View;

use Illuminate\Support\Facades\Auth;
use Saba\Subscriptions\Contracts\Subscribable;

class BladeDirectives
{
    public static function subscribed(?string $slug = null): bool
    {
        $user = Auth::user();

        if (! $user instanceof Subscribable) {
            return false;
        }

        return $user->isSubscribed($slug);
    }

    public static function feature(string $featureSlug): bool
    {
        $user = Auth::user();

        if (! $user instanceof Subscribable) {
            return false;
        }

        return $user->canUseFeature($featureSlug);
    }

    public static function notfeature(string $featureSlug): bool
    {
        return ! static::feature($featureSlug);
    }
}
