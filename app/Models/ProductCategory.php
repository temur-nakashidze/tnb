<?php

namespace App\Models;

use Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function newFactory(): ProductCategoryFactory
    {
        return ProductCategoryFactory::new();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        $uniqueName = 'unique:product_categories,name';
        if ($ignoreId) {
            $uniqueName .= ','.$ignoreId;
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
