<?php

namespace App\Models;

use Database\Factories\ExpenseCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function newFactory(): ExpenseCategoryFactory
    {
        return ExpenseCategoryFactory::new();
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->latest('incurred_on');
    }

    public static function rules(?int $ignoreId = null): array
    {
        $uniqueName = 'unique:expense_categories,name';
        if ($ignoreId) {
            $uniqueName .= ','.$ignoreId;
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'position' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
