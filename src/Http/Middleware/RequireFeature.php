<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Saba\Subscriptions\Contracts\Subscribable;
use Symfony\Component\HttpFoundation\Response;

class RequireFeature
{
    public function handle(Request $request, Closure $next, string $featureSlug): Response
    {
        $user = $request->user();

        if (! $user instanceof Subscribable) {
            abort(403, 'Forbidden');
        }

        if (! $user->canUseFeature($featureSlug)) {
            abort(403, 'Forbidden');
        }

        return $next($request);
    }
}
