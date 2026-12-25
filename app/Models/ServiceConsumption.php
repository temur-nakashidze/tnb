<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Database\Factories\ServiceConsumptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceConsumption extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_service_id',
        'product_id',
        'quantity',
        'unit',
        'stock_movement_id',
        'cost_total',
        'cost_incomplete',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'cost_total' => MoneyCast::class.':none',
            'cost_incomplete' => 'boolean',
        ];
    }

    protected static function newFactory(): ServiceConsumptionFactory
    {
        return ServiceConsumptionFactory::new();
    }

    public function appointmentService(): BelongsTo
    {
        return $this->belongsTo(AppointmentService::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockMovement(): HasOne
    {
        return $this->hasOne(StockMovement::class, 'id', 'stock_movement_id');
    }
}
