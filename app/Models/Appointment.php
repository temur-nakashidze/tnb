<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Zap\Models\Concerns\HasSchedules;

class Appointment extends Model
{
    use HasFactory, HasSchedules, SoftDeletes;

    protected $fillable = [
        'client_id',
        'starts_at',
        'ends_at',
        'status',
        'final_charge',
        'currency',
        'notes',
        'cancelled_at',
        'cancellation_reason',
        'deleted_at',
    ];

    public function allocations(): HasMany
    {
        return $this->hasMany(ClientPaymentAllocation::class);
    }

    public function creditMovements(): HasMany
    {
        return $this->hasMany(ClientCreditMovement::class);
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'final_charge' => MoneyCast::class,
            'cancelled_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function newFactory(): AppointmentFactory
    {
        return AppointmentFactory::new();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(AppointmentService::class)->orderBy('position');
    }

    public static function rules(?int $ignoreId = null): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', 'string', 'in:scheduled,completed,cancelled,no_show'],
            'final_charge' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
