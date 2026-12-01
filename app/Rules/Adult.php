<?php

namespace App\Rules;

use App\Support\Age;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida data de nascimento real, não futura, plausível e com 18 anos completos. */
class Adult implements ValidationRule
{
    public const MESSAGE = 'Você precisa ter 18 anos ou mais para criar uma conta nesta plataforma.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $date = Age::parse($value);
        if ($date === null) {
            $fail('Informe uma data de nascimento válida.');

            return;
        }
        if ($date->isAfter(now()->startOfDay())) {
            $fail('A data de nascimento não pode estar no futuro.');

            return;
        }
        if ($date->year < 1900) {
            $fail('Informe uma data de nascimento válida.');

            return;
        }
        if (! Age::isAdult($date)) {
            $fail(self::MESSAGE);
        }
    }
}
