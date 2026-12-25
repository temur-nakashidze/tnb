<?php

namespace App\Casts;

use App\DTOs\UnitCost;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * @implements CastsAttributes<UnitCost, UnitCost|string|int>
 */
class UnitCostCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): UnitCost
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException("Invalid integer unit cost for [{$key}].");
        }

        return UnitCost::fromMicros((int) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (! is_string($value) && ! is_int($value) && ! $value instanceof UnitCost) {
            throw new InvalidArgumentException("Invalid unit cost for [{$key}].");
        }

        return [$key => UnitCost::of($value)->micros()];
    }
}
