<?php

use App\Enums\Locale;
use App\Models\Setting;
use Flux\Flux;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Language & Timezone settings')] class extends Component {
    public string $locale = '';
    public string $timezone = '';

    public function mount(): void
    {
        $this->locale = Auth::user()->locale?->value ?? config('app.locale');
        $this->timezone = Setting::timezone();
    }

    public function updateLocale(): void
    {
        $validated = $this->validate([
            'locale' => ['required', 'string', Rule::enum(Locale::class)],
        ]);

        $locale = Locale::from($validated['locale']);

        Auth::user()->update([
            'locale' => $locale,
        ]);

        App::setLocale($locale->value);
        Date::setLocale($locale->value);

        Flux::toast(variant: 'success', text: __('Language updated.'));
    }

    public function updateTimezone(): void
    {
        $validated = $this->validate([
            'timezone' => ['required', 'string', 'timezone'],
        ]);

        Setting::setValue(Setting::KEY_TIMEZONE, $validated['timezone']);

        $this->timezone = Setting::timezone();

        Flux::toast(variant: 'success', text: __('Timezone updated.'));
    }

    #[Computed]
    public function timezones(): array
    {
        $identifiers = DateTimeZone::listIdentifiers();
        $grouped = [];

        foreach ($identifiers as $tz) {
            $parts = explode('/', $tz, 2);
            $region = $parts[0] ?? 'Other';
            $grouped[$region][] = $tz;
        }

        ksort($grouped);

        return $grouped;
    }

    #[Computed]
    public function currentTimezoneOffset(): string
    {
        try {
            $tz = new DateTimeZone($this->timezone);
            $now = new DateTime('now', $tz);
            $offset = $tz->getOffset($now);
            $hours = intdiv($offset, 3600);
            $minutes = abs(intdiv($offset % 3600, 60));

            return sprintf('%+03d:%02d', $hours, $minutes);
        } catch (\Exception) {
            return '';
        }
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Language & Timezone settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Language')" :subheading="__('Choose your preferred language for the interface')">
        <form wire:submit="updateLocale" class="mt-6 space-y-6">
            <flux:select wire:model="locale" :label="__('Language')" required>
                @foreach (\App\Enums\Locale::cases() as $localeOption)
                    <flux:select.option wire:key="locale-option-{{ $localeOption->value }}" value="{{ $localeOption->value }}">{{ $localeOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="locale" />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" data-test="update-language-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>
    </x-pages::settings.layout>

    <x-pages::settings.layout :heading="__('Timezone')" :subheading="__('Set the timezone for appointment times and reports')">
        <form wire:submit="updateTimezone" class="mt-6 space-y-6">
            <flux:select wire:model="timezone" :label="__('Timezone')" required searchable>
                @foreach ($timezones as $region => $timezonesInRegion)
                    <flux:select.group wire:key="timezone-region-{{ $region }}" label="{{ $region }}">
                        @foreach ($timezonesInRegion as $tz)
                            <flux:select.option wire:key="timezone-{{ $tz }}" value="{{ $tz }}" {{ $tz === $timezone ? 'selected' : '' }}>
                                {{ $tz }}
                            </flux:select.option>
                        @endforeach
                    </flux:select.group>
                @endforeach
            </flux:select>
            <flux:error name="timezone" />

            <div class="flex items-center gap-4 text-sm">
                <flux:text variant="muted">
                    {{ __('Current offset: :offset', ['offset' => $currentTimezoneOffset]) }}
                </flux:text>
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" data-test="update-timezone-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>
    </x-pages::settings.layout>
</section>
