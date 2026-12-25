<?php

namespace App\Modules\Alerts\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Próxima ITV estimada de un turismo (RD 920/2017): la primera a los 4 años,
 * cada 2 hasta los 10 y después cada año. Es una propuesta: manda la fecha de la ficha técnica.
 */
class ItvCalendar
{
    private const FIRST_AT_YEARS = 4;

    private const YEARLY_FROM_YEARS = 10;

    /**
     * @param  CarbonInterface|null  $lastInspection  Última ITV apuntada, si la hay.
     */
    public static function next(CarbonInterface $registered, ?CarbonInterface $lastInspection = null): CarbonImmutable
    {
        $registered = CarbonImmutable::instance($registered)->startOfDay();

        if ($lastInspection) {
            $last = CarbonImmutable::instance($lastInspection)->startOfDay();

            return $last->addYears(self::intervalAt($registered, $last));
        }

        $date = $registered->addYears(self::FIRST_AT_YEARS);

        while ($date->isBefore(today())) {
            $date = $date->addYears(self::intervalAt($registered, $date));
        }

        return $date;
    }

    private static function intervalAt(CarbonImmutable $registered, CarbonImmutable $date): int
    {
        return $date->lessThan($registered->addYears(self::YEARLY_FROM_YEARS)) ? 2 : 1;
    }
}
