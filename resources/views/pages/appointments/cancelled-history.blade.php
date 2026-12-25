<?php

use App\Models\Appointment;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cancelled appointments')] class extends Component
{
    public string $search = '';
    public string $status = 'cancelled';
    public $appointments = [];

    public function mount(): void
    {
        $this->status = request()->query('status', 'cancelled');
        $this->loadAppointments();
    }

    public function updatedSearch(): void
    {
        $this->loadAppointments();
    }

    public function updatedStatus(): void
    {
        $this->loadAppointments();
    }

    public function loadAppointments(): void
    {
        $this->appointments = Appointment::query()
            ->with('client')
            ->whereIn('status', $this->status === 'cancelled' ? ['cancelled'] : ['no_show'])
            ->when($this->search, fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', '%'.$this->search.'%')))
            ->orderByDesc('cancelled_at')
            ->orderByDesc('id')
            ->get();
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ $status === 'cancelled' ? __('appointments.cancelled_history') : __('appointments.no_show_history') }}">
        <x-slot:actions>
            <flux:button href="{{ route('appointments.index') }}" icon="arrow-left">{{ __('common.back') }}</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="flex gap-3">
        <flux:input wire:model="search" placeholder="{{ __('appointments.search_client') }}" />
        <flux:select wire:model="status">
            <flux:select.option value="cancelled">{{ __('appointments.cancelled') }}</flux:select.option>
            <flux:select.option value="no_show">{{ __('appointments.no_show') }}</flux:select.option>
        </flux:select>
    </div>

    <flux:card>
        <flux:table bleed container>
            <flux:table.columns>
                <flux:table.column>{{ __('clients.name') }}</flux:table.column>
                <flux:table.column>{{ __('appointments.status') }}</flux:table.column>
                <flux:table.column>{{ __('appointments.date') }}</flux:table.column>
                <flux:table.column align="end">{{ __('appointments.final_charge') }}</flux:table.column>
                <flux:table.column>{{ __('appointments.cancellation_reason') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($appointments as $appointment)
                    <flux:table.row wire:key="appointment-{{ $appointment->id }}">
                        <flux:table.cell class="py-4">{{ $appointment->client->name }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="{{ $appointment->status === 'cancelled' ? 'red' : 'amber' }}">
                                {{ __("appointments.{$appointment->status}") }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $appointment->cancelled_at?->format('d M Y H:i') }}</flux:table.cell>
                        <flux:table.cell align="end" class="font-mono">€{{ $appointment->final_charge }}</flux:table.cell>
                        <flux:table.cell>{{ $appointment->cancellation_reason ?? __('appointments.no_reason') }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button href="{{ route('appointments.show', $appointment) }}" size="sm" icon="eye" variant="ghost">{{ __('appointments.view') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-8 text-center">
                            <flux:text variant="muted">{{ __('appointments.no_cancelled_appointments') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>
</div>
