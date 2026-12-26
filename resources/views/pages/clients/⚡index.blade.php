<?php

use App\Actions\Clients\DeleteClient;
use App\Queries\Clients\ClientQuery;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Clients')] class extends Component {
    use WithPagination;

    public bool $pinging = false;
    public string $search = '';
    public string $status = 'all';
    public bool $withDebtOnly = false;

    public bool $showCreateModal = false;
    #[Locked]
    public ?int $editingClientId = null;
    public array $formData = [
        'name' => '',
        'phone' => '',
        'email' => '',
        'birth_date' => '',
        'notes' => '',
    ];

    public bool $confirmDelete = false;
    #[Locked]
    public ?int $clientToDelete = null;

    public array $clients = [];
    public string $paginationLinks = '';

    public function mount(): void
    {
        $this->loadClients();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->loadClients();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
        $this->loadClients();
    }

    public function updatedWithDebtOnly(): void
    {
        $this->resetPage();
        $this->loadClients();
    }

    public function loadClients(): void
    {
        $paginator = app(ClientQuery::class)->getPaginated($this->search ?: null, $this->status !== 'all' ? $this->status : null, $this->withDebtOnly);

        $this->clients = $paginator->items();
        $this->paginationLinks = $paginator->links()->toHtml();
    }

    protected function rules(): array
    {
        $client = new \App\Models\Client();
        $ignoreId = $this->editingClientId;
        $rules = $client->rules($ignoreId);

        return collect($rules)->mapWithKeys(fn(array $fieldRules, string $field): array => ["formData.$field" => $fieldRules])->all();
    }

    public function donePinging(): void
    {
        $this->pinging = false;
    }

    #[On('open-add-new-client')]
    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function openEditModal(int $clientId): void
    {
        $client = \App\Models\Client::findOrFail($clientId);
        $this->editingClientId = $client->id;
        $this->formData = [
            'name' => $client->name,
            'phone' => $client->phone ?? '',
            'email' => $client->email ?? '',
            'birth_date' => $client->birth_date?->format('Y-m-d') ?? '',
            'notes' => $client->notes ?? '',
        ];
        $this->showCreateModal = true;
    }

    public function confirmDelete(int $clientId): void
    {
        $this->clientToDelete = $clientId;
        $this->confirmDelete = true;
    }

    public function deleteClient(DeleteClient $deleteClient): void
    {
        if (!$this->clientToDelete) {
            return;
        }

        $client = \App\Models\Client::withTrashed()->findOrFail($this->clientToDelete);
        $deleteClient->handle($client);

        $this->confirmDelete = false;
        $this->clientToDelete = null;
        $this->loadClients();

        $this->dispatch('notify', message: __('clients.client_deleted'));
    }

    public function saveClient(): void
    {
        $this->validate();

        if ($this->editingClientId) {
            app(\App\Actions\Clients\UpdateClient::class)->handle(\App\Models\Client::findOrFail($this->editingClientId), $this->formData);
            $this->dispatch('notify', message: __('clients.client_updated'));
        } else {
            app(\App\Actions\Clients\CreateClient::class)->handle($this->formData);
            $this->dispatch('notify', message: __('clients.client_created'));
        }

        $this->showCreateModal = false;
        $this->resetForm();
        $this->loadClients();
    }

    private function resetForm(): void
    {
        $this->editingClientId = null;
        $this->formData = [
            'name' => '',
            'phone' => '',
            'email' => '',
            'birth_date' => '',
            'notes' => '',
        ];
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="space-y-8">
        <x-page-header title="{{ __('clients.title') }}">
            <x-slot:actions>
                <flux:toggle icon="megaphone" wire:model.live="pinging" label="{{ __('common.ping_clients') }}" />
                <flux:button variant="primary" icon="user-plus-ph" wire:click="openCreateModal">
                    {{ __('clients.add_client') }}</flux:button>
            </x-slot:actions>
        </x-page-header>
        <div class="space-y-6">

            {{-- Toolbar --}}
            <div class="flex items-center gap-2 flex-wrap">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="{{ __('clients.search_placeholder') }}" class="max-w-md" />
                <flux:spacer />
                <flux:toggle icon="receipt-x-ph" wire:model="withDebtOnly">{{ __('clients.who_owes_me') }}</flux:toggle>
                <flux:select wire:model="status" class="w-40">
                    <flux:select.option value="all">{{ __('clients.status_all') }}</flux:select.option>
                    <flux:select.option value="vip">{{ __('clients.status_vip') }}</flux:select.option>
                    <flux:select.option value="regular">{{ __('clients.status_regular') }}</flux:select.option>
                    <flux:select.option value="new">{{ __('clients.status_new') }}</flux:select.option>
                    <flux:select.option value="attention">{{ __('clients.status_attention') }}</flux:select.option>
                </flux:select>
            </div>
            @if ($pinging)
                <flux:callout wire:transition icon="whatsapp-logo-ph" variant="secondary" inline>
                    <flux:callout.heading>{{ __('common.outreach_checklist') }} - <flux:text variant="muted">
                            {{ __('common.mark_clients_whatsapp') }}<span
                                class="font-mono ml-2">{{ __('common.messaged_count', ['count' => '0/4']) }}</span>
                        </flux:text>
                    </flux:callout.heading>
                    <x-slot name="actions">
                        <flux:button variant="primary" wire:click="donePinging" :loading="false">
                            {{ __('common.done') }}</flux:button>
                        <flux:button>{{ __('common.reset_all') }}</flux:button>
                    </x-slot>
                </flux:callout>
            @endif
            <flux:card>
                <flux:table bleed container>
                    <flux:table.columns>
                        <flux:table.column>{{ __('clients.name') }}</flux:table.column>
                        <flux:table.column>{{ __('clients.phone') }}</flux:table.column>
                        <flux:table.column>{{ __('clients.status') }}</flux:table.column>
                        <flux:table.column>{{ __('clients.last_appointment') }}</flux:table.column>
                        <flux:table.column sortable>{{ __('clients.next_appointment') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('clients.outstanding_debt') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('clients.available_credit') }}</flux:table.column>
                        @if ($pinging)
                            <flux:table.column align="center">{{ __('clients.messaged') }}</flux:table.column>
                        @endif
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($clients as $client)
                            <flux:table.row wire:key="client-{{ $client->id }}">
                                <flux:table.cell class="py-6">{{ $client->name }}</flux:table.cell>
                                <flux:table.cell class="py-6">
                                    @if ($client->phone)
                                        <flux:badge color="blue" size="sm">{{ $client->phone }}</flux:badge>
                                    @else
                                        <flux:text variant="muted">{{ __('clients.no_phone') }}</flux:text>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($client->phone)
                                        <flux:badge color="green" size="sm">{{ __('clients.active') }}
                                        </flux:badge>
                                    @else
                                        <flux:badge color="gray" size="sm">{{ __('clients.status_new') }}
                                        </flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>{{ $client->birth_date ? $client->birth_date->format('d M Y') : '—' }}
                                </flux:table.cell>
                                <flux:table.cell variant="strong">
                                    <flux:button href="#" variant="ghost" size="sm"
                                        icon:trailing="arrow-long-right">
                                        {{ __('common.today') }}</flux:button>
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:text color="amber" class="font-medium">{{ __('0.00') }}</flux:text>
                                </flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">{{ __('0.00') }}</flux:table.cell>
                                @if ($pinging)
                                    <flux:table.cell align="center">
                                        <flux:switch />
                                    </flux:table.cell>
                                @endif
                                <flux:table.cell align="end" variant="strong">
                                    <flux:dropdown>
                                        <flux:button icon="ellipsis-horizontal" variant="filled-bordered"
                                            size="sm" />
                                        <flux:menu>
                                            <flux:menu.item :href="route('clients.show', $client)" icon="eye">
                                                {{ __('clients.view_profile') }}</flux:menu.item>
                                            <flux:menu.item icon="pencil-square"
                                                wire:click="openEditModal({{ $client->id }})">
                                                {{ __('clients.quick_edit') }}</flux:menu.item>
                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" color="red"
                                                wire:click="confirmDelete({{ $client->id }})">
                                                {{ __('clients.delete_client') }}</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="9" class="py-8 text-center">
                                    <flux:text variant="muted">{{ __('clients.no_clients') }}</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>

                {{-- Pagination --}}
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {!! $paginationLinks !!}
                </div>
            </flux:card>
        </div>
    </div>

    {{-- Create/Edit Modal --}}
    <flux:modal wire:model="showCreateModal" name="client-form" variant="bare" class="md:w-lg">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>
                            {{ $editingClientId ? __('clients.edit_client') : __('clients.add_client') }}
                        </flux:card.heading>
                        <flux:card.actions>
                            <flux:modal.close>
                                <flux:button icon="x-mark" variant="ghost"></flux:button>
                            </flux:modal.close>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:card.body>
                        <form wire:submit="saveClient" class="space-y-8">
                            <div class="flex items-center gap-4">
                                <flux:field class="w-full sm:w-1/2">
                                    <flux:label>{{ __('clients.name') }} <span class="text-red-500">*</span>
                                    </flux:label>
                                    <flux:input wire:model="formData.name"
                                        placeholder="{{ __('clients.full_name_placeholder') }}" required
                                        autocomplete="name" />
                                    <flux:error name="formData.name" />
                                </flux:field>
                                <flux:field class="w-full sm:w-1/2">
                                    <flux:label>{{ __('clients.phone') }} <span class="text-red-500">*</span>
                                    </flux:label>
                                    <flux:input wire:model="formData.phone" placeholder="+995 559 59 995 59" required
                                        autocomplete="tel" />
                                    <flux:error name="formData.phone" />
                                </flux:field>
                            </div>
                            <div class="flex items-center gap-4 ">
                                <flux:field class="w-full sm:w-1/2">
                                    <flux:label>{{ __('clients.email') }}</flux:label>
                                    <flux:input wire:model="formData.email" placeholder="email@example.com"
                                        type="email" autocomplete="email" />
                                    <flux:error name="formData.email" />
                                </flux:field>
                                <flux:field class="w-full sm:w-1/2">
                                    <flux:label>{{ __('clients.birth_date') }}</flux:label>
                                    <flux:input type="date" wire:model="formData.birth_date" />
                                    <flux:error name="formData.birth_date" />
                                </flux:field>
                            </div>
                            <flux:field>
                                <flux:label>{{ __('clients.notes') }}</flux:label>
                                <flux:textarea wire:model="formData.notes" rows="3"></flux:textarea>
                            </flux:field>
                        </form>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex gap-2">
                            <flux:spacer />
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" type="submit" wire:click="saveClient">
                                {{ $editingClientId ? __('clients.save_changes') : __('clients.create_client') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    {{-- Delete Confirmation Modal --}}
    <flux:modal wire:model="confirmDelete" name="delete-confirm" variant="bare" class="max-w-md">
        <div class="space-y-6 p-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('clients.delete_client') }}</flux:heading>
                <flux:text>{{ __('clients.confirm_delete') }}</flux:text>
            </div>

            <div class="flex gap-3 justify-end">
                <flux:button variant="outline" wire:click="$set('confirmDelete', false)">
                    {{ __('common.cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="deleteClient">
                    {{ __('clients.delete_client') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
