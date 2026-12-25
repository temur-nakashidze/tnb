<?php

namespace App\Models;

use Database\Factories\AppointmentServiceMaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentServiceMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_service_id',
        'product_id',
        'planned_quantity',
        'unit_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'planned_quantity' => 'decimal:3',
        ];
    }

    protected static function newFactory(): AppointmentServiceMaterialFactory
    {
        return AppointmentServiceMaterialFactory::new();
    }

    public function appointmentService(): BelongsTo
    {
        return $this->belongsTo(AppointmentService::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
