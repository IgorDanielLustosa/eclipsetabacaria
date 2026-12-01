<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validação matemática do CPF (dígitos verificadores, módulo 11).
 * Não confirma a existência na Receita Federal — isso exige um serviço de consulta
 * contratado (ex.: Serpro); ver App\Contracts\CpfLookup para integração futura.
 */
class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid((string) $value)) {
            $fail('CPF inválido. Confira os números digitados.');
        }
    }

    public static function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    public static function isValid(string $value): bool
    {
        // Aceita apenas dígitos, pontos e hífen (sem letras ou outros caracteres).
        if (! preg_match('/^[\d.\-\s]+$/', $value)) {
            return false;
        }
        $cpf = self::digits($value);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false; // tamanho errado ou todos os dígitos iguais (000..., 111..., etc.)
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    /** 123.***.***-09 — exibição mínima (LGPD). */
    public static function mask(?string $cpf): ?string
    {
        if (! $cpf || strlen($cpf) !== 11) {
            return null;
        }

        return substr($cpf, 0, 3).'.***.***-'.substr($cpf, 9, 2);
    }
}
