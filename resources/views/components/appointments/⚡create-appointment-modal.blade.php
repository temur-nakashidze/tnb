<?php

use App\Actions\Appointments\CreateAppointment;
use App\Models\Client;
use App\Models\Service;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $addingNewClient = false;

    public array $clients = [];
    public array $services = [];
    public array $selectedServices = [];
    public string $addServiceSelect = '';
    public ?int $selectedClientId = null;
    public string $date = '';
    public string $startTime = '';
    public string $endTime = '';
    public string $finalCharge = '';
    public string $notes = '';
    public string $newClientName = '';
    public string $newClientPhone = '';

    public function mount(): void
    {
        $this->clients = Client::query()
            ->orderBy('name')
            ->get()
            ->map(
                fn(Client $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'phone' => $c->phone,
                ],
            )
            ->all();

        $this->services = Service::query()
            ->where('is_active', true)
            ->with('materials.product')
            ->orderBy('name')
            ->get()
            ->map(
                fn(Service $s): array => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'category' => $s->category?->name,
                    'default_price' => $s->default_price->amount(),
                    'default_duration_min' => $s->default_duration_min,
                ],
            )
            ->all();

        $this->selectedServices = [];
    }

    #[On('open-create-appointment')]
    public function open(?string $date = null, ?string $time = null): void
    {
        $this->mount();

        if ($date !== null || $time !== null) {
            $validated = validator(compact('date', 'time'), [
                'date' => ['required', 'date_format:Y-m-d'],
                'time' => ['required', 'date_format:H:i'],
            ])->validate();

            $this->date = $validated['date'];
            $this->startTime = $validated['time'];
            $this->endTime = '';
            $this->resetValidation();
        } else {
            $this->date = '';
            $this->startTime = '';
            $this->endTime = '';
        }

        $this->modal('create-appointment')->show();
    }

    public function toggleNewClient(): void
    {
        $this->addingNewClient = !$this->addingNewClient;
    }

    public function saveNewClient(): void
    {
        $this->validate([
            'newClientName' => ['required', 'string', 'max:255'],
            'newClientPhone' => ['required', 'string', 'max:255'],
        ]);

        $client = Client::create([
            'name' => $this->newClientName,
            'phone' => $this->newClientPhone,
        ]);

        $this->clients[] = [
            'id' => $client->id,
            'name' => $client->name,
            'phone' => $client->phone,
        ];
        $this->selectedClientId = $client->id;
        $this->addingNewClient = false;
        $this->newClientName = '';
        $this->newClientPhone = '';
    }

    public function updatedSelectedClientId(): void
    {
        $this->resetValidation();
    }

    public function addService(int $serviceId): void
    {
        if ($serviceId <= 0) {
            return;
        }
        if (array_key_exists((string) $serviceId, $this->selectedServices)) {
            return;
        }

        $service = collect($this->services)->firstWhere('id', $serviceId);
        if (!$service) {
            return;
        }

        $this->selectedServices[(string) $serviceId] = [
            'service_id' => $serviceId,
            'name_snapshot' => $service['name'],
            'list_price_snapshot' => $service['default_price'],
            'agreed_price' => $service['default_price'],
            'duration_min_snapshot' => $service['default_duration_min'],
            'position' => count($this->selectedServices),
        ];

        $this->recalculateFinalCharge();
    }

    public function removeService(string $serviceId): void
    {
        unset($this->selectedServices[$serviceId]);
        $this->selectedServices = array_values($this->selectedServices);
        foreach ($this->selectedServices as &$svc) {
            $svc['position'] = array_search($svc, $this->selectedServices, true);
        }
        $this->recalculateFinalCharge();
    }

    public function updatedSelectedServices(): void
    {
        $this->recalculateFinalCharge();
    }

    public function updatedAgreedPrice(): void
    {
        $this->recalculateFinalCharge();
    }

    private function recalculateFinalCharge(): void
    {
        $total = '0';
        foreach ($this->selectedServices as $svc) {
            $total = bcadd($total, (string) ($svc['agreed_price'] ?? $svc['list_price_snapshot']), 2);
        }
        $this->finalCharge = rtrim(rtrim($total, '0'), '.') ?: '0';
        $this->finalCharge = bcadd($this->finalCharge, '0', 2);
    }

    public function save(): void
    {
        $this->validate([
            'selectedClientId' => ['required', 'integer', 'exists:clients,id'],
            'date' => ['required', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'selectedServices' => ['required', 'array', 'min:1'],
            'finalCharge' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ]);

        $startsAt = $this->date . ' ' . $this->startTime . ':00';
        $endsAt = $this->date . ' ' . $this->endTime . ':00';

        app(CreateAppointment::class)->handle([
            'client_id' => $this->selectedClientId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'final_charge' => $this->finalCharge,
            'currency' => 'EUR',
            'notes' => $this->notes ?: null,
            'services' => array_values($this->selectedServices),
        ]);

        $this->dispatch('notify', message: __('appointments.appointment_created'));
        $this->dispatch('appointments-changed');
        $this->mount();
    }
};
?>

