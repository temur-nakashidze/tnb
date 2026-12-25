<?php

namespace App\Models;

use App\Casts\UnitCostCast;
use Database\Factories\StockCostLayerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCostLayer extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'stock_movement_id', 'received_quantity',
        'unit_cost', 'currency', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'received_quantity' => 'decimal:3',
            'unit_cost' => UnitCostCast::class,
            'received_at' => 'datetime',
        ];
    }

    protected static function newFactory(): StockCostLayerFactory
    {
        return StockCostLayerFactory::new();
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockCostAllocation::class);
    }
}
