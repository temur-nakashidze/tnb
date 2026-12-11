<?php

use Livewire\Component;

new class extends Component
{
    public string $tab = 'calendar';
};
?>
<div class="space-y-8">
    <x-page-header>
        <x-slot:title>
            <div class="flex items-center gap-4">
                Appointments
                <flux:radio.group size="sm" variant="segmented" wire:model.live="tab">
                    <flux:radio value="calendar" label="Calendar" checked></flux:radio>
                    <flux:radio value="list" label="List"></flux:radio>
                </flux:radio.group>
            </div>
        </x-slot:title>
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="$dispatch('open-create-appointment')">Add
                appointment</flux:button>
        </x-slot:actions>
    </x-page-header>
    @if ($tab == 'calendar')
        <div wire:ignore x-data="eventCalendar" wire:transition>
            <div class="hidden">
                <div x-ref="filter">
                    <flux:select class="w-40">
                        <flux:select.option value="all">all</flux:select.option>
                        <flux:select.option value="sheduled">Sheduled</flux:select.option>
                        <flux:select.option value="partialy-completed">Partialy completed</flux:select.option>
                        <flux:select.option value="completed">completed</flux:select.option>
                        <flux:select.option value="cenceled">cenceled</flux:select.option>
                        <flux:select.option value="no-show">No-show</flux:select.option>
                    </flux:select>
                </div>
            </div>

            <div x-ref="calendar"></div>
        </div>
    @endif
    @if ($tab == 'list')
        <div class="space-y-4">


            <div class="flex gap-3">
                <flux:input icon="magnifying-glass" class="max-w-84" />
                <flux:select class="w-40">
                    <flux:select.option value="all">all</flux:select.option>
                    <flux:select.option value="sheduled">Sheduled</flux:select.option>
                    <flux:select.option value="partialy-completed">Partialy completed</flux:select.option>
                    <flux:select.option value="completed">completed</flux:select.option>
                    <flux:select.option value="cenceled">cenceled</flux:select.option>
                    <flux:select.option value="no-show">No-show</flux:select.option>
                </flux:select>
            </div>
            <flux:card wire:transition>
                <flux:table bleed container>
                    <flux:table.columns>
                        <flux:table.column>Client</flux:table.column>
                        <flux:table.column>Phone</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Last appointment</flux:table.column>
                        <flux:table.column sortable>Next appointment</flux:table.column>
                        <flux:table.column align="end">Outstanding debt</flux:table.column>
                        <flux:table.column align="end">Aviable credit</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>

                        <flux:table.row>
                            <flux:table.cell class="py-6">Xatuna l.</flux:table.cell>
                            <flux:table.cell class="py-6">
                                <flux:badge color="blue">VIP</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>995 558 393232</flux:table.cell>
                            <flux:table.cell>02 Sep 2025</flux:table.cell>
                            <flux:table.cell variant="strong">
                                <flux:button href="#" variant="ghost" size="sm"
                                    icon:trailing="arrow-long-right">
                                    Today</flux:button>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:text color="amber" class="font-medium">100$</flux:text>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="font-mono">0.00$</flux:table.cell>
                            <flux:table.cell align="end" variant="strong">
                                <flux:dropdown>
                                    <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                    <flux:menu>
                                        <flux:menu.item :href="route('clients.show')" icon="eye">View profile
                                        </flux:menu.item>
                                        <flux:menu.item icon="pencil-square">Quick edit</flux:menu.item>
                                    </flux:menu>

                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>

                    </flux:table.rows>
                </flux:table>
            </flux:card>
        </div>
    @endif
</div>
