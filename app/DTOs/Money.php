<?php

namespace App\DTOs;

use App\Enums\Currency;
use App\Enums\Locale;
use InvalidArgumentException;
use Stringable;

final readonly class Money implements Stringable
{
    private const INTERMEDIATE_SCALE = 8;

    /** @var numeric-string */
    private string $amount;

    /**
     * @param  numeric-string  $amount
     */
    private function __construct(
        string $amount,
        public Currency $currency,
    ) {
        $this->amount = self::roundHalfAwayFromZero($amount, $this->currency->decimals());
    }

    public static function of(string|int|self $amount, Currency $currency = Currency::Eur): self
    {
        if ($amount instanceof self) {
            if (strcmp($amount->currency->value, $currency->value) !== 0) {
                throw new InvalidArgumentException("Cannot convert {$amount->currency->value} to {$currency->value}.");
            }

            return $amount;
        }

        return new self(self::normalizeDecimal($amount, 'monetary amount'), $currency);
    }

    public static function fromCurrencyCode(string|int $amount, string $currencyCode): self
    {
        $currency = Currency::tryFrom(strtoupper(trim($currencyCode)));

        if ($currency === null) {
            throw new InvalidArgumentException("Unsupported currency [{$currencyCode}].");
        }

        return self::of($amount, $currency);
    }

    public static function zero(Currency $currency = Currency::Eur): self
    {
        return new self('0', $currency);
    }

    /**
     * @return numeric-string
     */
    public function amount(): string
    {
        return $this->amount;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        $sum = bcadd($this->amount, $other->amount, self::INTERMEDIATE_SCALE);

        return new self($sum, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        $difference = bcsub($this->amount, $other->amount, self::INTERMEDIATE_SCALE);

        return new self($difference, $this->currency);
    }

    public function multiply(string|int $factor): self
    {
        $normalized = self::normalizeDecimal($factor, 'multiplier');
        $product = bcmul($this->amount, $normalized, self::INTERMEDIATE_SCALE);

        return new self($product, $this->currency);
    }

    public function negate(): self
    {
        if ($this->isZero()) {
            return $this;
        }

        $negated = str_starts_with($this->amount, '-')
            ? substr($this->amount, 1)
            : '-'.$this->amount;

        return new self(self::normalizeDecimal($negated, 'monetary amount'), $this->currency);
    }

    public function abs(): self
    {
        return $this->isNegative() ? $this->negate() : $this;
    }

    public function compareTo(self $other): int
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, $this->currency->decimals());
    }

    public function equals(self $other): bool
    {
        return strcmp($this->currency->value, $other->currency->value) === 0
            && $this->compareTo($other) === 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->amount, '0', $this->currency->decimals()) === 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', $this->currency->decimals()) === 1;
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', $this->currency->decimals()) === -1;
    }

    public function format(?Locale $locale = null): string
    {
        $resolvedLocale = $locale ?? Locale::tryFrom(app()->getLocale()) ?? Locale::English;
        $isNegative = $this->isNegative();
        $unsigned = ltrim($this->amount, '-');

        [$integerPart, $fractionPart] = array_pad(explode('.', $unsigned, 2), 2, '');
        $fractionPart = str_pad($fractionPart, $this->currency->decimals(), '0');

        $decimalSeparator = $resolvedLocale === Locale::Georgian ? ',' : '.';
        $thousandsSeparator = $resolvedLocale === Locale::Georgian ? ' ' : ',';

        $groupedInteger = self::groupDigits($integerPart, $thousandsSeparator);
        $formattedNumber = $this->currency->decimals() > 0
            ? "{$groupedInteger}{$decimalSeparator}{$fractionPart}"
            : $groupedInteger;

        $sign = $isNegative ? '-' : '';
        $symbol = $this->currency->symbol();

        return $resolvedLocale === Locale::Georgian
            ? "{$sign}{$formattedNumber} {$symbol}"
            : "{$sign}{$symbol}{$formattedNumber}";
    }

    /**
     * @return array{amount: numeric-string, currency: string}
     */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency->value,
        ];
    }

    public function __toString(): string
    {
        return "{$this->amount} {$this->currency->value}";
    }

    private function assertSameCurrency(self $other): void
    {
        if (strcmp($this->currency->value, $other->currency->value) !== 0) {
            throw new InvalidArgumentException("Currency mismatch: {$this->currency->value} vs {$other->currency->value}.");
        }
    }

    /**
     * @return numeric-string
     */
    private static function normalizeDecimal(string|int $value, string $label): string
    {
        $normalized = is_int($value) ? (string) $value : trim($value);

        if (! preg_match('/^[+-]?\d+(\.\d+)?$/', $normalized)) {
            throw new InvalidArgumentException("Invalid {$label} [{$normalized}].");
        }

        $normalized = ltrim($normalized, '+');

        if (! is_numeric($normalized)) {
            throw new InvalidArgumentException("Invalid {$label} [{$normalized}].");
        }

        return $normalized;
    }

    /**
     * @param  numeric-string  $value
     * @return numeric-string
     */
    private static function roundHalfAwayFromZero(string $value, int $scale): string
    {
        $isNegative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '-');

        [$integerPart, $fractionPart] = array_pad(explode('.', $unsigned, 2), 2, '');

        $normalized = self::normalizeDecimal(
            $fractionPart === '' ? $integerPart : "{$integerPart}.{$fractionPart}",
            'monetary amount',
        );
        $truncated = bcadd($normalized, '0', $scale);

        $roundingDigit = $fractionPart[$scale] ?? '0';

        if ((int) $roundingDigit >= 5) {
            $increment = self::normalizeDecimal(
                $scale > 0 ? '0.'.str_repeat('0', $scale - 1).'1' : '1',
                'rounding increment',
            );
            $truncated = bcadd($truncated, $increment, $scale);
        }

        if ($isNegative && bccomp($truncated, '0', $scale) !== 0) {
            return self::normalizeDecimal('-'.$truncated, 'monetary amount');
        }

        return $truncated;
    }

    private static function groupDigits(string $digits, string $separator): string
    {
        $digits = ltrim($digits, '0');

        if ($digits === '') {
            return '0';
        }

        $reversed = strrev($digits);
        $chunks = str_split($reversed, 3);

        return strrev(implode($separator, $chunks));
    }
}
