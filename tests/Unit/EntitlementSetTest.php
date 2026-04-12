<?php

declare(strict_types=1);

use Saba\Subscriptions\Models\Feature;
use Saba\Subscriptions\Support\EntitlementSet;

function createFeatureStub(string $slug = 'api-calls'): Feature
{
    $feature = new Feature;
    $feature->forceFill(['slug' => $slug]);

    return $feature;
}

it('returns true from wouldExceed when amount plus used exceeds limit', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 90,
        isUnlimited: false,
        isPostpaid: false,
    );

    expect($entitlement->wouldExceed(11))->toBeTrue()
        ->and($entitlement->wouldExceed(10))->toBeFalse(); // exactly at limit is not exceeding
});

it('returns false from wouldExceed when amount plus used is within limit', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 90,
        isUnlimited: false,
        isPostpaid: false,
    );

    expect($entitlement->wouldExceed(9))->toBeFalse();
});

it('returns false from wouldExceed when isUnlimited', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 90,
        isUnlimited: true,
        isPostpaid: false,
    );

    expect($entitlement->wouldExceed(1000))->toBeFalse();
});

it('calculates remainingAfter correctly', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 40,
        isUnlimited: false,
        isPostpaid: false,
    );

    expect($entitlement->remainingAfter(30))->toBe(30)
        ->and($entitlement->remainingAfter(60))->toBe(0)
        ->and($entitlement->remainingAfter(70))->toBe(0);
});

it('returns PHP_INT_MAX for remainingAfter when unlimited', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 90,
        isUnlimited: true,
        isPostpaid: false,
    );

    expect($entitlement->remainingAfter(1000))->toBe(PHP_INT_MAX);
});

it('calculates remaining correctly', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 60,
        isUnlimited: false,
        isPostpaid: false,
    );

    expect($entitlement->remaining())->toBe(40);
});

it('returns PHP_INT_MAX for remaining when unlimited', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 0,
        used: 0,
        isUnlimited: true,
        isPostpaid: false,
    );

    expect($entitlement->remaining())->toBe(PHP_INT_MAX);
});

it('exposes isPostpaid as a readable property', function () {
    $postpaid = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 0,
        isUnlimited: false,
        isPostpaid: true,
    );

    $prepaid = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 100,
        used: 0,
        isUnlimited: false,
        isPostpaid: false,
    );

    expect($postpaid->isPostpaid)->toBeTrue()
        ->and($prepaid->isPostpaid)->toBeFalse();
});

it('clamps remaining to zero when used exceeds limit', function () {
    $entitlement = new EntitlementSet(
        feature: createFeatureStub(),
        limit: 50,
        used: 80,
        isUnlimited: false,
        isPostpaid: true,
    );

    expect($entitlement->remaining())->toBe(0)
        ->and($entitlement->remainingAfter(5))->toBe(0);
});
