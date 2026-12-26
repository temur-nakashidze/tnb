<?php

use App\Livewire\Forms\PurchaseEntryForm;
use App\Livewire\Forms\SupplierPaymentForm;
use App\Models\Purchase;
use App\Queries\Purchases\PurchaseIndexQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public bool $showPurchaseModal = false;
    public bool $showPaymentModal = false;
    public bool $showPurchaseDetailModal = false;
    #[Locked]
    public ?int $detailPurchaseId = null;
    #[Locked]
    public ?int $paymentPurchaseId = null;
    public PurchaseEntryForm $purchaseForm;
    public SupplierPaymentForm $paymentForm;

    public function mount(): void
    {
        $this->purchaseForm->purchased_on = now()->format('Y-m-d');
    }

    public function openPurchaseModal(): void
    {
        $this->resetValidation();
        $this->purchaseForm->fill([
            'supplier_id' => null,
            'purchased_on' => now()->format('Y-m-d'),
            'invoice_ref' => '',
            'due_on' => '',
            'paid_now' => '0',
            'notes' => '',
            'lines' => [
                [
                    'product_id' => null,
                    'quantity' => '1',
                    'line_cost' => '0',
                ],
            ],
        ]);
        $this->showPurchaseModal = true;
    }

    public function addLine(): void
    {
        $this->purchaseForm->lines[] = [
            'product_id' => null,
            'quantity' => '1',
            'line_cost' => '0',
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->purchaseForm->lines[$index]);
        $this->purchaseForm->lines = array_values($this->purchaseForm->lines);
    }

    public function totalCost(): string
    {
        $total = '0';
        foreach ($this->purchaseForm->lines as $line) {
            if (is_numeric($line['line_cost'] ?? null)) {
                $total = bcadd($total, (string) $line['line_cost'], 2);
            }
        }
        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    #[Computed]
    public function purchases(): LengthAwarePaginator
    {
        return app(PurchaseIndexQuery::class)->purchases();
    }

    #[Computed]
    public function suppliers(): Collection
    {
        return app(PurchaseIndexQuery::class)->activeSuppliers();
    }

    #[Computed]
    public function products(): Collection
    {
        return app(PurchaseIndexQuery::class)->activeProducts();
    }

    #[Computed]
    public function purchaseCount(): int
    {
        return app(PurchaseIndexQuery::class)->purchaseCount();
    }

    #[Computed]
    public function purchaseTotal(): string
    {
        return app(PurchaseIndexQuery::class)->totalPurchaseCost();
    }

    public function savePurchase(): void
    {
        $validated = $this->purchaseForm->validate();

        app(\App\Actions\Purchases\RecordPurchase::class)->handle([
            'supplier_id' => $validated['supplier_id'],
            'purchased_on' => $validated['purchased_on'],
            'invoice_ref' => $validated['invoice_ref'] ?: null,
            'due_on' => $validated['due_on'] ?: null,
            'paid_now' => $validated['paid_now'],
            'notes' => $validated['notes'] ?: null,
            'request_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => $validated['lines'],
        ]);

        $this->showPurchaseModal = false;
        $this->dispatch('notify', message: __('purchases.purchase_recorded'));
    }

    public function openPaymentModal(int $purchaseId): void
    {
        $this->paymentPurchaseId = $purchaseId;
        $purchase = app(PurchaseIndexQuery::class)->purchaseWithPayments($purchaseId);
        $payable = app(SupplierPayableQuery::class)->purchasePayable($purchase);
        $this->paymentForm->fill([
            'amount' => bccomp($payable, '0', 2) > 0 ? $payable : '0',
            'paid_on' => now()->format('Y-m-d'),
            'note' => '',
        ]);
        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function saveSupplierPayment(): void
    {
        $validated = $this->paymentForm->validate();

        app(\App\Actions\Purchases\RecordSupplierPayment::class)->handle([
            'purchase_id' => $this->paymentPurchaseId,
            'amount' => $validated['amount'],
            'paid_on' => $validated['paid_on'],
            'note' => $validated['note'] ?: null,
            'request_key' => (string) Str::uuid(),
        ]);

        $this->showPaymentModal = false;
        $this->dispatch('notify', message: __('purchases.payment_recorded'));
    }

    public function openPurchaseDetailModal(int $purchaseId): void
    {
        $this->detailPurchaseId = $purchaseId;
        $this->showPurchaseDetailModal = true;
    }

    #[Computed]
    public function purchaseDetail(): ?Purchase
    {
        if (!$this->detailPurchaseId) {
            return null;
        }

        return app(PurchaseIndexQuery::class)->purchaseDetail($this->detailPurchaseId);
    }
};
?>

<div>
    <div class="space-y-8">
        <x-page-header title="{{ __('purchases.title') }}">
            <x-slot:actions>
                <flux:button variant="primary" icon="plus" wire:click="openPurchaseModal">
                    {{ __('purchases.record_purchase') }}</flux:button>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <x-info-card value="{{ $this->purchaseCount }}">
                <x-slot:title>
                    <flux:text>{{ __('purchases.new_purchase') }}</flux:text>
                </x-slot:title>
            </x-info-card>

            <x-info-card value="€{{ $this->purchaseTotal }}">
                <x-slot:title>
                    <flux:text>{{ __('purchases.total_cost') }}</flux:text>
                </x-slot:title>
            </x-info-card>
            <x-info-card value="{{ $this->suppliers->count() }}">
                <x-slot:title>
                    <flux:text>{{ __('purchases.suppliers') }}</flux:text>
                </x-slot:title>
            </x-info-card>
        </div>
        <div class="space-y-4">
            <flux:card>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>{{ __('purchases.purchased_on') }}</flux:table.column>
                        <flux:table.column>{{ __('purchases.supplier') }}</flux:table.column>
                        <flux:table.column>{{ __('purchases.items') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('purchases.total_cost') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('purchases.payable') }}</flux:table.column>
                        <flux:table.column>{{ __('purchases.payment_status') }}</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->purchases as $purchase)
                            <flux:table.row wire:key="purchase-{{ $purchase->id }}">
                                <flux:table.cell class="py-4 font-mono">{{ $purchase->purchased_on->format('d M Y') }}
                                </flux:table.cell>
                                <flux:table.cell variant="strong">
                                    {{ $purchase->supplier->name }}
                                    @if ($purchase->invoice_ref)
                                        <flux:text variant="muted">{{ $purchase->invoice_ref }}</flux:text>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    {{ $purchase->items->map(fn($item) => $item->product->name . ' × ' . $item->quantity)->join(', ') }}
                                </flux:table.cell>
                                <flux:table.cell align="end" variant="strong" class="font-mono">
                                    €{{ $purchase->total_cost }}
                                </flux:table.cell>
                                @php
                                    $statusColor = match ($purchase->purchase_status) {
                                        'paid' => 'green',
                                        'overdue' => 'red',
                                        'partial' => 'amber',
                                        default => 'gray',
                                    };
                                @endphp
                                <flux:table.cell align="end" class="font-mono €">
                                    €{{ $purchase->purchase_payable }}
                                </flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" color="{{ $statusColor }}">
                                        {{ __('purchases.' . $purchase->purchase_status) }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:button size="sm" variant="ghost"
                                        wire:click="openPurchaseDetailModal({{ $purchase->id }})">
                                        {{ __('purchases.view_purchase') }}
                                    </flux:button>
                                    @if (bccomp($purchase->purchase_payable, '0', 2) > 0)
                                        <flux:button size="sm" wire:click="openPaymentModal({{ $purchase->id }})">
                                            {{ __('purchases.record_supplier_payment') }}
                                        </flux:button>
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="7" class="py-8 text-center">
                                    <flux:text variant="muted">{{ __('purchases.no_purchases') }}</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>
            {{ $this->purchases->links() }}
        </div>
    </div>

    <flux:modal wire:model="showPurchaseModal" name="purchase-form" variant="bare" class="md:w-4xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>{{ __('purchases.record_purchase') }}</flux:card.heading>
                    </flux:card.header>
                    <flux:card.body class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <flux:field>
                                <flux:label>{{ __('purchases.supplier') }}</flux:label>
                                <flux:select wire:model="purchaseForm.supplier_id">
                                    <flux:select.option value="">{{ __('purchases.select_supplier') }}
                                    </flux:select.option>
                                    @foreach ($this->suppliers as $supplier)
                                        <flux:select.option wire:key="purchase-supplier-{{ $supplier->id }}"
                                            value="{{ $supplier->id }}">{{ $supplier->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="purchaseForm.supplier_id" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('purchases.purchased_on') }}</flux:label>
                                <flux:input type="date" wire:model="purchaseForm.purchased_on" />
                                <flux:error name="purchaseForm.purchased_on" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('purchases.invoice_ref') }}</flux:label>
                                <flux:input wire:model="purchaseForm.invoice_ref" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('purchases.due_on') }}</flux:label>
                                <flux:input type="date" wire:model="purchaseForm.due_on" />
                                <flux:error name="purchaseForm.due_on" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('purchases.paid_now') }}</flux:label>
                                <flux:input type="number" min="0" step="0.01"
                                    wire:model.live="purchaseForm.paid_now" />
                                <flux:error name="purchaseForm.paid_now" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('purchases.notes') }}</flux:label>
                                <flux:textarea wire:model="purchaseForm.notes" rows="2" />
                            </flux:field>
                        </div>

                        <div class="space-y-3">
                            @foreach ($purchaseForm->lines as $index => $line)
                                <div class="grid grid-cols-12 gap-3 items-end"
                                    wire:key="purchase-line-{{ $index }}">
                                    <flux:field class="col-span-5">
                                        <flux:label>{{ __('purchases.product') }}</flux:label>
                                        <flux:select wire:model="purchaseForm.lines.{{ $index }}.product_id">
                                            <flux:select.option value="">{{ __('purchases.select_product') }}
                                            </flux:select.option>
                                            @foreach ($this->products as $product)
                                                <flux:select.option wire:key="purchase-product-{{ $product->id }}"
                                                    value="{{ $product->id }}">{{ $product->name }}
                                                </flux:select.option>
                                            @endforeach
                                        </flux:select>
                                        <flux:error name="purchaseForm.lines.{{ $index }}.product_id" />
                                    </flux:field>
                                    <flux:field class="col-span-3">
                                        <flux:label>{{ __('purchases.quantity') }}</flux:label>
                                        <flux:input type="number" min="0.001" step="0.001"
                                            wire:model.live="purchaseForm.lines.{{ $index }}.quantity" />
                                        <flux:error name="purchaseForm.lines.{{ $index }}.quantity" />
                                    </flux:field>
                                    <flux:field class="col-span-3">
                                        <flux:label>{{ __('purchases.line_cost') }} (€)</flux:label>
                                        <flux:input type="number" min="0" step="0.01"
                                            wire:model.live="purchaseForm.lines.{{ $index }}.line_cost" />
                                        <flux:error name="purchaseForm.lines.{{ $index }}.line_cost" />
                                    </flux:field>
                                    <flux:button class="col-span-1" icon="trash" variant="ghost" color="red"
                                        wire:click="removeLine({{ $index }})" />
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between">
                                <flux:button icon="plus" wire:click="addLine">{{ __('purchases.add_line') }}
                                </flux:button>
                                <flux:text>{{ __('purchases.total_cost') }}: <span
                                        class="font-mono font-semibold">€{{ $this->totalCost() }}</span></flux:text>
                            </div>
                        </div>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="savePurchase">
                                {{ __('purchases.record_purchase') }}</flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showPaymentModal" name="supplier-payment-form" variant="bare" class="max-w-md">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft"
                    class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>{{ __('purchases.record_supplier_payment') }}</flux:card.heading>
                    </flux:card.header>
                    <flux:card.body class="space-y-4">
                        <flux:field>
                            <flux:label>{{ __('purchases.paid_now') }}</flux:label>
                            <flux:input type="number" min="0.01" step="0.01"
                                wire:model="paymentForm.amount" />
                            <flux:error name="paymentForm.amount" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('purchases.paid_on') }}</flux:label>
                            <flux:input type="date" wire:model="paymentForm.paid_on" />
                            <flux:error name="paymentForm.paid_on" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('purchases.notes') }}</flux:label>
                            <flux:textarea wire:model="paymentForm.note" rows="2" />
                        </flux:field>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="saveSupplierPayment">
                                {{ __('purchases.record_supplier_payment') }}</flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showPurchaseDetailModal" name="purchase-detail" variant="bare" class="md:w-2xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                @if ($detail = $this->purchaseDetail)
                    <flux:card body="inset" variant="soft">
                        <flux:card.header>
                            <flux:card.heading>{{ __('purchases.purchase_details') }}</flux:card.heading>
                            <flux:card.actions>
                                <flux:modal.close>
                                    <flux:button icon="x-mark" variant="ghost"></flux:button>
                                </flux:modal.close>
                            </flux:card.actions>
                        </flux:card.header>
                        <flux:card.body class="space-y-6">
                            <div class="grid grid-cols-2 gap-4">
                                <flux:text>{{ $detail->supplier->name }}</flux:text>
                                <flux:text class="font-mono text-end">€{{ $detail->total_cost }}</flux:text>
                                <flux:text variant="muted">{{ $detail->purchased_on->format('d M Y') }}</flux:text>
                                <flux:text variant="muted" class="text-end">{{ $detail->invoice_ref ?: '—' }}
                                </flux:text>
                            </div>

                            <div>
                                <flux:heading size="sm">{{ __('purchases.items') }}</flux:heading>
                                @foreach ($detail->items as $item)
                                    <div wire:key="purchase-item-{{ $item->id }}"
                                        class="flex justify-between py-2 border-b border-zinc-100 dark:border-zinc-800">
                                        <flux:text>{{ $item->product->name }} × {{ $item->quantity }}</flux:text>
                                        <flux:text class="font-mono">€{{ $item->line_cost }}</flux:text>
                                    </div>
                                @endforeach
                            </div>

                            <div>
                                <flux:heading size="sm">{{ __('purchases.payment_history') }}</flux:heading>
                                @forelse ($detail->payments as $payment)
                                    <div wire:key="supplier-payment-{{ $payment->id }}"
                                        class="flex justify-between py-2 border-b border-zinc-100 dark:border-zinc-800">
                                        <flux:text>{{ $payment->paid_on->format('d M Y') }}</flux:text>
                                        <flux:text class="font-mono">€{{ $payment->amount }}</flux:text>
                                    </div>
                                @empty
                                    <flux:text variant="muted">{{ __('purchases.no_payments') }}</flux:text>
                                @endforelse
                            </div>
                        </flux:card.body>
                    </flux:card>
                @endif
            </div>
        </div>
    </flux:modal>
</div>
</div>
