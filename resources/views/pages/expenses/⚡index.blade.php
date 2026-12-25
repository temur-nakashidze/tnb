<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public array $expenses = [];
    public array $categories = [];
    public array $suppliers = [];
    public string $expenseTotal = '0';
    public bool $showExpenseModal = false;
    public bool $showCategoryModal = false;
    public array $expenseForm = [
        'expense_category_id' => null,
        'description' => '',
        'amount' => '',
        'currency' => 'EUR',
        'incurred_on' => '',
        'payee' => '',
        'supplier_id' => null,
        'note' => '',
    ];
    public array $categoryForm = [
        'name' => '',
        'position' => 0,
        'is_active' => true,
    ];

    public function mount(): void
    {
        $this->categories = ExpenseCategory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get()->all();
        $this->suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get()->all();
        $this->expenses = Expense::query()->with(['expenseCategory', 'supplier'])->latest('incurred_on')->get()->all();
        $this->calculateExpenseTotal();

        $today = now()->format('Y-m-d');
        $this->expenseForm['incurred_on'] = $today;
        $this->expenseForm['currency'] = 'EUR';
    }

    public function calculateExpenseTotal(): void
    {
        $total = '0';
        foreach ($this->expenses as $expense) {
            $total = bcadd($total, (string) $expense->amount, 2);
        }
        $this->expenseTotal = rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    public function openExpenseModal(): void
    {
        $this->resetValidation();
        $this->expenseForm = [
            'expense_category_id' => null,
            'description' => '',
            'amount' => '',
            'currency' => 'EUR',
            'incurred_on' => now()->format('Y-m-d'),
            'payee' => '',
            'supplier_id' => null,
            'note' => '',
        ];
        $this->showExpenseModal = true;
    }

    public function saveExpense(): void
    {
        $this->validate([
            'expenseForm.expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'expenseForm.description' => ['required', 'string', 'max:255'],
            'expenseForm.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'expenseForm.currency' => ['required', 'string', 'size:3'],
            'expenseForm.incurred_on' => ['required', 'date'],
            'expenseForm.payee' => ['nullable', 'string', 'max:255'],
            'expenseForm.supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'expenseForm.note' => ['nullable', 'string'],
        ]);

        app(\App\Actions\Expenses\RecordExpense::class)->handle([
            'expense_category_id' => $this->expenseForm['expense_category_id'],
            'description' => $this->expenseForm['description'],
            'amount' => $this->expenseForm['amount'],
            'currency' => $this->expenseForm['currency'],
            'incurred_on' => $this->expenseForm['incurred_on'],
            'payee' => $this->expenseForm['payee'] ?: null,
            'supplier_id' => $this->expenseForm['supplier_id'],
            'note' => $this->expenseForm['note'] ?: null,
            'request_key' => (string) Str::uuid(),
        ]);

        $this->showExpenseModal = false;
        $this->expenses = Expense::query()->with(['expenseCategory', 'supplier'])->latest('incurred_on')->get()->all();
        $this->calculateExpenseTotal();
        $this->dispatch('notify', message: __('expenses.expense_recorded'));
    }

    public function openCategoryModal(): void
    {
        $this->resetValidation();
        $this->categoryForm = [
            'name' => '',
            'position' => 0,
            'is_active' => true,
        ];
        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryForm.name' => ['required', 'string', 'max:255', 'unique:expense_categories,name'],
            'categoryForm.position' => ['required', 'integer', 'min:0'],
            'categoryForm.is_active' => ['required', 'boolean'],
        ]);

        ExpenseCategory::create([
            'name' => $this->categoryForm['name'],
            'position' => (int) $this->categoryForm['position'],
            'is_active' => (bool) $this->categoryForm['is_active'],
        ]);

        $this->showCategoryModal = false;
        $this->categories = ExpenseCategory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get()->all();
        $this->dispatch('notify', message: $category->is_active ? __('expenses.category_activated') : __('expenses.category_deactivated'));
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('expenses.title') }}">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <flux:button variant="ghost" wire:click="openCategoryModal">
                    {{ __('expenses.add_category') }}
                </flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openExpenseModal">
                    {{ __('expenses.record_expense') }}
                </flux:button>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <x-info-card value="{{ count($expenses) }}">
            <x-slot:title><flux:text>{{ __('expenses.new_expense') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card value="€{{ $expenseTotal }}">
            <x-slot:title><flux:text>{{ __('expenses.total_expenses') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card value="{{ count($categories) }}">
            <x-slot:title><flux:text>{{ __('expenses.expense_categories') }}</flux:text></x-slot:title>
        </x-info-card>
    </div>

    <div class="space-y-4">
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('expenses.incurred_on') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.category') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.description') }}</flux:table.column>
                    <flux:table.column>{{ __('expenses.payee') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('expenses.amount') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('expenses.supplier') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($expenses as $expense)
                        <flux:table.row wire:key="expense-{{ $expense->id }}">
                            <flux:table.cell class="py-4 font-mono">{{ $expense->incurred_on->format('d M Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" variant="outline">{{ $expense->expenseCategory->name }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell variant="strong">{{ $expense->description }}</flux:table.cell>
                            <flux:table.cell>{{ $expense->payee ?: '—' }}</flux:table.cell>
                            <flux:table.cell align="end" class="font-mono">€{{ $expense->amount }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $expense->supplier?->name ?: '—' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('expenses.no_expenses') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showExpenseModal" name="expense-form" variant="bare" class="md:w-xl">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('expenses.record_expense') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:label>{{ __('expenses.category') }}</flux:label>
                        <flux:select wire:model="expenseForm.expense_category_id" required>
                            <flux:select.option value="">{{ __('expenses.select_category') }}</flux:select.option>
                            @foreach ($categories as $category)
                                <flux:select.option wire:key="expense-category-{{ $category->id }}" value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="expenseForm.expense_category_id" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('expenses.incurred_on') }}</flux:label>
                        <flux:input type="date" wire:model="expenseForm.incurred_on" required />
                        <flux:error name="expenseForm.incurred_on" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('expenses.description') }}</flux:label>
                        <flux:input wire:model="expenseForm.description" required />
                        <flux:error name="expenseForm.description" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('expenses.amount') }} (€)</flux:label>
                        <flux:input type="number" min="0" step="0.01" wire:model="expenseForm.amount" required />
                        <flux:error name="expenseForm.amount" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('expenses.payee') }}</flux:label>
                        <flux:input wire:model="expenseForm.payee" />
                        <flux:error name="expenseForm.payee" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('expenses.supplier') }}</flux:label>
                        <flux:select wire:model="expenseForm.supplier_id">
                            <flux:select.option value="">{{ __('expenses.select_supplier') }}</flux:select.option>
                            @foreach ($suppliers as $supplier)
                                <flux:select.option wire:key="expense-supplier-{{ $supplier->id }}" value="{{ $supplier->id }}">{{ $supplier->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="expenseForm.supplier_id" />
                    </flux:field>
                    <flux:field class="col-span-2">
                        <flux:label>{{ __('expenses.note') }}</flux:label>
                        <flux:textarea wire:model="expenseForm.note" rows="2" />
                        <flux:error name="expenseForm.note" />
                    </flux:field>
                </div>
            </flux:card.body>
            <flux:card.footer>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button>{{ __('common.cancel') }}</flux:button></flux:modal.close>
                    <flux:button variant="primary" wire:click="saveExpense">{{ __('expenses.record_expense') }}</flux:button>
                </div>
            </flux:card.footer>
        </flux:card>
    </flux:modal>

    <flux:modal wire:model="showCategoryModal" name="expense-category-form" variant="bare" class="max-w-md">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ __('expenses.add_category') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('expenses.name') }}</flux:label>
                    <flux:input wire:model="categoryForm.name" required />
                    <flux:error name="categoryForm.name" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('purchases.position') }}</flux:label>
                    <flux:input type="number" min="0" wire:model="categoryForm.position" required />
                    <flux:error name="categoryForm.position" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('purchases.status') }}</flux:label>
                    <flux:toggle wire:model="categoryForm.is_active" />
                    <flux:error name="categoryForm.is_active" />
                </flux:field>
            </flux:card.body>
            <flux:card.footer>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button>{{ __('common.cancel') }}</flux:button></flux:modal.close>
                    <flux:button variant="primary" wire:click="saveCategory">{{ __('expenses.add_category') }}</flux:button>
                </div>
            </flux:card.footer>
        </flux:card>
    </flux:modal>
</div>
