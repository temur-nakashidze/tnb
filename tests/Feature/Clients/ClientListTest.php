<?php

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('clients index page renders', function () {
    $client = Client::factory()->create(['name' => 'Test Client', 'phone' => '+995 555 123456']);

    Livewire::test('pages::clients.index')
        ->assertSee('Test Client')
        ->assertSee('+995 555 123456');
});

test('clients index page shows empty state when no clients', function () {
    Livewire::test('pages::clients.index')
        ->assertSee('No clients found.');
});

test('client search works', function () {
    Client::factory()->create(['name' => 'John Doe', 'phone' => '+995 555 111111']);
    Client::factory()->create(['name' => 'Jane Smith', 'phone' => '+995 555 222222']);

    Livewire::test('pages::clients.index')
        ->set('search', 'John')
        ->assertSee('John Doe')
        ->assertDontSee('Jane Smith');
});

test('client can be created via modal', function () {
    Livewire::test('pages::clients.index')
        ->call('openCreateModal')
        ->assertSet('showCreateModal', true)
        ->set('formData.name', 'New Client')
        ->set('formData.phone', '+995 555 999999')
        ->set('formData.email', 'new@example.com')
        ->set('formData.birth_date', '1990-01-01')
        ->set('formData.notes', 'Test notes')
        ->call('saveClient')
        ->assertSet('showCreateModal', false)
        ->assertSee('New Client');

    $this->assertDatabaseHas('clients', [
        'name' => 'New Client',
        'phone' => '+995 555 999999',
        'email' => 'new@example.com',
    ]);
});

test('client creation requires name and phone', function () {
    Livewire::test('pages::clients.index')
        ->call('openCreateModal')
        ->set('formData.name', '')
        ->set('formData.phone', '')
        ->call('saveClient')
        ->assertHasErrors(['formData.name', 'formData.phone']);
});

test('client email must be unique', function () {
    Client::factory()->create(['email' => 'unique@example.com']);

    Livewire::test('pages::clients.index')
        ->call('openCreateModal')
        ->set('formData.name', 'Another Client')
        ->set('formData.phone', '+995 555 888888')
        ->set('formData.email', 'unique@example.com')
        ->call('saveClient')
        ->assertHasErrors(['formData.email']);
});

test('client can be edited via modal', function () {
    $client = Client::factory()->create(['name' => 'Original Name', 'phone' => '+995 555 111111']);

    Livewire::test('pages::clients.index')
        ->call('openEditModal', $client->id)
        ->assertSet('editingClientId', $client->id)
        ->assertSet('formData.name', 'Original Name')
        ->set('formData.name', 'Updated Name')
        ->set('formData.phone', '+995 555 222222')
        ->call('saveClient')
        ->assertSet('showCreateModal', false);

    $this->assertDatabaseHas('clients', [
        'id' => $client->id,
        'name' => 'Updated Name',
        'phone' => '+995 555 222222',
    ]);
});

test('client can be soft deleted', function () {
    $client = Client::factory()->create(['name' => 'To Delete']);

    Livewire::test('pages::clients.index')
        ->call('confirmDelete', $client->id)
        ->assertSet('confirmDelete', true)
        ->call('deleteClient')
        ->assertSet('confirmDelete', false);

    $this->assertSoftDeleted('clients', ['id' => $client->id]);
    $this->assertDatabaseCount('clients', 1);
});

test('quick add request opens the client form', function () {
    Livewire::test('pages::clients.index')
        ->dispatch('open-add-new-client')
        ->assertSet('showCreateModal', true);
});

test('client profile renders zero data for a client with no history', function () {
    $client = Client::factory()->create([
        'name' => 'Profile Client',
        'phone' => '+995 555 000000',
        'notes' => null,
    ]);

    Livewire::test('pages::clients.client-profile', ['client' => $client])
        ->assertSee('Profile Client')
        ->assertSee('+995 555 000000')
        ->assertSee('€0.00')
        ->assertSee('Appointments')
        ->assertSee('Photos')
        ->assertSee('Financial history')
        ->assertSee('Notes')
        ->assertSee('No appointments');
});

test('pagination works', function () {
    Client::factory()->count(30)->sequence(
        fn ($sequence) => ['name' => sprintf('Client %02d', $sequence->index + 1)],
    )->create();

    Livewire::test('pages::clients.index')
        ->assertSee('Client 01')
        ->assertDontSee('Client 30');
});
