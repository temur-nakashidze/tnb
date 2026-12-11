<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Who owes me">
    </x-page-header>
    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="$300" color="red">
            <x-slot:title>
                <flux:text>
                    Total owed to me
                </flux:text>
            </x-slot:title>
        </x-info-card>


        <x-info-card value="4">
            <x-slot:title>
                <flux:text>
                    Clients owning
                </flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:button icon="plus" variant="ghost" size="xs">
                    Add credit
                </flux:button>
            </x-slot:subtitle>
        </x-info-card>

    </div>
    <div class="w-full flex ">
        <flux:spacer />
        <flux:select class="max-w-50" placeholder="Sort">
            <flux:select.option>Oldest first</flux:select.option>
            <flux:select.option>Neuwst first</flux:select.option>
            <flux:select.option>Largest first</flux:select.option>
            <flux:select.option>Smallest first</flux:select.option>
        </flux:select>
    </div>
    <div class="space-y-4">
        <flux:card variant="filled" body="inset">
            <flux:card.header>
                <flux:card.heading size="lg" class="flex items-center gap-4">
                    Xatuna l.
                    <flux:text color="red" class="text-lg font-medium">200$</flux:text>
                </flux:card.heading>
                <flux:card.actions>
                    <flux:button>apply credit</flux:button>
                    <flux:button variant="primary">Record payment</flux:button>
                </flux:card.actions>
            </flux:card.header>
            <flux:card.body>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Service</flux:table.column>
                        <flux:table.column>Charge</flux:table.column>
                        <flux:table.column>Paid</flux:table.column>
                        <flux:table.column>Owed</flux:table.column>
                        <flux:table.column>Age</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4">Jul 29</flux:table.cell>
                            <flux:table.cell>Botox</flux:table.cell>
                            <flux:table.cell>170$</flux:table.cell>
                            <flux:table.cell>100$</flux:table.cell>
                            <flux:table.cell>
                                <flux:text color="red" class="font-medium">70$</flux:text>
                            </flux:table.cell>
                            <flux:table.cell>11 days</flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </flux:card.body>
        </flux:card>

        <flux:card variant="filled" body="inset">
            <flux:card.header>
                <flux:card.heading size="lg" class="flex items-center gap-4">
                    Xatuna l.
                    <flux:text color="red" class="text-lg font-medium">200$</flux:text>
                    <flux:badge color="green" variant="outline">30$ credit</flux:badge>
                </flux:card.heading>
                <flux:card.actions>
                    <flux:button>apply credit</flux:button>
                    <flux:button variant="primary">Record payment</flux:button>
                </flux:card.actions>
            </flux:card.header>
            <flux:card.body>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Service</flux:table.column>
                        <flux:table.column>Charge</flux:table.column>
                        <flux:table.column>Paid</flux:table.column>
                        <flux:table.column>Owed</flux:table.column>
                        <flux:table.column>Age</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4">Jul 29</flux:table.cell>
                            <flux:table.cell>Botox</flux:table.cell>
                            <flux:table.cell>170$</flux:table.cell>
                            <flux:table.cell>100$</flux:table.cell>
                            <flux:table.cell>
                                <flux:text color="red" class="font-medium">70$</flux:text>
                            </flux:table.cell>
                            <flux:table.cell>11 days</flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </flux:card.body>
        </flux:card>
    </div>
</div>
