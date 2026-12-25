<?php

namespace App\Models;

use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo as ReversesRelation;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property string $quantity
 * @property string $unit
 * @property string $type
 * @property Carbon $occurred_at
 * @property int|null $purchase_item_id
 * @property string $reason
 * @property string|null $note
 * @property int|null $reverses_id
 * @property string|null $request_key
 */
class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'quantity',
        'unit',
        'type',
        'occurred_at',
        'purchase_item_id',
        'reason',
        'note',
        'reverses_id',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function newFactory(): StockMovementFactory
    {
        return StockMovementFactory::new();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reverses(): ReversesRelation
    {
        return $this->belongsTo(StockMovement::class, 'reverses_id');
    }

    public function costAllocations(): HasMany
    {
        return $this->hasMany(StockCostAllocation::class);
    }
}
