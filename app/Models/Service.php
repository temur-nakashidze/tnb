<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'service_category_id',
        'name',
        'description',
        'default_price',
        'currency',
        'default_duration_min',
        'is_active',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'default_price' => MoneyCast::class,
            'default_duration_min' => 'integer',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ServiceFactory
    {
        return ServiceFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ServiceMaterial::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        return [
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'default_duration_min' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
        ];
    }
}
