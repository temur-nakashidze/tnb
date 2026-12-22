<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-zinc-100 dark:bg-zinc-800">
    <flux:sidebar sticky collapsible="true" class=" bg-zinc-100 dark:bg-zinc-900">
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.collapse
                class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                {{ __('nav.dashboard') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="calendar-dots-ph" badge="12" badge:color="primary" :href="route('appointments.index')"
                :current="request()->routeIs('appointments')" wire:navigate>
                {{ __('nav.calendar') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="users-ph" :href="route('clients.index')" :current="request()->routeIs('clients.index')" wire:navigate>
                {{ __('nav.clients') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="sparkle-ph" :href="route('services')" :current="request()->routeIs('services')" wire:navigate>
                {{ __('nav.services') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="syringe-ph" :href="route('inventory.index')" :current="request()->routeIs('inventory')" wire:navigate>
                {{ __('nav.inventory') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="package-ph" :href="route('purchases.index')" :current="request()->routeIs('purchases')" wire:navigate>
                {{ __('nav.purchases') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="cash-register-ph" :href="route('finances.index')" :current="request()->routeIs('finances')" wire:navigate>
                {{ __('nav.finances') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="chart-bar-ph" :href="route('reports')" :current="request()->routeIs('reports')" wire:navigate>
                {{ __('nav.reports') }}
            </flux:sidebar.item>
            <flux:sidebar.item icon="cog" :href="route('profile.edit')" :current="request()->routeIs('settings.*')" wire:navigate>
                {{ __('nav.settings') }}
            </flux:sidebar.item>
        </flux:sidebar.nav>

        <flux:spacer />

        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('nav.settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('nav.logout') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>


    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
