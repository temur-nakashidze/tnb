<?php

use App\Enums\Currency;
use App\Enums\Locale;
use App\Models\Setting;
use App\Support\LocalTime;

test('settings store and retrieve json values with defaults', function () {
    expect(Setting::getValue('missing', 'fallback'))->toBe('fallback');

    Setting::setValue('clinic_name', 'TNB Clinic');
    Setting::setValue('defaults', ['duration' => 45, 'active' => true]);
    Setting::setValue('clinic_name', 'TNB Aesthetics');

    expect(Setting::getValue('clinic_name'))->toBe('TNB Aesthetics')
        ->and(Setting::getValue('defaults'))->toBe(['duration' => 45, 'active' => true])
        ->and(Setting::query()->count())->toBe(2);
});

test('timezone and currency settings default safely and validate stored values', function () {
    expect(Setting::timezone())->toBe('Asia/Tbilisi')
        ->and(Setting::currency())->toBe(Currency::Eur);

    Setting::setValue(Setting::KEY_TIMEZONE, 'Europe/Berlin');
    expect(Setting::timezone())->toBe('Europe/Berlin');

    Setting::setValue(Setting::KEY_TIMEZONE, 'Invalid/Zone');
    expect(Setting::timezone())->toBe('Asia/Tbilisi');

    Setting::setValue(Setting::KEY_CURRENCY, 'XXX');
    expect(Setting::currency())->toBe(Currency::Eur);
});

test('local time converts between local timezone and utc accurately', function () {
    $utcFromTbilisi = LocalTime::toUtc('2026-06-15 14:30:00', 'Asia/Tbilisi');
    $localInTbilisi = LocalTime::toLocal($utcFromTbilisi, 'Asia/Tbilisi');

    expect($utcFromTbilisi->timezoneName)->toBe('UTC')
        ->and($utcFromTbilisi->format('Y-m-d H:i'))->toBe('2026-06-15 10:30')
        ->and($localInTbilisi->timezoneName)->toBe('Asia/Tbilisi')
        ->and($localInTbilisi->format('Y-m-d H:i'))->toBe('2026-06-15 14:30');

    // DST check for Europe/Berlin (winter +01:00 vs summer +02:00)
    $utcWinter = LocalTime::toUtc('2026-01-15 10:00:00', 'Europe/Berlin');
    $utcSummer = LocalTime::toUtc('2026-07-15 10:00:00', 'Europe/Berlin');

    expect($utcWinter->format('Y-m-d H:i'))->toBe('2026-01-15 09:00')
        ->and($utcSummer->format('Y-m-d H:i'))->toBe('2026-07-15 08:00');
});

test('local time formats dates in en and ka using configured timezone', function () {
    Setting::setValue(Setting::KEY_TIMEZONE, 'Asia/Tbilisi');

    $utc = '2026-12-22 20:30:00'; // 2026-12-23 00:30 in Asia/Tbilisi (+04:00)

    expect(LocalTime::formatTime($utc))->toBe('00:30')
        ->and(LocalTime::formatDate($utc, Locale::English))->toBe('23 Dec 2026')
        ->and(LocalTime::formatDateTime($utc, Locale::English))->toBe('23 Dec 2026, 00:30')
        ->and(LocalTime::formatDateTime($utc, Locale::Georgian))->toContain('23')
        ->and(LocalTime::formatDateTime($utc, Locale::Georgian))->toContain('2026, 00:30');
});
