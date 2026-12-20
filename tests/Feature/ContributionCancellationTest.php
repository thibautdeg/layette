<?php

use App\Models\Contribution;
use Illuminate\Support\Facades\URL;

test('a donor can cancel a pending contribution through the signed link', function () {
    $contribution = Contribution::factory()->create(['user_id' => null]);

    $this->post(URL::signedRoute('contribution.cancel', ['contribution' => $contribution->reference]))
        ->assertRedirect($contribution->instructionsUrl());

    expect($contribution->fresh()->isCancelled())->toBeTrue();
});

test('a contribution can not be cancelled without a signed link', function () {
    $contribution = Contribution::factory()->create(['user_id' => null]);

    $this->post(route('contribution.cancel', ['contribution' => $contribution->reference]))
        ->assertForbidden();

    expect($contribution->fresh()->isPending())->toBeTrue();
});

test('a confirmed contribution can not be cancelled by the donor', function () {
    $contribution = Contribution::factory()->confirmed()->create(['user_id' => null]);

    $this->post(URL::signedRoute('contribution.cancel', ['contribution' => $contribution->reference]))
        ->assertForbidden();

    expect($contribution->fresh()->isConfirmed())->toBeTrue();
});

test('the instruction page offers a cancel link only while the contribution is pending', function () {
    $pending = Contribution::factory()->create();
    $confirmed = Contribution::factory()->confirmed()->create();

    $this->get($pending->instructionsUrl())
        ->assertInertia(fn ($page) => $page->whereNot('cancelUrl', null));

    $this->get($confirmed->instructionsUrl())
        ->assertInertia(fn ($page) => $page->where('cancelUrl', null));
});
