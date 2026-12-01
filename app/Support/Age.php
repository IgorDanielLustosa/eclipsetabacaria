<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Cálculo de maioridade por data de calendário (dia, mês e ano), nunca por diferença de anos.
 *
 * A pessoa completa 18 anos quando "data de nascimento + 18 anos" <= hoje.
 * Nascidos em 29/02: em anos não bissextos, considera-se a maioridade em 01/03
 * (critério conservador: nunca libera antes de completar 18 anos inteiros).
 */
final class Age
{
    public const MINIMUM = 18;

    public static function adultFrom(CarbonInterface $birthdate): CarbonImmutable
    {
        $b = CarbonImmutable::instance($birthdate)->startOfDay();
        $year = $b->year + self::MINIMUM;
        // 29/02 -> 01/03 quando o ano dos 18 anos não é bissexto.
        if ($b->month === 2 && $b->day === 29 && ! CarbonImmutable::create($year)->isLeapYear()) {
            return CarbonImmutable::create($year, 3, 1)->startOfDay();
        }

        return CarbonImmutable::create($year, $b->month, $b->day)->startOfDay();
    }

    public static function isAdult(?CarbonInterface $birthdate, ?CarbonInterface $today = null): bool
    {
        if ($birthdate === null) {
            return false;
        }
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return self::adultFrom($birthdate)->lessThanOrEqualTo($today);
    }

    /**
     * Interpreta uma data estritamente no formato AAAA-MM-DD; rejeita datas inexistentes
     * (ex.: 2023-02-30) em vez de "transbordar" para o mês seguinte.
     */
    public static function parse(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }
        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
    }
}
