<?php

namespace App;

use Carbon\CarbonImmutable;

final class BusinessDay
{
    private const ROLLOVER_HOUR = 6;

    public static function today(): CarbonImmutable
    {
        return self::dateFor(CarbonImmutable::now(config('app.timezone')));
    }

    public static function dateFor(mixed $timestamp): CarbonImmutable
    {
        $moment = CarbonImmutable::parse($timestamp, config('app.timezone'))
            ->setTimezone(config('app.timezone'));

        if ($moment->hour < self::ROLLOVER_HOUR) {
            return $moment->subDay()->startOfDay();
        }

        return $moment->startOfDay();
    }

    public static function startAt(string $businessDate): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $businessDate.' 06:00:00',
            config('app.timezone')
        );
    }

    public static function endExclusive(string $businessDate): CarbonImmutable
    {
        return self::startAt($businessDate)->addDay();
    }

    public static function constrain($query, string $column, string $startDate, ?string $endDate = null)
    {
        $endDate ??= $startDate;

        return $query
            ->where($column, '>=', self::startAt($startDate))
            ->where($column, '<', self::endExclusive($endDate));
    }
}
