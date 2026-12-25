<?php

use App\Queries\Calendar\CalendarQuery;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public string $view = 'week';
    public string $statusFilter = 'all';

    #[Locked]
    public string $anchorDate = '';

    public function mount(): void
    {
        $this->anchorDate = CarbonImmutable::now(LocalTime::timezone())->toDateString();
    }

    #[Computed]
    public function calendar(): array
    {
        return app(CalendarQuery::class)->calendar($this->view, $this->anchorDate, $this->statusFilter);
    }

    public function updatedView(): void
    {
        Validator::make(['view' => $this->view], [
            'view' => ['required', 'in:month,week,day'],
        ])->validate();
    }

    public function updatedStatusFilter(): void
    {
        Validator::make(['statusFilter' => $this->statusFilter], [
            'statusFilter' => ['required', 'in:all,scheduled,completed,no_show,cancelled'],
        ])->validate();
    }

    public function navigate(string $direction): void
    {
        Validator::make(['direction' => $direction], [
            'direction' => ['required', 'in:previous,next,today'],
        ])->validate();

        if ($direction === 'today') {
            $this->anchorDate = CarbonImmutable::now(LocalTime::timezone())->toDateString();
            return;
        }

        $date = CarbonImmutable::parse($this->anchorDate, LocalTime::timezone());
        $offset = $direction === 'next' ? 1 : -1;

        $this->anchorDate = match ($this->view) {
            'month' => $date->addMonthsNoOverflow($offset)->toDateString(),
            'day' => $date->addDays($offset)->toDateString(),
            default => $date->addWeeks($offset)->toDateString(),
        };
    }

    public function openQuickCreate(string $date, string $time = '09:00'): void
    {
        $validated = Validator::make(compact('date', 'time'), [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ])->validate();

        $this->dispatch('open-create-appointment', date: $validated['date'], time: $validated['time']);
    }

    #[On('appointments-changed')]
    public function refreshCalendar(): void
    {
        unset($this->calendar);
    }
};
?>

