<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Times are stored in UTC and shown in the display time zone.
 */
final class LocalDate
{
    public static function today(): string
    {
        return CarbonImmutable::now(config('app.display_timezone'))->toDateString();
    }

    public static function local(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(config('app.display_timezone'));
    }

    /** For example "12. bis 16. Februar 2027" */
    public static function range(CarbonInterface $from, CarbonInterface $to): string
    {
        if ($from->toDateString() === $to->toDateString()) {
            return $from->translatedFormat(__('app.date.full'));
        }

        $start = match (true) {
            $from->format('Y-m') === $to->format('Y-m') => __('app.date.day'),
            $from->year === $to->year => __('app.date.day_month'),
            default => __('app.date.full'),
        };

        return __('app.date.range', [
            'from' => $from->translatedFormat($start),
            'to' => $to->translatedFormat(__('app.date.full')),
        ]);
    }
}
