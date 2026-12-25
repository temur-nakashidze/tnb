<?php

namespace App\Models;

use Database\Factories\ServiceMaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'product_id',
        'default_quantity',
    ];

    protected function casts(): array
    {
        return [
            'default_quantity' => 'decimal:3',
        ];
    }

    protected static function newFactory(): ServiceMaterialFactory
    {
        return ServiceMaterialFactory::new();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
