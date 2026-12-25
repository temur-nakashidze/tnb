<?php

use App\Models\Client;
use App\Models\ClientPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a guest cannot download a client photo', function () {
    $client = Client::factory()->create();
    $photo = ClientPhoto::factory()->for($client)->create();

    $this->get(route('clients.photos.download', ['client' => $client, 'photo' => $photo]))
        ->assertRedirect('/login');
});

test('an authenticated user can upload a private client photo', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $upload = UploadedFile::fake()->image('before.jpg');

    Livewire::actingAs($user)
        ->test('pages::clients.client-profile', ['client' => $client])
        ->set('photo', $upload)
        ->set('photoLabel', 'before')
        ->set('photoTakenOn', '2026-12-22')
        ->call('uploadPhoto')
        ->assertSet('showUploadModal', false);

    $photo = ClientPhoto::where('client_id', $client->id)->firstOrFail();

    expect($photo->label)->toBe('before')
        ->and($photo->taken_on?->toDateString())->toBe('2026-12-22')
        ->and($photo->original_name)->toBe('before.jpg');

    Storage::disk('local')->assertExists($photo->path);
    expect($photo->path)->not->toContain('/storage/');
});

test('a client photo upload rejects invalid content', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = Client::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::clients.client-profile', ['client' => $client])
        ->set('photo', UploadedFile::fake()->create('notes.txt', 20, 'text/plain'))
        ->set('photoLabel', 'other')
        ->call('uploadPhoto')
        ->assertHasErrors(['photo']);

    expect(ClientPhoto::where('client_id', $client->id)->count())->toBe(0);
});

test('an authenticated user cannot download another client photo through a mismatched route', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $otherClient = Client::factory()->create();
    $photo = ClientPhoto::factory()->for($otherClient)->create([
        'path' => 'client-photos/secret.jpg',
    ]);
    Storage::disk('local')->put($photo->path, 'secret');

    $this->actingAs($user)
        ->get(route('clients.photos.download', ['client' => $client, 'photo' => $photo]))
        ->assertNotFound();
});

test('an authenticated user can download a private client photo', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $photo = ClientPhoto::factory()->for($client)->create([
        'path' => 'client-photos/private.jpg',
        'mime' => 'image/jpeg',
    ]);
    Storage::disk('local')->put($photo->path, 'private-image');

    $this->actingAs($user)
        ->get(route('clients.photos.download', ['client' => $client, 'photo' => $photo]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
});

test('deleting a photo removes its private file and database record', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $photo = ClientPhoto::factory()->for($client)->create([
        'path' => 'client-photos/delete-me.jpg',
    ]);
    Storage::disk('local')->put($photo->path, 'image');

    Livewire::actingAs($user)
        ->test('pages::clients.client-profile', ['client' => $client])
        ->call('confirmPhotoDelete', $photo->id)
        ->assertSet('confirmPhotoDelete', true)
        ->call('deletePhoto');

    expect(ClientPhoto::find($photo->id))->toBeNull();
    Storage::disk('local')->assertMissing($photo->path);
});
