<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

test('registration routes are disabled', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Intruder',
        'email' => 'intruder@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertNotFound();
});

test('login page does not display a sign up link', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Sign up');
});

test('unauthenticated requests to protected routes redirect to login', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'home',
    'dashboard',
    'appointments.index',
    'appointments.cancelled-history',
    'clients.index',
    'clients.debts',
    'services',
    'inventory.index',
    'purchases.index',
    'finances.index',
    'suppliers.index',
    'expenses.index',
    'reports',
    'profile.edit',
    'appearance.edit',
    'security.edit',
]);

test('unauthenticated requests to parameterised protected routes redirect to login', function (string $routeName, array $parameters) {
    $this->get(route($routeName, $parameters))->assertRedirect(route('login'));
})->with([
    ['clients.show', ['client' => 1]],
    ['appointments.show', ['appointment' => 1]],
    ['inventory.show', ['product' => 1]],
    ['services.show', ['service' => 1]],
    ['services.edit', ['service' => 1]],
]);

test('operator:create command creates the single operator account with verified email', function () {
    $this->artisan('operator:create', [
        '--name' => 'Clinic Operator',
        '--email' => 'Operator@Example.com',
        '--password' => 'StrongPass!123',
    ])
        ->expectsOutputToContain('operator@example.com')
        ->assertSuccessful();

    $user = User::query()->where('email', 'operator@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Clinic Operator')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('StrongPass!123', $user->password))->toBeTrue();
});

test('operator:create command refuses to create a second operator', function () {
    User::factory()->create();

    $this->artisan('operator:create', [
        '--name' => 'Second Operator',
        '--email' => 'second@example.com',
        '--password' => 'StrongPass!123',
    ])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
});

test('operator:create command validates input', function () {
    $this->artisan('operator:create', [
        '--name' => '',
        '--email' => 'not-an-email',
        '--password' => '',
    ])->assertFailed();

    expect(User::query()->count())->toBe(0);
});
