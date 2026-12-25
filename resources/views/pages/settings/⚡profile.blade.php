<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && !Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return !Auth::user() instanceof MustVerifyEmail || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }

    #[Computed]
    public function backupInfo(): array
    {
        $dbPath = database_path('database.sqlite');
        $dbSize = file_exists($dbPath) ? round(filesize($dbPath) / 1024, 1) . ' KB' : 'N/A';

        $lastMigration = DB::table('migrations')->latest('batch')->first();
        $lastMigrationName = $lastMigration?->migration ?? 'none';
        $lastMigrationBatch = $lastMigration?->batch ?? 'none';

        $diskFree = round(disk_free_space('.') / 1024 / 1024 / 1024, 2) . ' GB';
        $diskTotal = round(disk_total_space('.') / 1024 / 1024 / 1024, 2) . ' GB';

        return [
            'database_size' => $dbSize,
            'last_migration' => $lastMigrationName,
            'last_migration_batch' => $lastMigrationBatch,
            'disk_free' => $diskFree,
            'disk_total' => $diskTotal,
        ];
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer"
                                wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>

    {{-- Backup info section --}}
    <x-pages::settings.layout :heading="__('Backup info')" :subheading="__('System information for backup and recovery reference')">
        <flux:card class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <flux:text variant="muted" size="sm">{{ __('Database size') }}</flux:text>
                    <flux:text class="font-mono">{{ $this->backupInfo['database_size'] }}</flux:text>
                </div>
                <div>
                    <flux:text variant="muted" size="sm">{{ __('Last migration') }}</flux:text>
                    <flux:text class="font-mono truncate">{{ $this->backupInfo['last_migration'] }}</flux:text>
                </div>
                <div>
                    <flux:text variant="muted" size="sm">{{ __('Migration batch') }}</flux:text>
                    <flux:text class="font-mono">{{ $this->backupInfo['last_migration_batch'] }}</flux:text>
                </div>
                <div>
                    <flux:text variant="muted" size="sm">{{ __('Disk space') }}</flux:text>
                    <flux:text class="font-mono">{{ $this->backupInfo['disk_free'] }} /
                        {{ $this->backupInfo['disk_total'] }}</flux:text>
                </div>
            </div>
        </flux:card>
    </x-pages::settings.layout>
</section>
