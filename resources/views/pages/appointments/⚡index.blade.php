<?php

use App\Queries\Calendar\CalendarQuery;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component
{
    public string $tab = 'calendar';
    public string $statusFilter = 'all';
    public array $events = [];
    public ?string $quickCreateDate = null;
    public ?string $quickCreateTime = null;

    public function mount(): void
    {
        $this->loadEvents();
    }

    public function updatedTab(): void
    {
        $this->loadEvents();
    }

    public function updatedStatusFilter(): void
    {
        $this->loadEvents();
    }

    public function loadEvents(): void
    {
        if ($this->tab !== 'calendar') {
            $this->events = [];
            return;
        }

        $now = Carbon::now();
        $this->events = app(CalendarQuery::class)->events(
            $now->startOfMonth()->toDateString(),
            $now->endOfMonth()->toDateString(),
            $this->statusFilter,
        );
    }

    public function openQuickCreate(string $dateStr, string $timeStr): void
    {
        $this->quickCreateDate = $dateStr;
        $this->quickCreateTime = $timeStr;
        $this->dispatch('open-create-appointment');
        $this->dispatch('set-quick-create', date: $this->quickCreateDate, time: $this->quickCreateTime);
    }

    public function eventsJson(): string
    {
        return json_encode($this->events);
    }
};
?>

<div class="space-y-8">
    <x-page-header>
        <x-slot:title>
            <div class="flex items-center gap-4">
                {{ __('appointments.title') }}
                <flux:radio.group size="sm" variant="segmented" wire:model.live="tab">
                    <flux:radio value="calendar" label="Calendar" checked></flux:radio>
                    <flux:radio value="list" label="List"></flux:radio>
                </flux:radio.group>
            </div>
        </x-slot:title>
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="$dispatch('open-create-appointment')">
                {{ __('appointments.new_appointment') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    @if ($tab == 'calendar')
        <div wire:ignore
             x-data="eventCalendar({{ $eventsJson() }})"
             x-init="
                 $watch('statusFilter', () => { Alpine.store('calendarStatusFilter', $el.__x.statusFilter });
             "
             x-on:set-quick-create.window="quickCreateDate = $event.detail.date; quickCreateTime = $event.detail.time;"
             @click.window="handleDateClick($event)"
             wire:ignore
             class="h-[600px]"
             x-ref="calendar">
            <div x-ref="filter" class="hidden">
                <flux:select wire:model.live="statusFilter" class="w-40">
                    <flux:select.option value="all">{{ __('appointments.status_all') }}</flux:select.option>
                    <flux:select.option value="scheduled">{{ __('appointments.scheduled') }}</flux:select.option>
                    <flux:select.option value="completed">{{ __('appointments.completed') }}</flux:select.option>
                    <flux:select.option value="no_show">{{ __('appointments.no_show') }}</flux:select.option>
                    <flux:select.option value="cancelled">{{ __('appointments.cancelled') }}</flux:select.option>
                </flux:select>
            </div>
            <div x-ref="calendar"></div>
        </div>
    @endif

    @if ($tab == 'list')
        <div class="space-y-4">
            <div class="flex gap-3">
                <flux:input icon="magnifying-glass" class="max-w-84" />
                <flux:select wire:model.live="statusFilter" class="w-40">
                    <flux:select.option value="all">{{ __('appointments.status_all') }}</flux:select.option>
                    <flux:select.option value="scheduled">{{ __('appointments.scheduled') }}</flux:select.option>
                    <flux:select.option value="completed">{{ __('appointments.completed') }}</flux:select.option>
                    <flux:select.option value="no_show">{{ __('appointments.no_show') }}</flux:select.option>
                    <flux:select.option value="cancelled">{{ __('appointments.cancelled') }}</flux:select.option>
                </flux:select>
            </div>
            <flux:card wire:transition>
                <flux:table bleed container>
                    <flux:table.columns>
                        <flux:table.column>{{ __('clients.name') }}</flux:table.column>
                        <flux:table.column>{{ __('clients.phone') }}</flux:table.column>
                        <flux:table.column>{{ __('appointments.status') }}</flux:table.column>
                        <flux:table.column>{{ __('appointments.date') }}</flux:table.column>
                        <flux:table.column sortable>{{ __('appointments.next_appointment') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('appointments.outstanding_debt') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('appointments.available_credit') }}</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="py-8 text-center">
                            <flux:text variant="muted">{{ __('appointments.no_data') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>
    @endif
</div>
