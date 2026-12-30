<?php

namespace App\Modules\Alerts\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Próxima ITV estimada de un turismo particular (RD 920/2017): la primera a los 4 años,
 * cada 2 hasta los 10 y después cada año. Es una propuesta: manda la fecha del documento.
 */
class ItvCalendar
{
    private const FIRST_AT_YEARS = 4;

    private const YEARLY_FROM_YEARS = 10;

    private const EVERY_TWO_YEARS = 2;

    private const EVERY_YEAR = 1;

    /**
     * @param  CarbonInterface|null  $lastInspection  Última ITV apuntada, si la hay.
     */
    public static function next(CarbonInterface $registered, ?CarbonInterface $lastInspection = null): CarbonImmutable
    {
        $registered = CarbonImmutable::instance($registered)->startOfDay();

        if ($lastInspection) {
            $last = CarbonImmutable::instance($lastInspection)->startOfDay();

            return self::after($registered, $last);
        }

        $date = self::first($registered);

        while ($date->isBefore(today())) {
            $date = self::after($registered, $date);
        }

        return $date;
    }

    private static function first(CarbonImmutable $registered): CarbonImmutable
    {
        return $registered->addYearsNoOverflow(self::FIRST_AT_YEARS);
    }

    /**
     * Siguiente inspección después de una fecha: cada 2 años hasta los 10 y después cada año.
     * Si el salto de 2 años se pasa de los 10, se queda en el décimo aniversario.
     */
    private static function after(CarbonImmutable $registered, CarbonImmutable $date): CarbonImmutable
    {
        $first = self::first($registered);
        $yearlyFrom = $registered->addYearsNoOverflow(self::YEARLY_FROM_YEARS);

        if ($date->lessThan($first)) {
            return $first;
        }

        if ($date->greaterThanOrEqualTo($yearlyFrom)) {
            return $date->addYearsNoOverflow(self::EVERY_YEAR);
        }

        $candidate = $date->addYearsNoOverflow(self::EVERY_TWO_YEARS);

        return $candidate->greaterThan($yearlyFrom) ? $yearlyFrom : $candidate;
    }
}
