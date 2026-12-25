<?php

namespace App\DTOs;

use App\Enums\Currency;
use App\Enums\Locale;
use InvalidArgumentException;
use Stringable;

final readonly class Money implements Stringable
{
    private int $minorUnits;

    private function __construct(
        int $minorUnits,
        public Currency $currency,
    ) {
        $this->minorUnits = $minorUnits;
    }

    public static function of(string|int|self $amount, Currency $currency = Currency::Eur): self
    {
        if ($amount instanceof self) {
            if (strcmp($amount->currency->value, $currency->value) !== 0) {
                throw new InvalidArgumentException("Cannot convert {$amount->currency->value} to {$currency->value}.");
            }

            return $amount;
        }

        return new self(self::toMinorUnits(self::normalizeDecimal($amount, 'monetary amount'), $currency->decimals()), $currency);
    }

    public static function fromMinorUnits(int $minorUnits, Currency $currency = Currency::Eur): self
    {
        return new self($minorUnits, $currency);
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
        return new self(0, $currency);
    }

    public function amount(): string
    {
        $sign = $this->minorUnits < 0 ? '-' : '';
        $unsigned = (string) abs($this->minorUnits);
        $digits = str_pad($unsigned, $this->currency->decimals() + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$this->currency->decimals());
        $fraction = substr($digits, -$this->currency->decimals());

        return $this->currency->decimals() > 0 ? "{$sign}{$whole}.{$fraction}" : "{$sign}{$digits}";
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minorUnits + $other->minorUnits, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minorUnits - $other->minorUnits, $this->currency);
    }

    public function multiply(string|int $factor): self
    {
        $normalized = self::normalizeDecimal($factor, 'multiplier');
        $negative = str_starts_with($normalized, '-');
        $unsigned = ltrim($normalized, '-');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $scale = strlen($fraction);
        $factorNumerator = (int) ($whole.$fraction);
        $numerator = $this->minorUnits * ($negative ? -$factorNumerator : $factorNumerator);
        $denominator = 10 ** $scale;
        $quotient = intdiv($numerator, $denominator);
        $remainder = abs($numerator % $denominator);

        if ($remainder * 2 >= $denominator) {
            $quotient += $numerator < 0 ? -1 : 1;
        }

        return new self($quotient, $this->currency);
    }

    public function negate(): self
    {
        if ($this->isZero()) {
            return $this;
        }

        return new self(-$this->minorUnits, $this->currency);
    }

    public function abs(): self
    {
        return $this->isNegative() ? $this->negate() : $this;
    }

    public function compareTo(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->minorUnits <=> $other->minorUnits;
    }

    public function equals(self $other): bool
    {
        return strcmp($this->currency->value, $other->currency->value) === 0
            && $this->compareTo($other) === 0;
    }

    public function isZero(): bool
    {
        return $this->minorUnits === 0;
    }

    public function isPositive(): bool
    {
        return $this->minorUnits > 0;
    }

    public function isNegative(): bool
    {
        return $this->minorUnits < 0;
    }

    public function format(?Locale $locale = null): string
    {
        $resolvedLocale = $locale ?? Locale::tryFrom(app()->getLocale()) ?? Locale::English;
        $isNegative = $this->isNegative();
        $unsigned = ltrim($this->amount(), '-');

        [$integerPart, $fractionPart] = array_pad(explode('.', $unsigned, 2), 2, '');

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
            'amount' => $this->amount(),
            'minor_units' => $this->minorUnits,
            'currency' => $this->currency->value,
        ];
    }

    public function __toString(): string
    {
        return $this->amount();
    }

    public function minorUnits(): int
    {
        return $this->minorUnits;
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

    private static function toMinorUnits(string $value, int $scale): int
    {
        $isNegative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '-');

        [$integerPart, $fractionPart] = array_pad(explode('.', $unsigned, 2), 2, '');
        $fractionPart = str_pad($fractionPart, $scale + 1, '0');
        $minorUnits = (int) ($integerPart.str_pad(substr($fractionPart, 0, $scale), $scale, '0'));

        if ((int) ($fractionPart[$scale] ?? '0') >= 5) {
            $minorUnits++;
        }

        return $isNegative ? -$minorUnits : $minorUnits;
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
