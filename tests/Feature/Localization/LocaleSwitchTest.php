<?php

use App\Enums\Locale;
use App\Models\User;

test('authenticated user sees ui in english by default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="en"', escape: false)
        ->assertSee('Dashboard')
        ->assertSee('Clients');
});

test('switching language persists to users.locale and survives a new session', function () {
    $user = User::factory()->create(['locale' => Locale::English->value]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => Locale::Georgian->value])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->locale)->toBe(Locale::Georgian);

    // Simulate a brand new session for the same user
    $this->flushSession();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="ka"', escape: false)
        ->assertSee('მთავარი')
        ->assertSee('კლიენტები');

    // Switch back to English
    $this->actingAs($user->fresh())
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => Locale::English->value])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('switching language rejects unsupported locales', function () {
    $user = User::factory()->create(['locale' => Locale::English->value]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => 'fr'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('locale');

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('guests cannot switch locale', function () {
    $this->post(route('locale.update'), ['locale' => Locale::Georgian->value])
        ->assertRedirect(route('login'));
});
