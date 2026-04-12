<?php

declare(strict_types=1);

use Carbon\Carbon;
use Saba\Subscriptions\Enums\BillingInterval;
use Saba\Subscriptions\Support\Period;

it('calculates next daily period', function () {
    $period = new Period(BillingInterval::Day);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-01-02 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-01-03 00:00:00');
});

it('calculates next weekly period', function () {
    $period = new Period(BillingInterval::Week);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-01-08 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-01-15 00:00:00');
});

it('calculates next monthly period', function () {
    $period = new Period(BillingInterval::Month);
    $from = Carbon::parse('2025-01-15 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-02-15 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-03-15 00:00:00');
});

it('calculates next yearly period', function () {
    $period = new Period(BillingInterval::Year);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2026-01-01 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2027-01-01 00:00:00');
});

it('handles interval count greater than 1 for months', function () {
    $period = new Period(BillingInterval::Month, 3);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-04-01 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-07-01 00:00:00');
});

it('handles interval count greater than 1 for days', function () {
    $period = new Period(BillingInterval::Day, 14);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-01-15 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-01-29 00:00:00');
});

it('handles interval count greater than 1 for weeks', function () {
    $period = new Period(BillingInterval::Week, 2);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $next = $period->next($from);

    expect($next['start']->toDateTimeString())->toBe('2025-01-15 00:00:00')
        ->and($next['end']->toDateTimeString())->toBe('2025-01-29 00:00:00');
});

it('returns the start as a copy of the from date', function () {
    $period = new Period(BillingInterval::Month);
    $from = Carbon::parse('2025-06-15 12:30:00');

    $start = $period->start($from);

    expect($start->toDateTimeString())->toBe('2025-06-15 12:30:00')
        ->and($start)->not->toBe($from); // different object
});

it('returns the end date correctly', function () {
    $period = new Period(BillingInterval::Month);
    $from = Carbon::parse('2025-01-15 00:00:00');

    $end = $period->end($from);

    expect($end->toDateTimeString())->toBe('2025-02-15 00:00:00');
});

it('does not mutate the original from date', function () {
    $period = new Period(BillingInterval::Month, 3);
    $from = Carbon::parse('2025-01-01 00:00:00');

    $period->next($from);

    expect($from->toDateTimeString())->toBe('2025-01-01 00:00:00');
});
