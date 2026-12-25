<?php

use App\Models\Client;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

test('client can be created', function () {
    $client = Client::factory()->create([
        'name' => 'Test Client',
        'phone' => '+995 555 123456',
        'email' => 'test@example.com',
        'birth_date' => '1990-01-01',
        'notes' => 'Test notes',
    ]);

    expect($client->name)->toBe('Test Client')
        ->and($client->phone)->toBe('+995 555 123456')
        ->and($client->email)->toBe('test@example.com')
        ->and($client->birth_date)->toBeInstanceOf(CarbonInterface::class)
        ->and($client->notes)->toBe('Test notes')
        ->and($client->exists)->toBeTrue();
});

test('client factory works', function () {
    $client = Client::factory()->create();

    expect($client->name)->not()->toBeEmpty()
        ->and($client->deleted_at)->toBeNull();
});

test('client can be updated', function () {
    $client = Client::factory()->create(['name' => 'Original Name']);

    $client->update([
        'name' => 'Updated Name',
        'phone' => '+995 555 999999',
    ]);

    expect($client->fresh()->name)->toBe('Updated Name')
        ->and($client->fresh()->phone)->toBe('+995 555 999999');
});

test('client soft delete works', function () {
    $client = Client::factory()->create();

    $client->delete();

    expect($client->fresh()->deleted_at)->not()->toBeNull()
        ->and(Client::all()->count())->toBe(0)
        ->and(Client::withTrashed()->count())->toBe(1);
});

test('client can be restored from soft delete', function () {
    $client = Client::factory()->create();

    $client->delete();
    $client->restore();

    expect($client->fresh()->deleted_at)->toBeNull()
        ->and(Client::all()->count())->toBe(1);
});

test('client name is required', function () {
    $validator = Validator::make(['name' => ''], Client::rules());
    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('name'))->toBeTrue();
});

test('client phone is required', function () {
    $validator = Validator::make([
        'name' => 'Test Client',
        'phone' => '',
    ], Client::rules());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('phone'))->toBeTrue();
});

test('client email is unique when provided', function () {
    Client::factory()->create(['email' => 'unique@example.com']);
    $validator = Validator::make(['email' => 'unique@example.com'], Client::rules());
    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('email'))->toBeTrue();
});
