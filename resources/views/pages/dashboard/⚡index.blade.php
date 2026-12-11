<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Dashboard">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="$dispatch('open-create-appointment')">Add appointment
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-8 mt-8">

        {{-- Top filters and quick action buttons --}}
        <div class="flex items-center justify-between  w-full">

            {{-- period filter --}}
            <div class="flex items-cetenr gap-2">
                <flux:radio.group variant="segmented">
                    <flux:radio value="today" label="Today" checked />
                    <flux:radio value="this week" label="This week" />
                    <flux:radio value="this month" label="This month" />
                    <flux:radio value="custom" label="Custom" />
                </flux:radio.group>
            </div>
            <flux:spacer />
        </div>
        {{-- info cards --}}
        <div class="grid grid-cols-4 gap-6">
            <x-info-card value="4,800">
                <x-slot:title>
                    <flux:text>
                        Service charges
                    </flux:text>
                </x-slot:title>
                <x-slot:icon>
                    <flux:icon name="money-wavy-ph" class="text-zinc-600" />
                </x-slot:icon>
                <x-slot:subtitle>
                    <div class="flex gap-1">
                        <flux:text>
                            Tips separate
                        </flux:text>
                        <flux:text variant="muted"> $100</flux:text>
                    </div>
                </x-slot:subtitle>
            </x-info-card>


            <x-info-card value="$800">
                <x-slot:title>
                    <flux:text>
                        Client debt
                    </flux:text>

                </x-slot:title>
                <x-slot:icon>
                    <flux:icon name="money-wavy-ph" class="text-zinc-600" />
                </x-slot:icon>

                <x-slot:subtitle>
                    <div class="flex gap-1">
                        <flux:text size="sm" variant="muted"> 3 clits unpayed</flux:text>
                    </div>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="$1,800">
                <x-slot:title>
                    <flux:text>
                        Outstanding suplier debt
                    </flux:text>
                </x-slot:title>
                <x-slot:icon>
                    <flux:icon name="money-wavy-ph" class="text-zinc-600" />
                </x-slot:icon>
                <x-slot:subtitle>
                    <div class="flex gap-1">
                        <flux:text>
                            Next due:
                        </flux:text>
                        <flux:text variant="muted"> 02 Dec 2026</flux:text>
                    </div>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="$800">
                <x-slot:title>
                    <flux:text>
                        Appointments
                    </flux:text>
                </x-slot:title>
                <x-slot:icon>
                    <flux:icon name="money-wavy-ph" class="text-zinc-600" />
                </x-slot:icon>
                <x-slot:subtitle>
                    <div class="flex gap-1">
                        <flux:text>
                            4 completed
                        </flux:text>
                        <flux:text variant="muted"> 5 sheduled</flux:text>
                    </div>
                </x-slot:subtitle>
            </x-info-card>

        </div>

        <div class="grid grid-cols-9 gap-8">
            <div class="col-span-5 space-y-8">
                {{-- Apcoming apointments --}}
                <flux:card body="inset" variant="filled">
                    <flux:card.header>
                        <flux:card.heading> Upcomming appointments</flux:card.heading>
                        <flux:card.actions>
                            <flux:button wire:navigate :href="route('appointments.index')" variant="ghost" size="sm">Open calendar
                            </flux:button>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:item.group class="rounded-lg">
                        <flux:item>
                            <flux:text size="lg" class="font-mono mr-6">
                                10:30
                            </flux:text>
                            <flux:item.heading>Xatuna L.</flux:item.heading>
                            <flux:item.subheading>Filler Lip. $200</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge icon="calendar">sheduled</flux:badge>
                            </flux:item.actions>
                        </flux:item>
                        <flux:item>
                            <flux:text size="lg" class="font-mono mr-6">
                                10:30
                            </flux:text>
                            <flux:item.heading>Xatuna L.</flux:item.heading>
                            <flux:item.subheading>Filler Lip. $200</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge icon="calendar">sheduled</flux:badge>
                            </flux:item.actions>
                        </flux:item>
                    </flux:item.group>
                </flux:card>



                {{-- recent finantial transactions --}}
                <flux:card body="inset" variant="filled">
                    <flux:card.header>
                        <flux:card.heading>Recent financial transactions</flux:card.heading>
                        <flux:card.actions>
                            <flux:button wire:navigate :href="route('finances.index')" variant="ghost" size="sm">Full ladger
                            </flux:button>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:item.group class="rounded-lg">
                        <flux:item>
                            <flux:item.heading>Xatuna L. -- Lip Filler</flux:item.heading>
                            <flux:item.subheading>Client payment 04 dec</flux:item.subheading>
                            <flux:item.actions>
                                <flux:text color="emerald" class="font-medium">+$150.00</flux:text>
                            </flux:item.actions>
                        </flux:item>
                        <flux:item>
                            <flux:item.heading>Jolifill -- #inv-209</flux:item.heading>
                            <flux:item.subheading>Suplier payment 03 dec</flux:item.subheading>
                            <flux:item.actions>
                                <flux:text>-$150.00</flux:text>
                            </flux:item.actions>
                        </flux:item>
                    </flux:item.group>
                </flux:card>


            </div>
            <div class="col-span-4 space-y-8">
                {{-- Invertory alerts --}}
                <flux:card body="inset" variant="filled">
                    <flux:card.header>
                        <flux:card.heading>Invertory alerts</flux:card.heading>
                        <flux:card.actions>
                            <flux:button wire:navigate :href="route('inventory.index')" variant="ghost" size="sm">Manage stock
                            </flux:button>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:item.group class="rounded-lg">
                        <flux:item>
                            <flux:item.heading>Botox vial (50U)</flux:item.heading>
                            <flux:item.subheading>min threshold: 2 vials</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge color="red">-1 vial</flux:badge>
                            </flux:item.actions>
                        </flux:item>
                        <flux:item>
                            <flux:item.heading>Filler revolax deep 1.1ml</flux:item.heading>
                            <flux:item.subheading>min threshold: 2 pcs</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge color="amber">2 pcs</flux:badge>
                            </flux:item.actions>
                        </flux:item>
                    </flux:item.group>
                </flux:card>



                {{-- Suplier payables --}}
                <flux:card body="inset" variant="filled">
                    <flux:card.header>
                        <flux:card.heading>Suplier payables</flux:card.heading>
                        <flux:card.actions>
                            <flux:button wire:navigate :href="route('purchases.index')" variant="ghost" size="sm">All suppliers
                            </flux:button>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:item.group class="rounded-lg">
                        <flux:item>
                            <flux:item.heading class="flex items-center gap-2" size="base">Jolifill<flux:badge
                                    color="amber" size="sm">Upcoming</flux:badge>
                            </flux:item.heading>
                            <flux:item.subheading>Due 02 Jan 2027</flux:item.subheading>
                            <flux:item.actions>
                                <flux:text class="font-mono" size="lg">$400</flux:text>
                            </flux:item.actions>
                        </flux:item>
                        <flux:item>
                            <flux:item.heading class="flex items-center gap-2">Pluspunkt aphoteke<flux:badge
                                    color="red" size="sm">Overdue</flux:badge>
                            </flux:item.heading>
                            <flux:item.subheading>Due 02 Jan 2027</flux:item.subheading>

                            <flux:item.actions>
                                <flux:text color="amber" color="red" class="font-mono" size="lg">$300
                                </flux:text>
                            </flux:item.actions>
                        </flux:item>
                    </flux:item.group>
                </flux:card>

            </div>
        </div>

    </div>


</div>
