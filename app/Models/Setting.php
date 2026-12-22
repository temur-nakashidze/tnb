<?php

namespace App\Models;

use App\Enums\Currency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property mixed $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const DEFAULT_TIMEZONE = 'Asia/Tbilisi';

    public const KEY_TIMEZONE = 'timezone';

    public const KEY_CURRENCY = 'currency';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting !== null ? $setting->value : $default;
    }

    public static function setValue(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }

    public static function timezone(): string
    {
        $timezone = static::getValue(self::KEY_TIMEZONE, self::DEFAULT_TIMEZONE);

        if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
            return $timezone;
        }

        return self::DEFAULT_TIMEZONE;
    }

    public static function currency(): Currency
    {
        $code = static::getValue(self::KEY_CURRENCY, Currency::Eur->value);

        if (is_string($code)) {
            $currency = Currency::tryFrom($code);

            if ($currency !== null && $currency->isActive()) {
                return $currency;
            }
        }

        return Currency::Eur;
    }
}
