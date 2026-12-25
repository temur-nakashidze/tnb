<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_category_id',
        'name',
        'description',
        'unit',
        'custom_unit',
        'min_stock',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:3',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function serviceMaterials(): HasMany
    {
        return $this->hasMany(ServiceMaterial::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        return [
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'in:pcs,ml,g,U,box,vial,custom'],
            'custom_unit' => ['required_if:unit,custom', 'nullable', 'string', 'max:50'],
            'min_stock' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
