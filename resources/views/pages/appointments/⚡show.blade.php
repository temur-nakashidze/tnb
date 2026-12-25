<?php

use App\Actions\Appointments\UpdateAppointment;
use App\Actions\Appointments\CompleteService;
use App\Actions\Appointments\CancelAppointment;
use App\Actions\Appointments\DeleteAppointment;
use App\Actions\Payments\RecordClientPayment;
use App\Livewire\Forms\AppointmentPaymentForm;
use App\Livewire\Forms\AppointmentEditForm;
use App\Models\Appointment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Queries\Reports\DebtsQuery;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    public Appointment $appointment;

    public array $services = [];
    public string $editingNotes = '';
    public bool $showEditModal = false;
    public AppointmentEditForm $editForm;

    public bool $showCompleteModal = false;
    #[Locked]
    public ?int $completingServiceId = null;
    public string $completionOccurredAt = '';
    public string $completionRequestKey = '';
    public array $completionMaterials = [];
    public array $allProducts = [];

    public bool $showCancelConfirm = false;
    public bool $showDeleteConfirm = false;
    public string $cancelStatus = 'cancelled';
    public string $cancelReason = '';

    public bool $showPaymentModal = false;
    public AppointmentPaymentForm $paymentForm;

    public string $paidAmount = '0.00';
    public string $creditAppliedAmount = '0.00';
    public string $debtAmount = '0.00';
    public string $tipAmount = '0.00';

    public function mount(Appointment $appointment): void
    {
        $this->appointment = $appointment->load(['client', 'services.materials.product', 'allocations.payment']);
        $this->recomputeFinancials();
        $this->allProducts = Product::query()->where('is_active', true)->orderBy('name')->get()->map(fn (Product $p): array => [
            'id' => $p->id,
            'name' => $p->name,
            'unit' => $p->unit === 'custom' ? ($p->custom_unit ?: 'custom') : $p->unit,
        ])->all();
        $this->services = $this->appointment->services->map(fn ($s): array => [
            'id' => $s->id,
            'name_snapshot' => $s->name_snapshot,
            'list_price_snapshot' => $s->list_price_snapshot,
            'agreed_price' => $s->agreed_price ?? $s->list_price_snapshot,
            'currency' => $s->currency,
            'duration_min_snapshot' => $s->duration_min_snapshot,
            'position' => $s->position,
            'completed_at' => $s->completed_at,
            'completion_note' => $s->completion_note,
            'materials' => $s->materials->map(fn ($m): array => [
                'id' => $m->id,
                'product_id' => $m->product_id,
                'product_name' => $m->product->name,
                'unit_snapshot' => $m->unit_snapshot,
                'planned_quantity' => $m->planned_quantity,
            ])->all(),
        ])->all();

        $this->editingNotes = $this->appointment->notes ?? '';
        $this->editForm->fill([
            'starts_at' => $this->appointment->starts_at->format('Y-m-d\H:i'),
            'ends_at' => $this->appointment->ends_at->format('Y-m-d\H:i'),
            'final_charge' => (string) $this->appointment->final_charge,
            'currency' => $this->appointment->currency,
            'status' => $this->appointment->status,
            'notes' => $this->appointment->notes ?? '',
            'services' => array_values($this->services),
        ]);
    }

    public function openEditModal(): void
    {
        $this->editForm->fill([
            'starts_at' => $this->appointment->starts_at->format('Y-m-d\H:i'),
            'ends_at' => $this->appointment->ends_at->format('Y-m-d\H:i'),
            'final_charge' => (string) $this->appointment->final_charge,
            'currency' => $this->appointment->currency,
            'status' => $this->appointment->status,
            'notes' => $this->appointment->notes ?? '',
            'services' => array_values($this->services),
        ]);
        $this->showEditModal = true;
    }

    public function saveEdit(): void
    {
        $validated = $this->editForm->validate();

        app(UpdateAppointment::class)->handle($this->appointment, $validated);

        $this->appointment->refresh(['client', 'services.materials.product']);
        $this->services = $this->appointment->services->map(fn ($s): array => [
            'id' => $s->id,
            'name_snapshot' => $s->name_snapshot,
            'list_price_snapshot' => $s->list_price_snapshot,
            'agreed_price' => $s->agreed_price ?? $s->list_price_snapshot,
            'currency' => $s->currency,
            'duration_min_snapshot' => $s->duration_min_snapshot,
            'position' => $s->position,
            'completed_at' => $s->completed_at,
            'completion_note' => $s->completion_note,
            'materials' => $s->materials->map(fn ($m): array => [
                'id' => $m->id,
                'product_id' => $m->product_id,
                'product_name' => $m->product->name,
                'unit_snapshot' => $m->unit_snapshot,
                'planned_quantity' => $m->planned_quantity,
            ])->all(),
        ])->all();

        $this->editingNotes = $this->appointment->notes ?? '';
        $this->showEditModal = false;
        $this->dispatch('notify', message: __('appointments.appointment_updated'));
    }

    public function openCompleteModal(int $appointmentServiceId): void
    {
        $this->completingServiceId = $appointmentServiceId;
        $service = collect($this->services)->firstWhere('id', $appointmentServiceId);
        $this->completionOccurredAt = now()->format('Y-m-d\H:i');
        $this->completionRequestKey = 'completion-'.$appointmentServiceId.'-'.now()->timestamp;
        $this->completionMaterials = array_map(fn (array $m): array => [
            'product_id' => $m['product_id'],
            'product_name' => $m['product_name'],
            'unit_snapshot' => $m['unit_snapshot'],
            'planned_quantity' => $m['planned_quantity'],
            'actual_quantity' => $m['planned_quantity'],
        ], $service['materials'] ?? []);
        $this->showCompleteModal = true;
    }

    public function addCompletionMaterial(): void
    {
        $this->completionMaterials[] = [
            'product_id' => null,
            'product_name' => '',
            'unit_snapshot' => '',
            'planned_quantity' => '',
            'actual_quantity' => '',
        ];
    }

    public function removeCompletionMaterial(int $index): void
    {
        unset($this->completionMaterials[$index]);
        $this->completionMaterials = array_values($this->completionMaterials);
    }

    public function updatedCompletionMaterials(): void
    {
        foreach ($this->completionMaterials as &$material) {
            if ($material['product_id'] !== null && $material['product_id'] !== '') {
                $product = collect($this->allProducts)->firstWhere('id', $material['product_id']);
                if ($product) {
                    $material['product_name'] = $product['name'];
                    $material['unit_snapshot'] = $product['unit'];
                }
            }
        }
    }

    public function completeService(): void
    {
        $this->validate([
            'completionOccurredAt' => ['required', 'date'],
            'completionRequestKey' => ['required', 'string', 'max:100'],
            'completionMaterials' => ['required', 'array', 'min:1'],
            'completionMaterials.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'completionMaterials.*.actual_quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'completionMaterials.*.unit_snapshot' => ['required', 'string', 'max:50'],
        ]);

        app(CompleteService::class)->handle([
            'appointment_service_id' => $this->completingServiceId,
            'occurred_at' => $this->completionOccurredAt,
            'request_key' => $this->completionRequestKey,
            'materials' => array_values($this->completionMaterials),
        ]);

        $this->appointment->refresh(['client', 'services.materials.product']);
        $this->services = $this->appointment->services->map(fn ($s): array => [
            'id' => $s->id,
            'name_snapshot' => $s->name_snapshot,
            'list_price_snapshot' => $s->list_price_snapshot,
            'agreed_price' => $s->agreed_price ?? $s->list_price_snapshot,
            'currency' => $s->currency,
            'duration_min_snapshot' => $s->duration_min_snapshot,
            'position' => $s->position,
            'completed_at' => $s->completed_at,
            'completion_note' => $s->completion_note,
            'materials' => $s->materials->map(fn ($m): array => [
                'id' => $m->id,
                'product_id' => $m->product_id,
                'product_name' => $m->product->name,
                'unit_snapshot' => $m->unit_snapshot,
                'planned_quantity' => $m->planned_quantity,
            ])->all(),
        ])->all();

        $this->showCompleteModal = false;
        $this->completingServiceId = null;
        $this->completionMaterials = [];
        $this->dispatch('notify', message: __('appointments.service_completed'));
    }

    public function openCancelConfirm(string $status): void
    {
        $this->cancelStatus = $status;
        $this->cancelReason = '';
        $this->showCancelConfirm = true;
    }

    public function cancel(): void
    {
        $this->validate([
            'cancelStatus' => ['required', 'string', 'in:cancelled,no_show'],
            'cancelReason' => ['nullable', 'string', 'max:1000'],
        ]);

        app(CancelAppointment::class)->handle($this->appointment, [
            'status' => $this->cancelStatus,
            'cancellation_reason' => $this->cancelReason,
            'confirm' => true,
        ]);

        $this->appointment->refresh(['client', 'services']);
        $this->showCancelConfirm = false;
        $this->dispatch('notify', message: __('appointments.appointment_cancelled'));
    }

    public function openDeleteConfirm(): void
    {
        $this->showDeleteConfirm = true;
    }

    public function delete(): void
    {
        app(DeleteAppointment::class)->handle($this->appointment, ['confirm' => true]);

        $this->showDeleteConfirm = false;
        $this->dispatch('notify', message: __('appointments.appointment_deleted'));
        $this->redirect(route('appointments.index'), navigate: true);
    }

    public function openPaymentModal(): void
    {
        $this->paymentForm->fill([
            'amount' => '',
            'received_at' => now()->format('Y-m-d\H:i'),
            'note' => '',
            'request_key' => 'payment-'.$this->appointment->id.'-'.now()->timestamp,
            'charge_amount' => '',
            'tip_amount' => '',
            'credit_amount' => '',
        ]);
        $this->showPaymentModal = true;
    }

    public function recomputeFinancials(): void
    {
        $chargeAllocations = '0.00';
        $tipAllocations = '0.00';

        foreach ($this->appointment->allocations()->get(['kind', 'amount']) as $allocation) {
            if ($allocation->kind === 'charge') {
                $chargeAllocations = bcadd($chargeAllocations, (string) $allocation->amount, 2);
            } elseif ($allocation->kind === 'tip') {
                $tipAllocations = bcadd($tipAllocations, (string) $allocation->amount, 2);
            }
        }

        $debtDetails = app(DebtsQuery::class)->appointmentDebt($this->appointment);

        $this->paidAmount = bcadd($chargeAllocations, $tipAllocations, 2);
        $this->tipAmount = $tipAllocations;
        $this->creditAppliedAmount = $debtDetails['credit_applied'];
        $this->debtAmount = $debtDetails['debt'];
    }

    public function debt(): string
    {
        return app(DebtsQuery::class)->appointmentDebt($this->appointment)['debt'];
    }

    public function recordPayment(): void
    {
        $validated = $this->paymentForm->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);
        $charge = bcadd((string) ($validated['charge_amount'] ?? '0'), '0', 2);
        $tip = bcadd((string) ($validated['tip_amount'] ?? '0'), '0', 2);
        $credit = bcadd((string) ($validated['credit_amount'] ?? '0'), '0', 2);

        $explained = bcadd(bcadd($charge, $tip, 2), $credit, 2);
        if (bccomp($explained, $amount, 2) !== 0) {
            $this->addError('paymentForm.amount', __('payments.allocations_must_equal_payment'));
            return;
        }

        $allocations = [];
        if (bccomp($charge, '0.00', 2) > 0) {
            $allocations[] = [
                'appointment_id' => $this->appointment->id,
                'kind' => 'charge',
                'amount' => $charge,
            ];
        }
        if (bccomp($tip, '0.00', 2) > 0) {
            $allocations[] = [
                'appointment_id' => $this->appointment->id,
                'kind' => 'tip',
                'amount' => $tip,
            ];
        }

        app(RecordClientPayment::class)->handle([
            'client_id' => $this->appointment->client_id,
            'amount' => $amount,
            'currency' => 'EUR',
            'received_at' => $validated['received_at'],
            'note' => $validated['note'] ?: null,
            'request_key' => $validated['request_key'],
            'allocations' => $allocations,
            'credit_amount' => $credit,
        ]);

        $this->appointment->refresh(['client', 'services', 'allocations']);
        $this->recomputeFinancials();
        $this->showPaymentModal = false;
        $this->dispatch('notify', message: __('payments.payment_recorded'));
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'scheduled' => 'blue',
            'completed' => 'green',
            'no_show' => 'amber',
            'cancelled' => 'red',
            default => 'gray',
        };
    }

    private function currentStock(int $productId): string
    {
        if ($productId <= 0) {
            return '0';
        }

        $balance = StockMovement::query()
            ->where('product_id', $productId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->reduce(fn (string $carry, StockMovement $movement): string => bcadd($carry, (string) $movement->quantity, 3), '0');

        return rtrim(rtrim($balance, '0'), '.') ?: '0';
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ $appointment->client->name }}">
        <x-slot:actions>
            <flux:button href="{{ route('appointments.index') }}" icon="arrow-left">{{ __('common.back') }}</flux:button>
            @if ($appointment->status !== 'cancelled' && $appointment->status !== 'no_show')
                <flux:button variant="primary" icon="pencil-square" wire:click="openEditModal">{{ __('appointments.edit') }}</flux:button>
                <flux:button color="red" icon="x-circle" wire:click="openCancelConfirm('cancelled')">{{ __('appointments.cancel') }}</flux:button>
                <flux:button color="amber" icon="clock" wire:click="openCancelConfirm('no_show')">{{ __('appointments.no_show') }}</flux:button>
            @endif
            <flux:button color="red" icon="trash" wire:click="openDeleteConfirm">{{ __('common.delete') }}</flux:button>
            <flux:button variant="primary" icon="currency-dollar" wire:click="openPaymentModal">{{ __('payments.record_payment') }}</flux:button>
        </x-slot:actions>

        <flux:modal wire:model="showCancelConfirm" name="appointment-cancel" variant="bare" class="md:w-md">
            <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                <flux:card.header>
                    <flux:card.heading>{{ $cancelStatus === 'no_show' ? __('appointments.no_show') : __('appointments.cancel') }}</flux:card.heading>
                </flux:card.header>
                <flux:card.body class="space-y-4">
                    @if ($cancelStatus === 'no_show')
                        <flux:text>{{ __('appointments.no_show_confirm') }}</flux:text>
                    @else
                        <flux:text>{{ __('appointments.cancel_confirm') }}</flux:text>
                    @endif
                    <flux:field>
                        <flux:label>{{ __('appointments.cancellation_reason') }}</flux:label>
                        <flux:textarea wire:model="cancelReason" rows="3" />
                        <flux:error name="cancelReason" />
                    </flux:field>
                </flux:card.body>
                <flux:card.footer class="flex gap-2">
                    <flux:button wire:click="$set('showCancelConfirm', false)">{{ __('common.cancel') }}</flux:button>
                    <flux:button variant="primary" wire:click="cancel">{{ $cancelStatus === 'no_show' ? __('appointments.mark_no_show') : __('appointments.cancel') }}</flux:button>
                </flux:card.footer>
            </flux:card>
        </flux:modal>

        <flux:modal wire:model="showDeleteConfirm" name="appointment-delete" variant="bare" class="md:w-md">
            <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                <flux:card.header>
                    <flux:card.heading>{{ __('common.delete') }}</flux:card.heading>
                </flux:card.header>
                <flux:card.body class="space-y-4">
                    <flux:text>{{ __('appointments.delete_confirm') }}</flux:text>
                </flux:card.body>
                <flux:card.footer class="flex gap-2">
                    <flux:button wire:click="$set('showDeleteConfirm', false)">{{ __('common.cancel') }}</flux:button>
                    <flux:button color="red" variant="danger" wire:click="delete">{{ __('common.delete') }}</flux:button>
                </flux:card.footer>
            </flux:card>
        </flux:modal>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <x-info-card
            value="{{ $appointment->starts_at->format('d M Y') }} {{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}"
        >
            <x-slot:title><flux:text>{{ __('appointments.date_time') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card value="{{ __("appointments.{$appointment->status}") }}" color="{{ $this->statusColor($appointment->status) }}">
            <x-slot:title><flux:text>{{ __('appointments.status') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card value="€{{ $appointment->final_charge }}">
            <x-slot:title><flux:text>{{ __('appointments.final_charge') }}</flux:text></x-slot:title>
        </x-info-card>
    </div>

    <flux:card variant="filled" body="inset">
        <flux:card.header>
            <flux:card.heading>{{ __('appointments.services') }}</flux:card.heading>
        </flux:card.header>

        <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('services.service_name') }}</flux:table.column>
                    <flux:table.column>{{ __('services.default_price') }}</flux:table.column>
                    <flux:table.column>{{ __('appointments.agreed_price') }}</flux:table.column>
                    <flux:table.column>{{ __('services.default_duration') }}</flux:table.column>
                    <flux:table.column>{{ __('appointments.state') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('services.required_materials') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

            <flux:table.rows>
                @forelse ($services as $service)
                    <flux:table.row wire:key="service-{{ $service['id'] }}">
                        <flux:table.cell class="py-4">{{ $service['name_snapshot'] }}</flux:table.cell>
                        <flux:table.cell class="font-mono">€{{ $service['list_price_snapshot'] }}</flux:table.cell>
                        <flux:table.cell class="font-mono">€{{ $service['agreed_price'] }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $service['duration_min_snapshot'] }} min</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="{{ $service['completed_at'] ? 'green' : 'gray' }}">
                                {{ $service['completed_at'] ? __('appointments.completed') : __('appointments.pending') }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end" class="font-mono">
                            @forelse ($service['materials'] as $material)
                                {{ $material['planned_quantity'] }} {{ $material['unit_snapshot'] }} {{ $material['product_name'] }}<br>
                            @empty
                                {{ __('appointments.no_materials') }}
                            @endforelse
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            @if ($service['completed_at'] === null)
                                <flux:button size="sm" variant="primary" wire:click="openCompleteModal({{ $service['id'] }})">
                                    {{ __('appointments.complete_service') }}
                                </flux:button>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-8 text-center">
                            <flux:text variant="muted">{{ __('appointments.no_services') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:card variant="filled" body="inset">
        <flux:card.header>
            <flux:card.heading>{{ __('appointments.notes') }}</flux:card.heading>
        </flux:card.header>
        <flux:card.body>
            @if ($appointment->notes)
                <flux:text class="whitespace-pre-wrap">{{ $appointment->notes }}</flux:text>
            @else
                <flux:text variant="muted">{{ __('appointments.no_notes') }}</flux:text>
            @endif
        </flux:card.body>
    </flux:card>

    <flux:card variant="filled" body="inset">
        <flux:card.header>
            <flux:card.heading>{{ __('payments.financial_summary') }}</flux:card.heading>
        </flux:card.header>
        <flux:card.body class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text>{{ __('appointments.final_charge') }}</flux:text>
                <flux:text class="font-medium font-mono">€{{ $appointment->final_charge }}</flux:text>
            </div>
            <div class="flex items-center justify-between">
                <flux:text>{{ __('payments.amount_paid') }}</flux:text>
                <flux:text class="font-medium font-mono text-green-600">€{{ $paidAmount }}</flux:text>
            </div>
            <div class="flex items-center justify-between">
                <flux:text>{{ __('payments.credit_applied') }}</flux:text>
                <flux:text class="font-medium font-mono text-green-600">€{{ $creditAppliedAmount }}</flux:text>
            </div>
            <flux:separator />
            <div class="flex items-center justify-between">
                <flux:text variant="strong">{{ __('payments.remaining_debt') }}</flux:text>
                <flux:text class="font-medium font-mono {{ bccomp($debtAmount, '0', 2) > 0 ? 'text-amber-600' : 'text-green-600' }}">€{{ $debtAmount }}</flux:text>
            </div>
            <div class="flex items-center justify-between text-xs text-zinc-500">
                <flux:text>{{ __('payments.tip_recorded') }}</flux:text>
                <flux:text class="font-mono">€{{ $tipAmount }}</flux:text>
            </div>
        </flux:card.body>
    </flux:card>

    <flux:card variant="filled" body="inset">
        <flux:card.header>
            <flux:card.heading>{{ __('payments.payment_history') }}</flux:card.heading>
        </flux:card.header>
        <flux:card.body>
            @if ($appointment->allocations->isNotEmpty())
                <flux:table bleed container>
                    <flux:table.columns>
                        <flux:table.column>{{ __('payments.date') }}</flux:table.column>
                        <flux:table.column>{{ __('payments.kind') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($appointment->allocations as $allocation)
                            <flux:table.row wire:key="allocation-{{ $allocation->id }}">
                                <flux:table.cell class="font-mono">{{ $allocation->payment->received_at->format('d M Y H:i') }}</flux:table.cell>
                                <flux:table.cell>{{ __("payments.{$allocation->kind}") }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">€{{ $allocation->amount }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @else
                <flux:text variant="muted">{{ __('payments.no_payments') }}</flux:text>
            @endif
        </flux:card.body>
    </flux:card>

    <flux:modal wire:model="showEditModal" name="appointment-edit" variant="bare" class="md:w-xl">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('appointments.edit_appointment') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <flux:field>
                        <flux:label>{{ __('appointments.date_time') }}</flux:label>
                        <flux:input type="datetime-local" wire:model="editForm.starts_at" required />
                        <flux:error name="editForm.starts_at" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('appointments.end_time') }}</flux:label>
                        <flux:input type="datetime-local" wire:model="editForm.ends_at" required />
                        <flux:error name="editForm.ends_at" />
                    </flux:field>
                </div>
                <flux:field>
                    <flux:label>{{ __('appointments.final_charge') }} (€)</flux:label>
                    <flux:input type="number" min="0" step="0.01" wire:model="editForm.final_charge" required />
                    <flux:error name="editForm.final_charge" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.status') }}</flux:label>
                    <flux:select wire:model="editForm.status">
                        <flux:select.option value="scheduled">{{ __('appointments.scheduled') }}</flux:select.option>
                        <flux:select.option value="completed">{{ __('appointments.completed') }}</flux:select.option>
                        <flux:select.option value="no_show">{{ __('appointments.no_show') }}</flux:select.option>
                        <flux:select.option value="cancelled">{{ __('appointments.cancelled') }}</flux:select.option>
                    </flux:select>
                    <flux:error name="editForm.status" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.notes') }}</flux:label>
                    <flux:textarea wire:model="editForm.notes" rows="3" />
                    <flux:error name="editForm.notes" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('services.service_name') }}</flux:label>
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('services.service_name') }}</flux:table.column>
                            <flux:table.column>{{ __('appointments.agreed_price') }}</flux:table.column>
                            <flux:table.column>{{ __('appointments.state') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($editForm->services as $index => $service)
                                <flux:table.row wire:key="edit-service-{{ $service['id'] }}">
                                    <flux:table.cell class="py-4">{{ $service['name_snapshot'] }}</flux:table.cell>
                                    <flux:table.cell class="font-mono">
                                        <flux:input type="number" min="0" step="0.01"
                                            wire:model="editForm.services.{{ $index }}.agreed_price"
                                            {{ $service['completed_at'] !== null ? 'disabled' : '' }} />
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" color="{{ $service['completed_at'] ? 'green' : 'gray' }}">
                                            {{ $service['completed_at'] ? __('appointments.locked') : __('appointments.editable') }}
                                        </flux:badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                    <flux:error name="editForm.services" />
                </flux:field>
            </flux:card.body>
            <flux:card.footer class="flex gap-2">
                <flux:button wire:click="$set('showEditModal', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="primary" wire:click="saveEdit">{{ __('common.save') }}</flux:button>
            </flux:card.footer>
        </flux:card>
    </flux:modal>

    <flux:modal wire:model="showCompleteModal" name="appointment-complete" variant="bare" class="md:w-xl">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('appointments.complete_service') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-6">
                <flux:field>
                    <flux:label>{{ __('appointments.date_time') }}</flux:label>
                    <flux:input type="datetime-local" wire:model="completionOccurredAt" required />
                    <flux:error name="completionOccurredAt" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('services.required_materials') }}</flux:label>
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('services.product') }}</flux:table.column>
                            <flux:table.column>{{ __('services.quantity') }}</flux:table.column>
                            <flux:table.column>{{ __('appointments.state') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('appointments.stock') }}</flux:table.column>
                            <flux:table.column></flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($completionMaterials as $index => $material)
                                <flux:table.row wire:key="completion-material-{{ $index }}">
                                    <flux:table.cell class="py-4">
                                        <flux:select wire:model="completionMaterials.{{ $index }}.product_id">
                                            <flux:select.option value="">{{ __('appointments.select_service') }}</flux:select.option>
                                            @foreach ($allProducts as $product)
                                                <flux:select.option value="{{ $product['id'] }}">{{ $product['name'] }}</flux:select.option>
                                            @endforeach
                                        </flux:select>
                                        <flux:error name="completionMaterials.{{ $index }}.product_id" />
                                    </flux:table.cell>
                                    <flux:table.cell class="font-mono">
                                        <flux:input type="number" min="0" step="0.001"
                                            wire:model="completionMaterials.{{ $index }}.actual_quantity" required />
                                        <flux:error name="completionMaterials.{{ $index }}.actual_quantity" />
                                    </flux:table.cell>
                                    <flux:table.cell class="font-mono">
                                        {{ $material['unit_snapshot'] ?? '' }}
                                    </flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">
                                        {{ $this->currentStock($material['product_id'] ?? 0) }}
                                    </flux:table.cell>
                                    <flux:table.cell align="end">
                                        <flux:button size="sm" color="red" variant="ghost" wire:click="removeCompletionMaterial({{ $index }})">
                                            {{ __('common.delete') }}
                                        </flux:button>
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-8 text-center">
                                        <flux:text variant="muted">{{ __('appointments.no_materials') }}</flux:text>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                    <flux:button size="sm" wire:click="addCompletionMaterial">{{ __('appointments.add_service') }}</flux:button>
                    <flux:error name="completionMaterials" />
                </flux:field>
            </flux:card.body>
            <flux:card.footer class="flex gap-2">
                <flux:button wire:click="$set('showCompleteModal', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="primary" wire:click="completeService">{{ __('appointments.complete_service') }}</flux:button>
            </flux:card.footer>
        </flux:card>
    </flux:modal>

    <flux:modal wire:model="showPaymentModal" name="appointment-payment" variant="bare" class="md:w-xl">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('payments.record_payment') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-6">
                <flux:field>
                    <flux:label>{{ __('payments.amount_received') }} (€)</flux:label>
                    <flux:input type="number" min="0" step="0.01" wire:model="paymentForm.amount" required />
                    <flux:error name="paymentForm.amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('appointments.date_time') }}</flux:label>
                    <flux:input type="datetime-local" wire:model="paymentForm.received_at" required />
                    <flux:error name="paymentForm.received_at" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.allocation_charge') }} (€)</flux:text>
                    <flux:input type="number" min="0" step="0.01" wire:model="paymentForm.charge_amount" required />
                    <flux:text variant="muted" class="text-xs">{{ __('payments.debt_remaining') }}: €{{ $debtAmount }}</flux:text>
                    <flux:error name="paymentForm.charge_amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.allocation_tip') }} (€)</flux:text>
                    <flux:input type="number" min="0" step="0.01" wire:model="paymentForm.tip_amount" />
                    <flux:error name="paymentForm.tip_amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.allocation_credit') }} (€)</flux:text>
                    <flux:input type="number" min="0" step="0.01" wire:model="paymentForm.credit_amount" />
                    <flux:text variant="muted" class="text-xs">{{ __('payments.credit_will_be_held') }}</flux:text>
                    <flux:error name="paymentForm.credit_amount" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('payments.note') }}</flux:label>
                    <flux:textarea wire:model="paymentForm.note" rows="2" />
                    <flux:error name="paymentForm.note" />
                </flux:field>
                <div class="flex items-center justify-between text-sm font-mono text-zinc-500">
                    <flux:text>{{ __('payments.total_allocated') }}</flux:text>
                    <flux:text>
                        €{{ bcadd(bcadd((string) $paymentForm->charge_amount, (string) $paymentForm->tip_amount, 2), (string) $paymentForm->credit_amount, 2) }}
                    </flux:text>
                </div>
            </flux:card.body>
            <flux:card.footer class="flex gap-2">
                <flux:button wire:click="$set('showPaymentModal', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="primary" wire:click="recordPayment">{{ __('payments.record_payment') }}</flux:button>
            </flux:card.footer>
        </flux:card>
    </flux:modal>
</div>
