<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Purchases">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" icon:trailing="scroll-ph">Record purchase</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="2500$">
            <x-slot:title>
                <flux:text>Spent (30d)</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="650$" color="amber">
            <x-slot:title>
                <flux:text>Owed to supliers</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">3 open balances</flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="1130$" color="red">
            <x-slot:title>
                <flux:text>Overdue</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">1 bill past due
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>
    </div>
    {{-- period filter --}}
    <div class="grid grid-cols-12 gap-8">

        <div class="space-y-4 col-span-8">
            <div class="flex items-cetenr gap-2">
                <flux:radio.group variant="segmented">
                    <flux:radio value="all" label="All" checked />
                    <flux:radio value="overdue" label="Overdue" />
                    <flux:radio value="unpaid" label="Unpaid" />
                    <flux:radio value="paid" label="Paid" />
                </flux:radio.group>
                <flux:spacer />
                <flux:select class="w-40">
                    <flux:select.option>suplier A</flux:select.option>
                    <flux:select.option>suplier b</flux:select.option>
                    <flux:select.option>suplier c</flux:select.option>
                </flux:select>
                <flux:input class="max-w-xs" icon="magnifying-glass" />
            </div>
            <flux:card>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Supplier & bill</flux:table.column>
                        <flux:table.column>Items</flux:table.column>
                        <flux:table.column align="end">Amount</flux:table.column>
                        <flux:table.column align="end">Status</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4 font-mono">20 Nov 2026</flux:table.cell>
                            <flux:table.cell variant="strong">
                                Suplier A<br>
                                <flux:button size="xs" icon="receipt-ph" variant="subtle" class="-ml-1.5">
                                    INV-112-221
                                </flux:button>
                            </flux:table.cell>
                            <flux:table.cell>Filler Monalisa hard x 5
                            </flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="font-mono">
                                375$<br>
                                <flux:text color="amber">250$ oved</flux:text>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:badge rounded size="sm" color="red" class="flex">
                                    <span class="font-mono">22 nov 2026</span>
                                    <flux:icon name="dot-ph" variant="bold" />
                                    Overdue
                                </flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                        <flux:table.row>
                            <flux:table.cell class="py-4 font-mono">20 Nov 2026</flux:table.cell>

                            <flux:table.cell variant="strong">
                                Suplier A<br>
                                <flux:button size="xs" icon="receipt-ph" variant="subtle" class="-ml-1.5">
                                    INV-112-221
                                </flux:button>
                            </flux:table.cell>
                            <flux:table.cell>Filler Monalisa hard x 5
                            </flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="font-mono">
                                375$<br>
                                <flux:text color="amber">250$ oved</flux:text>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:badge rounded size="sm" color="red" class="flex">
                                    <span class="font-mono">22 nov 2026</span>
                                    <flux:icon name="dot-ph" variant="bold" />
                                    Overdue
                                </flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>
        <div class='col-span-4'>
            <flux:card variant="filled" body="inset">
                <flux:card.header>
                    <flux:card.heading>Supliers</flux:card.heading>
                    <flux:card.actions>
                        <flux:button icon="plus">Add</flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:item.group>
                    <flux:item>
                        <flux:item.heading size="sm">
                            Suplier A
                        </flux:item.heading>
                        <flux:item.subheading> +550 505 595 58</flux:item.subheading>
                        <flux:item.actions class="flex flex-col items-center justify-center">
                            <flux:text color="amber">250$ oved</flux:text>
                            <flux:text>4 purchases</flux:text>
                        </flux:item.actions>
                    </flux:item>
                </flux:item.group>
            </flux:card>
        </div>
    </div>
</div>
