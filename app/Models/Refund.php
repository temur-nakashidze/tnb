<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\RefundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'source',
        'client_payment_allocation_id',
        'amount',
        'currency',
        'reason',
        'refunded_at',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'refunded_at' => 'datetime',
        ];
    }

    protected static function newFactory(): RefundFactory
    {
        return RefundFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function clientPaymentAllocation(): BelongsTo
    {
        return $this->belongsTo(ClientPaymentAllocation::class);
    }
}
