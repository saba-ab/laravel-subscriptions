<?php

declare(strict_types=1);

namespace Saba\Subscriptions\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Saba\Subscriptions\Concerns\HasSubscriptions;
use Saba\Subscriptions\Contracts\Subscribable;

class User extends Authenticatable implements Subscribable
{
    use HasSubscriptions;

    protected $guarded = [];
}
