<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Saba\Subscriptions\Contracts\Subscribable;
use Symfony\Component\HttpFoundation\Response;

class RequireSubscription
{
    public function handle(Request $request, Closure $next, ?string $slug = null): Response
    {
        $user = $request->user();

        if (! $user instanceof Subscribable) {
            abort(402, 'Payment Required');
        }

        $isSubscribed = $slug !== null
            ? $user->isSubscribed($slug)
            : $user->isSubscribed();

        if (! $isSubscribed) {
            abort(402, 'Payment Required');
        }

        return $next($request);
    }
}
