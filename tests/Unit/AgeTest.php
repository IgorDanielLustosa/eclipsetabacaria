<?php

namespace Tests\Unit;

use App\Support\Age;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Cálculo matemático de maioridade por data de calendário. */
class AgeTest extends TestCase
{
    public static function cases(): array
    {
        $today = '2026-06-15';

        return [
            '18 anos completos hoje (aniversário)' => ['2008-06-15', $today, true],
            'um dia antes de completar 18' => ['2008-06-16', $today, false],
            '17 anos e 364 dias' => ['2008-06-16', $today, false],
            'mais de 18 anos' => ['1990-01-01', $today, true],
            '17 anos' => ['2009-01-01', $today, false],
            '16 anos' => ['2010-03-01', $today, false],
            'aniversário amanhã (mês igual)' => ['2008-06-16', '2026-06-15', false],
            'completou ontem' => ['2008-06-14', $today, true],
            // 29/02: em ano não bissexto, maioridade só em 01/03 (critério conservador).
            '29/02 — em 28/02 do ano dos 18 (não bissexto)' => ['2008-02-29', '2026-02-28', false],
            '29/02 — em 01/03 do ano dos 18' => ['2008-02-29', '2026-03-01', true],
            '29/02 — véspera em ano não bissexto (2030)' => ['2012-02-29', '2030-02-28', false],
            'virada de ano — 31/12' => ['2008-12-31', '2026-12-30', false],
            'virada de ano — completou em 31/12' => ['2008-12-31', '2026-12-31', true],
        ];
    }

    #[DataProvider('cases')]
    public function test_is_adult(string $birth, string $today, bool $expected): void
    {
        $this->assertSame($expected, Age::isAdult(Age::parse($birth), CarbonImmutable::parse($today)));
    }

    public function test_parse_rejects_invalid_and_nonexistent_dates(): void
    {
        foreach (['2023-02-30', '2023-13-01', '2023-00-10', '31/12/2000', '2000-1-1', 'abc', '', '2000-02-29x'] as $bad) {
            $this->assertNull(Age::parse($bad), $bad);
        }
        $this->assertNull(Age::parse(null));
        $this->assertNull(Age::parse(['2000-01-01']));
        $this->assertNotNull(Age::parse('2000-02-29')); // 2000 é bissexto
        $this->assertNull(Age::parse('1900-02-29'));    // 1900 não é bissexto
    }

    public function test_null_birthdate_is_never_adult(): void
    {
        $this->assertFalse(Age::isAdult(null));
    }
}