<div>

    <flux:modal name="create-appointment" variant="bare" class="md:w-2xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>{{ __('appointments.create_appointment') }}</flux:card.heading>
                        <flux:card.subheading>{{ __('appointments.no_stock_deduction') }}</flux:card.subheading>
                        <flux:card.actions>
                            <flux:modal.close>
                                <flux:button icon="x-mark" variant="ghost"></flux:button>
                            </flux:modal.close>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:card.body>
                        <div class="space-y-8">
                            <flux:field>
                                <div class="flex items-center">

                                    <flux:label :badge="__('common.required')" badge:size="sm">{{ __('appointments.client') }}
                                    </flux:label>
                                    <flux:spacer />
                                    <flux:button variant="ghost" wire:click="toggleNewClient" size="xs">+
                                        {{ __('appointments.quick_add') }}
                                    </flux:button>
                                </div>
                                <flux:select wire:model="selectedClientId" required>
                                    <flux:select.option value="">{{ __('appointments.select_client') }}
                                    </flux:select.option>
                                    @foreach ($clients as $client)
                                        <flux:select.option wire:key="appointment-client-{{ $client['id'] }}"
                                            value="{{ $client['id'] }}">{{ $client['name'] }}
                                            ({{ $client['phone'] ?? '—' }})</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="selectedClientId" />
                                @if ($addingNewClient)
                                    <flux:card wire:transition variant="soft" size="xs">
                                        <flux:card.header>
                                            <flux:card.heading size="sm">{{ __('appointments.new_client') }}
                                            </flux:card.heading>
                                            <flux:card.actions>
                                                <flux:button size="xs" variant="subtle"
                                                    wire:click="toggleNewClient">{{ __('common.cancel') }}
                                                </flux:button>
                                            </flux:card.actions>
                                        </flux:card.header>
                                        <div class="flex items-center gap-4">
                                            <flux:input wire:model="newClientName" size="sm"
                                                placeholder="{{ __('appointments.first_last_name') }}" required />
                                            <flux:input wire:model="newClientPhone" size="sm"
                                                placeholder="{{ __('appointments.phone_placeholder') }}" required />
                                            <flux:button variant="primary" size="sm" wire:click="saveNewClient">
                                                {{ __('appointments.save_select_client') }}</flux:button>
                                        </div>
                                    </flux:card>
                                @endif
                            </flux:field>
                            <div class="flex items-center gap-4">
                                <flux:field class="w-full">
                                    <flux:label :badge="__('common.required')" badge:size="sm">{{ __('appointments.date') }}
                                    </flux:label>
                                    <flux:input type="date" wire:model="date" max="2999-12-31" required />
                                    <flux:error name="date" />
                                </flux:field>
                                <flux:field class="w-full">
                                    <flux:label :badge="__('common.required')" badge:size="sm">{{ __('appointments.start_time') }}
                                    </flux:label>
                                    <flux:input type="time" wire:model="startTime" required />
                                    <flux:error name="startTime" />
                                </flux:field>
                                <flux:field class="w-full">
                                    <flux:label :badge="__('common.required')" badge:size="sm">{{ __('appointments.end_time') }}
                                    </flux:label>
                                    <flux:input type="time" wire:model="endTime" required />
                                    <flux:error name="endTime" />
                                </flux:field>
                            </div>

                            <flux:field>
                                <flux:label :badge="__('common.required')" badge:size="sm">{{ __('appointments.services') }}
                                </flux:label>
                                <flux:item.group>
                                    @forelse ($selectedServices as $index => $service)
                                        <flux:item wire:key="service-{{ $service['service_id'] }}">
                                            <flux:item.heading size="sm">{{ $service['name_snapshot'] }}
                                            </flux:item.heading>
                                            <flux:item.subheading class="flex items-center">
                                                {{ $service['duration_min_snapshot'] }} min
                                                <flux:icon name="dot-ph" class="-mx-1.5"></flux:icon>
                                                {{ __('appointments.default_price') }}
                                                €{{ $service['list_price_snapshot'] }}
                                            </flux:item.subheading>
                                            <flux:item.actions>
                                                <flux:button size="sm" color="red" variant="subtle"
                                                    wire:click="removeService('{{ $index }}')"
                                                    icon:trailing="x-mark">
                                                    {{ __('appointments.remove') }}
                                                </flux:button>
                                            </flux:item.actions>
                                        </flux:item>
                                    @empty
                                        <div
                                            class="w-full border border-dashed border-zinc-800/20 rounded-lg py-3 px-4">
                                            <flux:text variant="muted">{{ __('appointments.no_service_selected') }}
                                            </flux:text>
                                        </div>
                                    @endforelse
                                </flux:item.group>
                                <div class="flex items-center gap-2">
                                    <flux:select wire:model="addServiceSelect">
                                        <flux:select.option value="">{{ __('appointments.select_service') }}
                                        </flux:select.option>
                                        @foreach ($services as $service)
                                            <flux:select.option
                                                wire:key="appointment-service-option-{{ $service['id'] }}"
                                                value="{{ $service['id'] }}">
                                                {{ $service['name'] }} ({{ $service['category'] ?? '—' }}) -
                                                {{ $service['default_duration_min'] }} min -
                                                €{{ $service['default_price'] }}
                                            </flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    <flux:button size="sm" wire:click="addService($addServiceSelect)"
                                        :disabled="!$addServiceSelect">{{ __('appointments.add') }}</flux:button>
                                </div>
                                <div>
                                    <flux:button variant="ghost" size="sm"
                                        wire:click="$set('addServiceSelect', '')">
                                        {{ __('appointments.add_service') }}
                                    </flux:button>
                                </div>
                                <flux:error name="selectedServices" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('appointments.final_charge') }} (€)</flux:label>
                                <flux:input type="number" min="0" step="0.01" wire:model="finalCharge"
                                    required />
                                <flux:error name="finalCharge" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('appointments.notes') }}</flux:label>
                                <flux:textarea wire:model="notes" rows="2" />
                                <flux:error name="notes" />
                            </flux:field>

                            <flux:card variant="filled" size="sm">
                                <flux:card.header>
                                    <flux:card.heading>{{ __('appointments.summary') }}</flux:card.heading>
                                    <flux:card.subheading class="flex items-center">
                                        {{ count($selectedServices) }} {{ __('appointments.services_count') }}
                                        <flux:icon name="dot-ph" class="-mx-1" />
                                        {{ array_reduce($selectedServices, fn($carry, $svc) => $carry + (int) ($svc['duration_min_snapshot'] ?? 0), 0) }}
                                        min {{ __('appointments.total') }}
                                    </flux:card.subheading>
                                    <flux:card.actions class="mt-3 mr-3">
                                        <flux:heading size="lg" class="font-mono">€{{ $finalCharge }}
                                        </flux:heading>
                                    </flux:card.actions>
                                </flux:card.header>
                            </flux:card>
                        </div>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex gap-2">
                            <flux:spacer />
                            <flux:modal.close>
                                <flux:button wire:click="$set('addServiceSelect', '')">{{ __('common.cancel') }}
                                </flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="save">{{ __('appointments.save_appointment') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

</div>