<div class="space-y-6">
    <x-page-header>
        <x-slot:title>
            <div class="flex flex-wrap items-center gap-4">
                {{ __('appointments.title') }}
                <flux:radio.group size="sm" variant="segmented" wire:model.live="view" aria-label="{{ __('appointments.calendar_view') }}">
                    <flux:radio value="month" label="{{ __('appointments.calendar_month') }}" />
                    <flux:radio value="week" label="{{ __('appointments.calendar_week') }}" />
                    <flux:radio value="day" label="{{ __('appointments.calendar_day') }}" />
                </flux:radio.group>
            </div>
        </x-slot:title>
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="$dispatch('open-create-appointment')">
                {{ __('appointments.new_appointment') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <flux:card class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <flux:button variant="ghost" icon="chevron-left" aria-label="{{ __('appointments.previous_period') }}" wire:click="navigate('previous')" />
                <flux:button variant="ghost" wire:click="navigate('today')">{{ __('appointments.today') }}</flux:button>
                <flux:button variant="ghost" icon="chevron-right" aria-label="{{ __('appointments.next_period') }}" wire:click="navigate('next')" />
                <flux:heading size="lg" class="ms-2">{{ $this->calendar['title'] }}</flux:heading>
            </div>

            <flux:select wire:model.live="statusFilter" class="w-44" aria-label="{{ __('appointments.status') }}">
                <flux:select.option value="all">{{ __('appointments.status_all') }}</flux:select.option>
                <flux:select.option value="scheduled">{{ __('appointments.scheduled') }}</flux:select.option>
                <flux:select.option value="completed">{{ __('appointments.completed') }}</flux:select.option>
                <flux:select.option value="no_show">{{ __('appointments.no_show') }}</flux:select.option>
                <flux:select.option value="cancelled">{{ __('appointments.cancelled') }}</flux:select.option>
            </flux:select>
        </div>

        @if ($view === 'month')
            <div class="grid grid-cols-7 border-s border-t border-zinc-200 dark:border-zinc-700">
                @foreach ($this->calendar['weekdays'] as $weekday)
                    <div wire:key="weekday-{{ $loop->index }}" class="border-b border-e border-zinc-200 px-2 py-2 text-center text-xs font-medium text-zinc-500 dark:border-zinc-700">
                        {{ $weekday }}
                    </div>
                @endforeach

                @foreach ($this->calendar['days'] as $day)
                    <section wire:key="month-day-{{ $day['date'] }}" class="min-h-28 border-b border-e border-zinc-200 p-1.5 dark:border-zinc-700 {{ $day['is_current_month'] ? '' : 'bg-zinc-50/70 dark:bg-zinc-900/40' }}">
                        <button type="button" class="mb-1 flex size-7 items-center justify-center rounded-full text-sm {{ $day['is_today'] ? 'bg-accent-600 font-semibold text-white' : 'text-zinc-700 dark:text-zinc-200' }}" wire:click="openQuickCreate('{{ $day['date'] }}')" aria-label="{{ __('appointments.create_on_date', ['date' => $day['date']]) }}">
                            {{ $day['day'] }}
                        </button>
                        <div class="space-y-1">
                            @foreach ($day['appointments'] as $appointment)
                                <a wire:key="month-appointment-{{ $appointment['id'] }}" wire:click.stop href="{{ $appointment['url'] }}" class="block truncate rounded px-1.5 py-1 text-xs text-accent-950 ring-1 ring-accent-200 dark:bg-accent-900/40 dark:text-accent-100 dark:ring-accent-800" title="{{ $appointment['time'] }} · {{ $appointment['client'] }}">
                                    <span class="font-medium">{{ $appointment['time'] }}</span>
                                    {{ $appointment['client'] }}
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @elseif ($view === 'day')
            @php($day = $this->calendar['days'][0])
            <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
                @foreach ($this->calendar['hours'] as $hour)
                    @php($hourAppointments = array_values(array_filter($day['appointments'], fn (array $appointment): bool => str_starts_with($appointment['time'], substr($hour, 0, 2).':'))))
                    <div wire:key="day-hour-{{ $hour }}" wire:click="openQuickCreate('{{ $day['date'] }}', '{{ $hour }}')" class="grid min-h-16 grid-cols-[4.5rem_1fr] border-b border-zinc-200 last:border-b-0 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/40">
                        <div class="border-e border-zinc-200 px-3 py-2 text-xs text-zinc-500 dark:border-zinc-700">{{ $hour }}</div>
                        <div class="space-y-1 p-1.5">
                            @foreach ($hourAppointments as $appointment)
                                <a wire:key="day-appointment-{{ $appointment['id'] }}" wire:click.stop href="{{ $appointment['url'] }}" class="block rounded-md bg-accent-50 px-3 py-2 text-sm text-accent-950 ring-1 ring-accent-200 dark:bg-accent-900/40 dark:text-accent-100 dark:ring-accent-800">
                                    <span class="font-medium">{{ $appointment['time'] }}–{{ $appointment['end_time'] }}</span>
                                    <span class="ms-2">{{ $appointment['client'] }}</span>
                                    <span class="ms-2 text-xs opacity-70">{{ __('appointments.' . $appointment['status']) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-7">
                @foreach ($this->calendar['days'] as $day)
                    <section wire:key="week-day-{{ $day['date'] }}" class="min-h-52 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <button type="button" wire:click="openQuickCreate('{{ $day['date'] }}')" class="text-start text-sm font-medium {{ $day['is_today'] ? 'text-accent-700 dark:text-accent-300' : 'text-zinc-700 dark:text-zinc-200' }}">
                                {{ $this->calendar['weekdays'][$loop->index] }} {{ $day['day'] }}
                            </button>
                            <flux:button size="xs" variant="ghost" icon="plus" aria-label="{{ __('appointments.create_on_date', ['date' => $day['date']]) }}" wire:click="openQuickCreate('{{ $day['date'] }}')" />
                        </div>

                        <div class="space-y-2">
                            @forelse ($day['appointments'] as $appointment)
                                <a wire:key="week-appointment-{{ $appointment['id'] }}" href="{{ $appointment['url'] }}" class="block rounded-md bg-accent-50 px-2.5 py-2 text-sm text-accent-950 ring-1 ring-accent-200 dark:bg-accent-900/40 dark:text-accent-100 dark:ring-accent-800">
                                    <span class="block text-xs font-medium">{{ $appointment['time'] }}–{{ $appointment['end_time'] }}</span>
                                    <span class="mt-0.5 block truncate">{{ $appointment['client'] }}</span>
                                    <span class="mt-0.5 block text-xs opacity-70">{{ __('appointments.' . $appointment['status']) }}</span>
                                </a>
                            @empty
                                <button type="button" wire:click="openQuickCreate('{{ $day['date'] }}')" class="w-full rounded-md border border-dashed border-zinc-300 px-2 py-3 text-xs text-zinc-500 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/40">
                                    {{ __('appointments.no_appointments') }}
                                </button>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </flux:card>
</div>
