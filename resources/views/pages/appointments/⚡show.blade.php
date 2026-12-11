<?php

use Livewire\Component;

new class extends Component
{
    public string $tab = 'financial-history';
};
?>

<div class="space-y-8">
    <x-page-header>
        <x-slot:title>
            <div class="flex items-center gap-3">
                dsadsa
                <flux:badge color="sky">Sheduled</flux:badge>
            </div>
            <flux:text class="font-mono">1 now 2023</flux:text>
        </x-slot:title>
        <x-slot:actions>
            <flux:button icon="pencil-square"></flux:button>
            <flux:button>Cancel</flux:button>
            <flux:spacer class="mx-2"></flux:spacer>
            <flux:button color="red" icon="trash">Delete</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-12 gap-8 items-start">
        <flux:card variant="filled" body="inset" class="col-span-7 space-y-4">
            <flux:card.header>
                <flux:card.heading>Service(s)</flux:card.heading>
                <flux:card.subheading variant="muted">Stock deduction on after completion
                </flux:card.subheading>
            </flux:card.header>

            {{-- Services list --}}
            <flux:card body="divided">
                <flux:card.header>
                    <flux:card.heading class="flex items-end">
                        Lip Filler
                        <flux:icon name="dot-ph" class="-mx-1.5 -mb-0.5" />
                        <flux:text>Fillers</flux:text>
                    </flux:card.heading>
                    <flux:card.subheading>
                        <div class="flex items-center gap-1">
                            <flux:text>
                                Price snapshot:
                            </flux:text>
                            <flux:text variant="strong" class="font-medium">$140.00
                            </flux:text>
                            <flux:icon name="dot-ph" class="-mx-1.5" />
                            <flux:text class="font-mono">45 min</flux:text>
                        </div>
                    </flux:card.subheading>
                    <flux:card.actions>
                        <flux:button>Edit materials</flux:button>
                        <flux:button variant="primary">Complete service</flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:card.body>
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>Planned materials</flux:table.column>
                            <flux:table.column></flux:table.column>
                            <flux:table.column align="end">Est. $45.40</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>

                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>
                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>
                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>

                        </flux:table.rows>
                    </flux:table>
                </flux:card.body>
            </flux:card>

            <flux:card body="divided">
                <flux:card.header>
                    <flux:card.heading class="flex items-end">
                        Lip Filler
                        <flux:icon name="dot-ph" class="-mx-1.5 -mb-0.5" />
                        <flux:text>Fillers</flux:text>
                    </flux:card.heading>
                    <flux:card.subheading>
                        <div class="flex items-center gap-1">
                            <flux:text>
                                Price snapshot:
                            </flux:text>
                            <flux:text variant="strong" class="font-medium">$140.00
                            </flux:text>
                            <flux:icon name="dot-ph" class="-mx-1.5" />
                            <flux:text class="font-mono">45 min</flux:text>
                        </div>
                    </flux:card.subheading>
                    <flux:card.actions>
                        <flux:button>Edit materials</flux:button>
                        <flux:button variant="primary">Complete service</flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:card.body>
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>Planned materials</flux:table.column>
                            <flux:table.column></flux:table.column>
                            <flux:table.column align="end">Est. $45.40</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>

                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>
                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>
                            <flux:table.row>
                                <flux:table.cell variant="strong">Revolax deep</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">12 in stock</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">1 pc</flux:table.cell>
                            </flux:table.row>

                        </flux:table.rows>
                    </flux:table>
                </flux:card.body>
            </flux:card>
        </flux:card>
        <div class="col-span-5 space-y-8">

            <flux:card body="inset" variant="filled">
                <flux:card.header>
                    <flux:card.heading>
                        Finantial summary
                    </flux:card.heading>
                </flux:card.header>
                <flux:card.body class="space-y-4">
                    <div class="flex items-center justify-between">
                        <flux:text>Final appointment charge</flux:text>
                        <flux:text class="font-medium" variant="strong">$280</flux:text>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text>Payments received</flux:text>
                        <flux:text class="font-medium" color="green" variant="strong">$150</flux:text>
                    </div>
                    <div class="flex items-center justify-between">
                        <flux:text>Client credit applied</flux:text>
                        <flux:text class="font-medium" color="green" variant="strong">$30</flux:text>
                    </div>
                    <flux:separator />
                    <div class="flex items-center justify-between">
                        <flux:text variant="strong" class="font-medium">Remaining owed</flux:text>
                        <flux:text class="font-medium" color="amber" variant="strong">$100</flux:text>
                    </div>
                    <flux:card variant="soft" size="sm" class="flex items-center justify-between">
                        <flux:text>Tip (separate from debt)</flux:text>
                        <flux:text>20$</flux:text>
                    </flux:card>
                    <div class="grid grid-cols-2 gap-2">

                        <flux:button variant="primary">Record paiment</flux:button>
                        <flux:button>Apply credit ($50)</flux:button>
                        <flux:button>Record tip</flux:button>
                        <flux:button color="red">Issue refund</flux:button>

                    </div>
                </flux:card.body>
            </flux:card>
            <flux:card>
                <flux:card.header>
                    <flux:card.heading>Appointment notes</flux:card.heading>
                </flux:card.header>
                <flux:card.body>
                    <x-ui.textarea-ghost value="  dsakjdshak"></x-ui.textarea-ghost>
                </flux:card.body>
            </flux:card>
        </div>

    </div>
</div>
