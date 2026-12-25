<?php

namespace App\Casts;

use App\DTOs\Money;
use App\Enums\Currency;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * @implements CastsAttributes<Money|null, Money|string|int|null>
 */
class MoneyCast implements CastsAttributes
{
    public function __construct(
        private readonly string $currencyAttribute = 'currency',
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException("Invalid database value for [{$key}].");
        }

        $currencyCode = $this->currencyAttribute === 'none'
            ? Currency::Eur->value
            : ($attributes[$this->currencyAttribute] ?? Currency::Eur->value);

        if (! is_string($currencyCode)) {
            $currencyCode = Currency::Eur->value;
        }

        $currency = Currency::tryFrom(strtoupper(trim($currencyCode)));

        if ($currency === null) {
            throw new InvalidArgumentException("Unsupported currency [{$currencyCode}].");
        }

        if (! preg_match('/^-?\d+$/', (string) $value)) {
            throw new InvalidArgumentException("Invalid minor-unit database value for [{$key}].");
        }

        return Money::fromMinorUnits((int) $value, $currency);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        if ($value instanceof Money) {
            return [
                $key => $value->minorUnits(),
                ...($this->currencyAttribute === 'none' ? [] : [$this->currencyAttribute => $value->currency->value]),
            ];
        }

        $currencyCode = $this->currencyAttribute === 'none'
            ? Currency::Eur->value
            : ($attributes[$this->currencyAttribute] ?? Currency::Eur->value);

        if (! is_string($currencyCode)) {
            $currencyCode = Currency::Eur->value;
        }

        $money = Money::fromCurrencyCode($value, $currencyCode);

        return [
            $key => $money->minorUnits(),
            ...($this->currencyAttribute === 'none' ? [] : [$this->currencyAttribute => $money->currency->value]),
        ];
    }
}
