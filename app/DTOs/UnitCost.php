<?php

namespace App\DTOs;

use InvalidArgumentException;
use Stringable;

final readonly class UnitCost implements Stringable
{
    private function __construct(private int $micros) {}

    public static function of(string|int|self $amount): self
    {
        if ($amount instanceof self) {
            return $amount;
        }

        $normalized = trim((string) $amount);
        if (! preg_match('/^\+?\d+(?:\.\d+)?$/', $normalized)) {
            throw new InvalidArgumentException("Invalid unit cost [{$normalized}].");
        }

        [$whole, $fraction] = array_pad(explode('.', ltrim($normalized, '+'), 2), 2, '');
        $fraction = str_pad($fraction, 7, '0');
        $micros = (int) ($whole.substr($fraction, 0, 6));

        if ((int) $fraction[6] >= 5) {
            $micros++;
        }

        return new self($micros);
    }

    public static function fromMicros(int $micros): self
    {
        return new self($micros);
    }

    public function micros(): int
    {
        return $this->micros;
    }

    public function amount(): string
    {
        $digits = str_pad((string) $this->micros, 7, '0', STR_PAD_LEFT);

        return substr($digits, 0, -6).'.'.substr($digits, -6);
    }

    public function __toString(): string
    {
        return $this->amount();
    }
}
