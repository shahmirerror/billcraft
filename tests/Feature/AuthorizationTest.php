<?php

use App\Enums\UserRole;
use App\Filament\Pages\ManageCompany;
use App\Filament\Resources\Users\UserResource;
use App\Models\Company;
use App\Models\User;

beforeEach(function () {
    Company::factory()->create();
});

it('lets an owner manage users and company settings', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $this->actingAs($owner);

    expect($owner->can('viewAny', User::class))->toBeTrue()
        ->and($owner->can('create', User::class))->toBeTrue()
        ->and(UserResource::canViewAny())->toBeTrue()
        ->and(ManageCompany::canAccess())->toBeTrue();
});

it('forbids a member from managing users and company settings', function () {
    $member = User::factory()->create(['role' => UserRole::Member]);
    $this->actingAs($member);

    expect($member->can('viewAny', User::class))->toBeFalse()
        ->and($member->can('create', User::class))->toBeFalse()
        ->and(UserResource::canViewAny())->toBeFalse()
        ->and(ManageCompany::canAccess())->toBeFalse();
});

it('never lets an owner delete their own account', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $other = User::factory()->create(['role' => UserRole::Member]);

    expect($owner->can('delete', $owner))->toBeFalse()
        ->and($owner->can('delete', $other))->toBeTrue();
});
