<?php

namespace App\Support;

use App\Enums\Locale;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use DateTimeInterface;

final class LocalTime
{
    public static function timezone(): string
    {
        return Setting::timezone();
    }

    public static function toUtc(DateTimeInterface|string $localDateTime, ?string $timezone = null): CarbonImmutable
    {
        $tz = $timezone ?? self::timezone();

        if ($localDateTime instanceof DateTimeInterface) {
            return CarbonImmutable::instance($localDateTime)->setTimezone('UTC');
        }

        return CarbonImmutable::parse($localDateTime, $tz)->setTimezone('UTC');
    }

    public static function toLocal(DateTimeInterface|string $utcDateTime, ?string $timezone = null): CarbonImmutable
    {
        $tz = $timezone ?? self::timezone();

        if ($utcDateTime instanceof DateTimeInterface) {
            return CarbonImmutable::instance($utcDateTime)->setTimezone($tz);
        }

        return CarbonImmutable::parse($utcDateTime, 'UTC')->setTimezone($tz);
    }

    public static function formatDateTime(
        DateTimeInterface|string $utcDateTime,
        ?Locale $locale = null,
        ?string $timezone = null,
    ): string {
        $resolvedLocale = $locale ?? Locale::tryFrom(app()->getLocale()) ?? Locale::English;

        return self::toLocal($utcDateTime, $timezone)
            ->settings(['locale' => $resolvedLocale->value])
            ->translatedFormat('j M Y, H:i');
    }

    public static function formatDate(
        DateTimeInterface|string $utcDateTime,
        ?Locale $locale = null,
        ?string $timezone = null,
    ): string {
        $resolvedLocale = $locale ?? Locale::tryFrom(app()->getLocale()) ?? Locale::English;

        return self::toLocal($utcDateTime, $timezone)
            ->settings(['locale' => $resolvedLocale->value])
            ->translatedFormat('j M Y');
    }

    public static function formatTime(
        DateTimeInterface|string $utcDateTime,
        ?string $timezone = null,
    ): string {
        return self::toLocal($utcDateTime, $timezone)->format('H:i');
    }
}
