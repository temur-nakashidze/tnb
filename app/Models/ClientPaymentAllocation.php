<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ClientPaymentAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientPaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_payment_id',
        'appointment_id',
        'kind',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class.':none',
        ];
    }

    protected static function newFactory(): ClientPaymentAllocationFactory
    {
        return ClientPaymentAllocationFactory::new();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ClientPayment::class, 'client_payment_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'client_payment_allocation_id');
    }
}
