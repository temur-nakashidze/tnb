<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\AppointmentServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppointmentService extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'service_id',
        'name_snapshot',
        'list_price_snapshot',
        'currency',
        'agreed_price',
        'duration_min_snapshot',
        'position',
        'completed_at',
        'completion_note',
    ];

    protected function casts(): array
    {
        return [
            'list_price_snapshot' => MoneyCast::class,
            'agreed_price' => MoneyCast::class,
            'duration_min_snapshot' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): AppointmentServiceFactory
    {
        return AppointmentServiceFactory::new();
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(AppointmentServiceMaterial::class);
    }
}
