<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_category_id',
        'description',
        'amount',
        'currency',
        'incurred_on',
        'payee',
        'supplier_id',
        'note',
        'attachment_path',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'incurred_on' => 'date',
        ];
    }

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        $uniqueRequestKey = 'unique:expenses,request_key';
        if ($ignoreId) {
            $uniqueRequestKey .= ','.$ignoreId;
        }

        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'incurred_on' => ['required', 'date'],
            'payee' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'note' => ['nullable', 'string'],
            'attachment_path' => ['nullable', 'string', 'max:500'],
            'request_key' => ['required', 'string', 'max:100', $uniqueRequestKey],
        ];
    }
}
