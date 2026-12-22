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

        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException("Invalid database value for [{$key}].");
        }

        $currencyCode = $attributes[$this->currencyAttribute] ?? Currency::Eur->value;

        if (! is_string($currencyCode)) {
            $currencyCode = Currency::Eur->value;
        }

        $currency = Currency::tryFrom(strtoupper(trim($currencyCode)));

        if ($currency === null) {
            throw new InvalidArgumentException("Unsupported currency [{$currencyCode}].");
        }

        $rawAmount = is_float($value)
            ? number_format($value, $currency->decimals(), '.', '')
            : $value;

        return Money::of($rawAmount, $currency);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        if ($value instanceof Money) {
            return [
                $key => $value->amount(),
                $this->currencyAttribute => $value->currency->value,
            ];
        }

        $currencyCode = $attributes[$this->currencyAttribute] ?? Currency::Eur->value;

        if (! is_string($currencyCode)) {
            $currencyCode = Currency::Eur->value;
        }

        $money = Money::fromCurrencyCode($value, $currencyCode);

        return [
            $key => $money->amount(),
            $this->currencyAttribute => $money->currency->value,
        ];
    }
}
