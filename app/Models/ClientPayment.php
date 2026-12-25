<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ClientPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'amount',
        'currency',
        'received_at',
        'note',
        'reverses_id',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'received_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ClientPaymentFactory
    {
        return ClientPaymentFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ClientPaymentAllocation::class);
    }

    public static function rules(?int $ignoreId = null): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'received_at' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'reverses_id' => ['nullable', 'integer', 'exists:client_payments,id'],
            'request_key' => ['required', 'string', 'max:100', 'unique:client_payments,request_key'],
        ];
    }
}
