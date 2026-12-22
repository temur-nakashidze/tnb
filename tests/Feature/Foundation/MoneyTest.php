<?php

use App\Casts\MoneyCast;
use App\DTOs\Money;
use App\Enums\Currency;
use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;

test('money rounds half away from zero without float drift', function (string $input, string $expected) {
    expect(Money::of($input)->amount())->toBe($expected);
})->with([
    ['10', '10.00'],
    ['10.004', '10.00'],
    ['10.005', '10.01'],
    ['10.015', '10.02'],
    ['-10.004', '-10.00'],
    ['-10.005', '-10.01'],
    ['-0.001', '0.00'],
    ['+12.5', '12.50'],
]);

test('money rejects invalid strings and unsupported currencies', function () {
    expect(fn () => Money::of(''))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Money::of('10,50'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Money::of('1e5'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Money::fromCurrencyCode('10.00', 'USD'))->toThrow(InvalidArgumentException::class);
});

test('money supports decimal-safe addition, subtraction, multiplication, and comparisons', function () {
    $sum = Money::of('0.10')->add(Money::of('0.20'));
    $largeSum = Money::of('99999999.99')->add(Money::of('0.01'));
    $diff = Money::of('100.00')->subtract(Money::of('33.35'));
    $multiplied = Money::of('19.99')->multiply('1.5');

    expect($sum->amount())->toBe('0.30')
        ->and($largeSum->amount())->toBe('100000000.00')
        ->and($diff->amount())->toBe('66.65')
        ->and($multiplied->amount())->toBe('29.99')
        ->and(Money::zero()->isZero())->toBeTrue()
        ->and($diff->isPositive())->toBeTrue()
        ->and($diff->negate()->isNegative())->toBeTrue()
        ->and($diff->negate()->abs()->equals($diff))->toBeTrue()
        ->and(Money::of('10.00')->compareTo(Money::of('10.00')))->toBe(0)
        ->and(Money::of('10.01')->compareTo(Money::of('10.00')))->toBe(1)
        ->and(Money::of('9.99')->compareTo(Money::of('10.00')))->toBe(-1);
});

test('money formats for en and ka locales', function () {
    $positive = Money::of('1234.56');
    $negative = Money::of('-12.50');
    $zero = Money::zero();

    expect($positive->format(Locale::English))->toBe('€1,234.56')
        ->and($negative->format(Locale::English))->toBe('-€12.50')
        ->and($zero->format(Locale::English))->toBe('€0.00')
        ->and($positive->format(Locale::Georgian))->toBe('1 234,56 €')
        ->and($negative->format(Locale::Georgian))->toBe('-12,50 €')
        ->and($zero->format(Locale::Georgian))->toBe('0,00 €');
});

test('money cast hydrates and serializes amount and currency columns', function () {
    $model = new class extends Model
    {
        protected $guarded = [];

        protected function casts(): array
        {
            return [
                'amount' => MoneyCast::class.':currency',
            ];
        }
    };

    $model->amount = Money::of('125.50', Currency::Eur);

    expect($model->getAttributes()['amount'])->toBe('125.50')
        ->and($model->getAttributes()['currency'])->toBe('EUR')
        ->and($model->amount)->toBeInstanceOf(Money::class)
        ->and($model->amount->equals(Money::of('125.50')))->toBeTrue();

    $model->setRawAttributes(['amount' => 42.5, 'currency' => 'EUR']);

    expect($model->amount)->toBeInstanceOf(Money::class)
        ->and($model->amount->amount())->toBe('42.50');

    $model->amount = null;

    expect($model->amount)->toBeNull();
});
