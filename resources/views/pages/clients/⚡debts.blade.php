<?php

use App\Actions\Payments\ApplyClientCredit;
use App\Actions\Payments\RecordClientDeposit;
use App\Models\Appointment;
use App\Queries\Reports\DebtsQuery;
use Livewire\Component;

new class extends Component
{
    public string $search = '';
    public bool $showDepositModal = false;
    public bool $showApplyCreditModal = false;

    public array $depositForm = [
        'client_id' => null,
        'amount' => '',
        'currency' => 'EUR',
        'occurred_at' => '',
        'note' => '',
        'request_key' => '',
    ];

    public array $applyForm = [
        'client_id' => null,
        'appointment_id' => null,
        'amount' => '',
        'occurred_at' => '',
        'note' => '',
        'request_key' => '',
    ];

    public array $clients = [];
    public array $appointments = [];
    public string $availableCredit = '0.00';

    public function mount(): void
    {
        $this->loadClients();
        $this->depositForm['request_key'] = 'deposit-'.now()->timestamp;
        $this->applyForm['request_key'] = 'apply-credit-'.now()->timestamp;
        $this->depositForm['occurred_at'] = now()->format('Y-m-d\H:i');
        $this->applyForm['occurred_at'] = now()->format('Y-m-d\H:i');
    }

    public function loadClients(): void
    {
        $this->clients = app(DebtsQuery::class)->clientSummaries($this->search);
    }

    public function updatedSearch(): void
    {
        $this->loadClients();
    }

    public function updatedDepositFormClientId(): void
    {
        // Deposit does not require an appointment.
    }

    public function updatedApplyFormClientId(): void
    {
        $this->loadAppointmentsForApply();
        $this->availableCredit = app(ApplyClientCredit::class)->balance($this->applyForm['client_id']);
    }

    public function loadAppointmentsForApply(): void
    {
        if (! $this->applyForm['client_id']) {
            $this->appointments = [];
            return;
        }

        $this->appointments = app(DebtsQuery::class)
            ->appointmentsForClient((int) $this->applyForm['client_id'])
            ->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'label' => $a->starts_at->format('d M Y H:i').' — €'.$a->final_charge,
            ])->all();
    }

    public function openDepositModal(): void
    {
        $this->depositForm = [
            'client_id' => null,
            'amount' => '',
            'currency' => 'EUR',
            'occurred_at' => now()->format('Y-m-d\H:i'),
            'note' => '',
            'request_key' => 'deposit-'.now()->timestamp,
        ];
        $this->showDepositModal = true;
    }

    public function openApplyCreditModal(): void
    {
        $this->applyForm = [
            'client_id' => null,
            'appointment_id' => null,
            'amount' => '',
            'occurred_at' => now()->format('Y-m-d\H:i'),
            'note' => '',
            'request_key' => 'apply-credit-'.now()->timestamp,
        ];
        $this->appointments = [];
        $this->availableCredit = '0.00';
        $this->showApplyCreditModal = true;
    }

    public function recordDeposit(): void
    {
        $this->validate([
            'depositForm.client_id' => ['required', 'integer', 'exists:clients,id'],
            'depositForm.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'depositForm.occurred_at' => ['required', 'date'],
            'depositForm.request_key' => ['required', 'string', 'max:100', 'unique:client_credit_movements,request_key'],
        ]);

        app(RecordClientDeposit::class)->handle($this->depositForm);

        $this->loadClients();
        $this->showDepositModal = false;
        $this->dispatch('notify', message: __('credits.deposit_recorded'));
    }

    public function applyCredit(): void
    {
        $this->validate([
            'applyForm.client_id' => ['required', 'integer', 'exists:clients,id'],
            'applyForm.appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'applyForm.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'applyForm.occurred_at' => ['required', 'date'],
            'applyForm.request_key' => ['required', 'string', 'max:100', 'unique:client_credit_movements,request_key'],
        ]);

        app(ApplyClientCredit::class)->handle($this->applyForm);

        $this->loadClients();
        $this->showApplyCreditModal = false;
        $this->dispatch('notify', message: __('credits.credit_applied'));
    }

    public function receivables()
    {
        return app(DebtsQuery::class)->clientReceivables($this->search);
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('clients.who_owes_me') }}">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openDepositModal">{{ __('credits.add_credit') }}</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="{{ $receivables()->count() }}">
            <x-slot:title><flux:text>{{ __('clients.clients_owing') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:button icon="plus" variant="ghost" size="xs" wire:click="openDepositModal">
                    {{ __('credits.add_credit') }}
                </flux:button>
            </x-slot:subtitle>
        </x-info-card>
    </div>

    <div class="w-full flex">
        <flux:spacer />
        <flux:input wire:model="search" placeholder="{{ __('clients.search_placeholder') }}" class="max-w-50" />
    </div>

    <div class="space-y-4">
        @forelse ($receivables() as $receivable)
            <flux:card wire:key="receivable-appointment-{{ $receivable['appointment_id'] }}" variant="filled" body="inset">
                <flux:card.header>
                    <flux:card.heading size="lg" class="flex items-center gap-4">
                        {{ $receivable['client_name'] }}
                        @if (bccomp($receivable['credit'], '0', 2) > 0)
                            <flux:badge color="green" variant="outline">{{ __('credits.available_credit') }} €{{ $receivable['credit'] }}</flux:badge>
                        @endif
                    </flux:card.heading>
                    <flux:card.actions class="flex gap-2">
                        <flux:button wire:click="openApplyCreditModal">{{ __('credits.apply_credit') }}</flux:button>
                        <flux:button variant="primary" wire:click="openDepositModal">{{ __('payments.record_payment') }}</flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:card.body>
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('appointments.next_appointment') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('appointments.final_charge') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.amount_paid') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.remaining_debt') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.age') }}</flux:table.column>
                            <flux:table.column></flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            <flux:table.row wire:key="receivable-{{ $receivable['appointment_id'] }}">
                                <flux:table.cell class="py-4">{{ $receivable['appointment_starts_at']->format('d M Y H:i') }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">€{{ $receivable['charge'] }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">€{{ $receivable['paid'] }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono {{ $receivable['overdue'] ? 'text-red-600' : '' }}">€{{ $receivable['owed'] }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono {{ $receivable['overdue'] ? 'text-red-600' : '' }}">{{ $receivable['age_days'] }} days</flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:button variant="primary" size="sm" wire:click="openDepositModal">{{ __('payments.record_payment') }}</flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        </flux:table.rows>
                    </flux:table>
                </flux:card.body>
            </flux:card>
        @empty
            <flux:text variant="muted">{{ __('payments.no_outstanding_debt') }}</flux:text>
        @endforelse
    </div>

    <flux:modal wire:model="showDepositModal" name="client-deposit" variant="bare" class="md:w-md">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('credits.record_deposit') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('clients.client') }}</flux:label>
                    <flux:select wire:model="depositForm.client_id" required>
                        <flux:select.option value="">{{ __('appointments.select_client') }}</flux:select.option>
                        @foreach ($clients as $client)
                            <flux:select.option wire:key="deposit-client-{{ $client['id'] }}" value="{{ $client['id'] }}">{{ $client['name'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="depositForm.client_id" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('credits.amount') }} (€)</flux:label>
                    <flux:input type="number" min="0" step="0.01" wire:model="depositForm.amount" required />
                    <flux:error name="depositForm.amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.date_time') }}</flux:label>
                    <flux:input type="datetime-local" wire:model="depositForm.occurred_at" required />
                    <flux:error name="depositForm.occurred_at" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.note') }}</flux:label>
                    <flux:textarea wire:model="depositForm.note" rows="2" />
                    <flux:error name="depositForm.note" />
                </flux:field>
            </flux:card.body>
            <flux:card.footer class="flex gap-2">
                <flux:button wire:click="$set('showDepositModal', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="primary" wire:click="recordDeposit">{{ __('credits.record_deposit') }}</flux:button>
            </flux:card.footer>
        </flux:card>
    </flux:modal>

    <flux:modal wire:model="showApplyCreditModal" name="client-apply-credit" variant="bare" class="md:w-md">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('credits.apply_credit') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('clients.client') }}</flux:label>
                    <flux:select wire:model="applyForm.client_id" required>
                        <flux:select.option value="">{{ __('appointments.select_client') }}</flux:select.option>
                        @foreach ($clients as $client)
                            <flux:select.option wire:key="apply-credit-client-{{ $client['id'] }}" value="{{ $client['id'] }}">{{ $client['name'] }} ({{ __('credits.available_credit') }} €{{ $client['balance'] }})</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="applyForm.client_id" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.next_appointment') }}</flux:label>
                    <flux:select wire:model="applyForm.appointment_id" required>
                        <flux:select.option value="">{{ __('appointments.select_service') }}</flux:select.option>
                        @foreach ($appointments as $appointment)
                            <flux:select.option wire:key="apply-credit-appointment-{{ $appointment['id'] }}" value="{{ $appointment['id'] }}">{{ $appointment['label'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="applyForm.appointment_id" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('credits.amount') }} (€)</flux:label>
                    <flux:text variant="muted" class="text-xs mb-1">{{ __('credits.available_credit') }}: €{{ $availableCredit }}</flux:text>
                    <flux:input type="number" min="0" step="0.01" wire:model="applyForm.amount" required />
                    <flux:error name="applyForm.amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.date_time') }}</flux:label>
                    <flux:input type="datetime-local" wire:model="applyForm.occurred_at" required />
                    <flux:error name="applyForm.occurred_at" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.note') }}</flux:label>
                    <flux:textarea wire:model="applyForm.note" rows="2" />
                    <flux:error name="applyForm.note" />
                </flux:field>
            </flux:card.body>
            <flux:card.footer class="flex gap-2">
                <flux:button wire:click="$set('showApplyCreditModal', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="primary" wire:click="applyCredit">{{ __('credits.apply_credit') }}</flux:button>
            </flux:card.footer>
        </flux:card>
    </flux:modal>
</div>
