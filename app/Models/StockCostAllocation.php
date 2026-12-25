<?php

namespace App\Models;

use App\Casts\UnitCostCast;
use Database\Factories\StockCostAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCostAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_consumption_id',
        'stock_movement_id',
        'stock_cost_layer_id',
        'quantity',
        'unit_cost',
        'currency',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => UnitCostCast::class,
        ];
    }

    protected static function newFactory(): StockCostAllocationFactory
    {
        return StockCostAllocationFactory::new();
    }

    public function costLayer(): BelongsTo
    {
        return $this->belongsTo(StockCostLayer::class, 'stock_cost_layer_id');
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }
}
