<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\SupplierPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id', 'purchase_id', 'amount', 'currency',
        'paid_on', 'note', 'reverses_id', 'request_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'paid_on' => 'date',
        ];
    }

    protected static function newFactory(): SupplierPaymentFactory
    {
        return SupplierPaymentFactory::new();
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
