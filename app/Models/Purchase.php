<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id', 'purchased_on', 'invoice_ref', 'due_on',
        'total_cost', 'currency', 'notes', 'request_key',
    ];

    protected function casts(): array
    {
        return [
            'purchased_on' => 'date',
            'due_on' => 'date',
            'total_cost' => MoneyCast::class,
        ];
    }

    protected static function newFactory(): PurchaseFactory
    {
        return PurchaseFactory::new();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
