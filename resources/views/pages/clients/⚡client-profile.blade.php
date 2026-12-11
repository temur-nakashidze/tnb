<?php

use Livewire\Component;

new class extends Component
{
    public string $tab = 'appointments';
};
?>

<div class="space-y-8">
    <x-page-header title="Client Namne" subtitle="+995 558 393232">
        <x-slot:actions>
            <flux:button icon="pencil-square"></flux:button>
            <flux:button icon="plus">Add credit/deposit</flux:button>
            <flux:button variant="primary" icon="plus">Appointment</flux:button>
        </x-slot:actions>
    </x-page-header>
    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="$300" color="yellow">
            <x-slot:title>
                <flux:text>
                    Outstanding debt
                </flux:text>
            </x-slot:title>
        </x-info-card>


        <x-info-card value="$50">
            <x-slot:title>
                <flux:text>
                    Aviable credit
                </flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:button icon="plus" variant="ghost" size="xs">
                    Add credit
                </flux:button>
            </x-slot:subtitle>
        </x-info-card>


        <x-info-card value="4">
            <x-slot:title>
                <flux:text>
                    Appointments
                </flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">
                    3 completed
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>


        <x-info-card value="$1200">
            <x-slot:title>
                <flux:text>
                    Total service charges
                </flux:text>
            </x-slot:title>
        </x-info-card>
    </div>
    <div class="grid grid-cols-4 gap-8 items-start">
        <x-ui.tabs class="col-span-3" wire:model="tab" default="appintments">
            <x-ui.tabs.list>
                <x-ui.tabs.tab name="appointments">Appointments</x-ui.tabs.tab>
                <x-ui.tabs.tab name="photos">Photos</x-ui.tabs.tab>
                <x-ui.tabs.tab name="financial-history">Financial history</x-ui.tabs.tab>
            </x-ui.tabs.list>

            <x-ui.tabs.panel name="appointments">
                <flux:table bleed container:class="-my-4!">


                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4" variant="strong">
                                Filler touch up
                                <flux:text class="font-mono">Jul 29, 10:45 AM</flux:text>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="sky" size="sm">Sheduled</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:text class="font-mono">Not billed</flux:text>
                                <flux:text class="font-mono">Est. $240</flux:text>
                            </flux:table.cell>

                            <flux:table.cell class="space-x-2" align="end">
                                <flux:button size="sm">Apply credit</flux:button>
                                <flux:button size="sm" variant="primary">Record payment</flux:button>
                            </flux:table.cell>

                        </flux:table.row>

                        <flux:table.row>
                            <flux:table.cell class="py-4" variant="strong">
                                Filler touch up
                                <flux:text class="font-mono">Jul 29, 10:45 AM</flux:text>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="green" size="sm">Completed</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:text class="font-mono" color="amber">$80 owed</flux:text>
                                <flux:text class="font-mono">Est. $240/ Paid $140</flux:text>
                            </flux:table.cell>

                            <flux:table.cell class="space-x-2" align="end">
                                <flux:button size="sm">Apply credit</flux:button>
                                <flux:button size="sm" variant="primary">Record payment</flux:button>
                            </flux:table.cell>

                        </flux:table.row>
                        <flux:table.row>
                            <flux:table.cell class="py-4" variant="strong">
                                Filler touch up
                                <flux:text class="font-mono">Jul 29, 10:45 AM</flux:text>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="green" size="sm">Completed</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:text class="font-mono" color="amber">$80 owed</flux:text>
                                <flux:text class="font-mono">Est. $240/ Paid $140</flux:text>
                            </flux:table.cell>

                            <flux:table.cell class="space-x-2" align="end">

                            </flux:table.cell>

                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </x-ui.tabs.panel>

            <x-ui.tabs.panel name="photos">Profile content.</x-ui.tabs.panel>
            <x-ui.tabs.panel name="financial-history">
                <flux:table bleed container:class="-my-4!">
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Type</flux:table.column>
                        <flux:table.column>Description</flux:table.column>
                        <flux:table.column>Amount</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4">Jul 29</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="indigo">Credit recived</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="py-0">Deposit
                            </flux:table.cell>
                            <flux:table.cell class="py-0">
                                <flux:text>+50</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                        <flux:table.row>
                            <flux:table.cell class="py-4">Jul 18</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="emerald">Payment</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="py-0">Jaw filler
                            </flux:table.cell>
                            <flux:table.cell class="py-0">
                                <flux:text color="green">+250$</flux:text>
                            </flux:table.cell>
                        </flux:table.row>

                        <flux:table.row>
                            <flux:table.cell class="py-4">Jul 18</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="lime">Tip</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="py-0">Jaw filler
                            </flux:table.cell>
                            <flux:table.cell class="py-0">
                                <flux:text color="green">+10$</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </x-ui.tabs.panel>
        </x-ui.tabs>

        <flux:card body="inset" variant="soft">
            <flux:card.header>
                <flux:heading>Note</flux:heading>

                <flux:card.actions>
                    <flux:button size="sm" icon="arrow-counter-clockwise-ph" variant="ghost"></flux:button>
                </flux:card.actions>
            </flux:card.header>
            <flux:card.body>
                {{-- <flux:text>
                    dsadass
                </flux:text> --}}
                <x-ui.textarea-ghost value="  dsakjdshak">

                </x-ui.textarea-ghost>
            </flux:card.body>
        </flux:card>
    </div>
</div>
