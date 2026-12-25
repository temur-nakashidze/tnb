<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ClientCreditMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCreditMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'type',
        'amount',
        'appointment_id',
        'client_payment_id',
        'refund_id',
        'occurred_at',
        'note',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class.':none',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ClientCreditMovementFactory
    {
        return ClientCreditMovementFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ClientPayment::class);
    }
}
