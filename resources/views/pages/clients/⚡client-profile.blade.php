<?php

use App\Models\Client;
use App\Actions\Payments\ApplyClientCredit;
use App\Queries\Reports\ClientFinancialHistoryQuery;
use App\Queries\Reports\DebtsQuery;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Client $client;

    public $photo;

    public string $photoLabel = 'other';
    public string $photoTakenOn = '';
    public bool $showUploadModal = false;
    public bool $confirmPhotoDelete = false;
    #[Locked]
    public ?int $photoToDelete = null;

    public array $financialHistory = [];

    public function mount(Client $client): void
    {
        $this->client = $client;
        $this->loadFinancialHistory();
    }

    public function loadFinancialHistory(): void
    {
        $this->financialHistory = app(ClientFinancialHistoryQuery::class)->history($this->client->id)->all();
    }

    public function debt(): string
    {
        return app(DebtsQuery::class)->clientDebt($this->client->id);
    }

    public function credit(): string
    {
        return app(ApplyClientCredit::class)->balance($this->client->id);
    }

    protected function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photoLabel' => ['required', 'in:before,after,other'],
            'photoTakenOn' => ['nullable', 'date'],
        ];
    }

    public function openUploadModal(): void
    {
        $this->resetUploadForm();
        $this->showUploadModal = true;
    }

    public function uploadPhoto(): void
    {
        $this->validate();

        app(\App\Actions\Clients\UploadClientPhoto::class)->handle(
            $this->client,
            $this->photo,
            $this->photoLabel,
            $this->photoTakenOn ?: null,
        );

        $this->showUploadModal = false;
        $this->resetUploadForm();
        $this->client->refresh();
        $this->dispatch('notify', message: __('clients.photo_uploaded'));
    }

    public function confirmPhotoDelete(int $photoId): void
    {
        $this->photoToDelete = $photoId;
        $this->confirmPhotoDelete = true;
    }

    public function deletePhoto(): void
    {
        if (! $this->photoToDelete) {
            return;
        }

        $photo = $this->client->photos()->whereKey($this->photoToDelete)->firstOrFail();
        app(\App\Actions\Clients\DeleteClientPhoto::class)->handle($photo);

        $this->confirmPhotoDelete = false;
        $this->photoToDelete = null;
        $this->client->refresh();
        $this->dispatch('notify', message: __('clients.photo_deleted'));
    }

    private function resetUploadForm(): void
    {
        $this->photo = null;
        $this->photoLabel = 'other';
        $this->photoTakenOn = '';
        $this->resetValidation();
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ $client->name }}" subtitle="{{ $client->phone }}">
        <x-slot:actions>
            <flux:button href="{{ route('clients.index') }}" icon="arrow-left">{{ __('common.back') }}</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <x-info-card value="€{{ $this->debt() }}" color="red">
            <x-slot:title>
                <flux:text>{{ __('clients.outstanding_debt') }}</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="€{{ $this->credit() }}">
            <x-slot:title>
                <flux:text>{{ __('clients.available_credit') }}</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="{{ $this->client->appointments()->count() }}">
            <x-slot:title>
                <flux:text>{{ __('clients.appointments') }}</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="€{{ $this->client->appointments()->sum('final_charge') }}">
            <x-slot:title>
                <flux:text>{{ __('clients.total_service_charges') }}</flux:text>
            </x-slot:title>
        </x-info-card>
    </div>

    <div class="grid grid-cols-1 gap-8 items-start">
        <x-ui.tabs default="appointments">
            <x-ui.tabs.list>
                <x-ui.tabs.tab name="appointments">{{ __('clients.appointments') }}</x-ui.tabs.tab>
                <x-ui.tabs.tab name="photos">{{ __('clients.photos') }}</x-ui.tabs.tab>
                <x-ui.tabs.tab name="financial-history">{{ __('clients.financial_history') }}</x-ui.tabs.tab>
                <x-ui.tabs.tab name="notes">{{ __('clients.notes') }}</x-ui.tabs.tab>
            </x-ui.tabs.list>

            <x-ui.tabs.panel name="appointments">
                <x-empty-state
                    icon="calendar-days"
                    title="{{ __('clients.no_appointments') }}"
                    description="{{ __('clients.no_appointments_description') }}"
                />
            </x-ui.tabs.panel>

            <x-ui.tabs.panel name="photos">
                <div class="space-y-6">
                    <div class="flex justify-end">
                        <flux:button icon="plus" variant="primary" wire:click="openUploadModal">
                            {{ __('clients.upload_photo') }}
                        </flux:button>
                    </div>

                    @if ($client->photos->isEmpty())
                        <x-empty-state
                            icon="photo"
                            title="{{ __('clients.no_photos') }}"
                            description="{{ __('clients.no_photos_description') }}"
                        />
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($client->photos as $photo)
                                <flux:card wire:key="photo-{{ $photo->id }}">
                                    <a href="{{ route('clients.photos.download', ['client' => $client, 'photo' => $photo]) }}" target="_blank" rel="noopener">
                                        <div class="aspect-video bg-zinc-100 dark:bg-zinc-800 rounded-lg overflow-hidden">
                                            <img
                                                src="{{ route('clients.photos.download', ['client' => $client, 'photo' => $photo]) }}"
                                                alt="{{ $photo->original_name }}"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                    </a>
                                    <div class="mt-3 flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <flux:text class="truncate">{{ $photo->original_name }}</flux:text>
                                            <flux:badge size="sm">{{ __('clients.photo_label_'.$photo->label) }}</flux:badge>
                                            @if ($photo->taken_on)
                                                <flux:text variant="muted" class="text-xs">{{ $photo->taken_on->format('d M Y') }}</flux:text>
                                            @endif
                                        </div>
                                        <flux:button icon="trash" variant="ghost" size="sm" color="red" wire:click="confirmPhotoDelete({{ $photo->id }})" />
                                    </div>
                                </flux:card>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.tabs.panel>

            <x-ui.tabs.panel name="financial-history">
                @if (empty($financialHistory))
                    <x-empty-state
                        icon="document-text"
                        title="{{ __('clients.no_financial_history') }}"
                        description="{{ __('clients.no_financial_history_description') }}"
                    />
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('payments.date') }}</flux:table.column>
                            <flux:table.column>{{ __('payments.kind') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                            <flux:table.column>{{ __('payments.label') }}</flux:table.column>
                            <flux:table.column align="end"></flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($financialHistory as $row)
                                <flux:table.row wire:key="history-{{ $row['date']->timestamp }}-{{ $row['type'] }}-{{ $row['amount'] }}">
                                    <flux:table.cell class="font-mono">{{ $row['date']->format('d M Y H:i') }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" color="{{ $row['type'] === 'refund' ? 'red' : ($row['type'] === 'credit' ? 'green' : 'blue') }}">
                                            {{ __("payments.{$row['kind']}") }}
                                        </flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono {{ $row['type'] === 'refund' ? 'text-red-600' : 'text-green-600' }}">
                                        €{{ $row['amount'] }}
                                    </flux:table.cell>
                                    <flux:table.cell>{{ $row['label'] }}</flux:table.cell>
                                    <flux:table.cell align="end">
                                        @if ($row['url'])
                                            <flux:button href="{{ $row['url'] }}" size="xs" icon="eye" variant="ghost">{{ __('appointments.view') }}</flux:button>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </x-ui.tabs.panel>

            <x-ui.tabs.panel name="notes">
                @if ($client->notes)
                    <flux:text class="whitespace-pre-wrap">{{ $client->notes }}</flux:text>
                @else
                    <x-empty-state
                        icon="document-text"
                        title="{{ __('clients.no_notes') }}"
                        description="{{ __('clients.no_notes_description') }}"
                    />
                @endif
            </x-ui.tabs.panel>
        </x-ui.tabs>
    </div>

    <flux:modal wire:model="showUploadModal" name="client-photo-upload" variant="bare" class="md:w-lg">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                <flux:card.header>
                    <flux:card.heading>{{ __('clients.upload_photo') }}</flux:card.heading>
                    <flux:card.actions>
                        <flux:modal.close>
                            <flux:button icon="x-mark" variant="ghost"></flux:button>
                        </flux:modal.close>
                    </flux:card.actions>
                </flux:card.header>
                <flux:card.body>
                    <form wire:submit="uploadPhoto" class="space-y-6">
                        <flux:field>
                            <flux:label>{{ __('clients.photo_file') }}</flux:label>
                            <flux:input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" />
                            <flux:error name="photo" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('clients.photo_label') }}</flux:label>
                            <flux:select wire:model="photoLabel">
                                <flux:select.option value="before">{{ __('clients.photo_label_before') }}</flux:select.option>
                                <flux:select.option value="after">{{ __('clients.photo_label_after') }}</flux:select.option>
                                <flux:select.option value="other">{{ __('clients.photo_label_other') }}</flux:select.option>
                            </flux:select>
                            <flux:error name="photoLabel" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('clients.taken_on') }}</flux:label>
                            <flux:input type="date" wire:model="photoTakenOn" />
                            <flux:error name="photoTakenOn" />
                        </flux:field>
                    </form>
                </flux:card.body>
                <flux:card.footer>
                    <div class="flex gap-2 justify-end">
                        <flux:modal.close>
                            <flux:button>{{ __('common.cancel') }}</flux:button>
                        </flux:modal.close>
                        <flux:button variant="primary" wire:click="uploadPhoto">{{ __('clients.upload_photo') }}</flux:button>
                    </div>
                </flux:card.footer>
            </flux:card>
        </div>
    </flux:modal>

    <flux:modal wire:model="confirmPhotoDelete" name="delete-client-photo-confirm" variant="bare" class="max-w-md">
        <div class="space-y-6 p-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('clients.delete_photo') }}</flux:heading>
                <flux:text>{{ __('clients.confirm_delete_photo') }}</flux:text>
            </div>
            <div class="flex gap-3 justify-end">
                <flux:button variant="outline" wire:click="$set('confirmPhotoDelete', false)">
                    {{ __('common.cancel') }}
                </flux:button>
                <flux:button variant="danger" wire:click="deletePhoto">
                    {{ __('clients.delete_photo') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
