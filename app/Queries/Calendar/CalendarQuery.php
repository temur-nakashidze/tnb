<?php

namespace App\Queries\Calendar;

use App\Models\Appointment;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CalendarQuery
{
    /**
     * @return array{
     *     view: string,
     *     title: string,
     *     weekdays: list<string>,
     *     days: list<array{date: string, day: int, is_today: bool, is_current_month: bool, appointments: list<array<string, mixed>>}>,
     *     hours: list<string>
     * }
     */
    public function calendar(string $view, string $date, string $statusFilter = 'all'): array
    {
        $timezone = LocalTime::timezone();
        $anchor = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $locale = app()->getLocale();

        [$rangeStart, $rangeEnd, $days, $title] = match ($view) {
            'day' => [
                $anchor,
                $anchor,
                [$anchor],
                $anchor->locale($locale)->translatedFormat('l, j F Y'),
            ],
            'month' => $this->monthRange($anchor, $locale),
            default => $this->weekRange($anchor, $locale),
        };

        $startUtc = LocalTime::toUtc($rangeStart->startOfDay());
        $endUtc = LocalTime::toUtc($rangeEnd->addDay()->startOfDay());

        $query = Appointment::query()
            ->with('client')
            ->where('starts_at', '<', $endUtc)
            ->where('ends_at', '>', $startUtc);

        if ($statusFilter === 'all') {
            $query->whereNot('status', 'cancelled');
        } else {
            $query->where('status', $statusFilter);
        }

        $appointmentsByDate = [];

        foreach ($query->orderBy('starts_at')->orderBy('id')->get() as $appointment) {
            $startsAt = LocalTime::toLocal($appointment->starts_at)->locale($locale);
            $endsAt = LocalTime::toLocal($appointment->ends_at)->locale($locale);
            $dateKey = $startsAt->toDateString();

            $appointmentsByDate[$dateKey][] = [
                'id' => $appointment->getKey(),
                'client' => $appointment->client->name,
                'time' => $startsAt->format('H:i'),
                'end_time' => $endsAt->format('H:i'),
                'status' => $appointment->status,
                'charge' => $appointment->final_charge->amount(),
                'url' => route('appointments.show', $appointment),
            ];
        }

        $calendarDays = array_map(fn (CarbonImmutable $day): array => [
            'date' => $day->toDateString(),
            'day' => $day->day,
            'is_today' => $day->toDateString() === CarbonImmutable::now($timezone)->toDateString(),
            'is_current_month' => $day->month === $anchor->month && $day->year === $anchor->year,
            'appointments' => $appointmentsByDate[$day->toDateString()] ?? [],
        ], $days);

        $hours = range(8, 19);

        foreach ($appointmentsByDate as $appointments) {
            foreach ($appointments as $appointment) {
                $hour = (int) substr($appointment['time'], 0, 2);

                if (! in_array($hour, $hours, true)) {
                    $hours[] = $hour;
                }
            }
        }

        sort($hours);

        return [
            'view' => $view,
            'title' => $title,
            'weekdays' => $this->weekdays($locale),
            'days' => $calendarDays,
            'hours' => array_map(fn (int $hour): string => sprintf('%02d:00', $hour), $hours),
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable, list<CarbonImmutable>, string}
     */
    private function monthRange(CarbonImmutable $anchor, string $locale): array
    {
        $start = $anchor->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
        $days = [];

        for ($offset = 0; $offset < 42; $offset++) {
            $days[] = $start->addDays($offset);
        }

        $title = $anchor->locale($locale)->translatedFormat('F Y');

        return [$days[0], $days[41], $days, $title];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable, list<CarbonImmutable>, string}
     */
    private function weekRange(CarbonImmutable $anchor, string $locale): array
    {
        $start = $anchor->startOfWeek(CarbonInterface::MONDAY);
        $days = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $days[] = $start->addDays($offset);
        }

        $title = $days[0]->locale($locale)->translatedFormat('j M').' – '.$days[6]->locale($locale)->translatedFormat('j M Y');

        return [$days[0], $days[6], $days, $title];
    }

    /**
     * @return list<string>
     */
    private function weekdays(string $locale): array
    {
        $monday = CarbonImmutable::create(2024, 1, 1)->locale($locale);

        return array_map(
            fn (int $offset): string => $monday->addDays($offset)->translatedFormat('D'),
            range(0, 6),
        );
    }
}
