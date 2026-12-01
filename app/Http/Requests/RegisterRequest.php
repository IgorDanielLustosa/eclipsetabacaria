<?php

namespace App\Http\Requests;

use App\Rules\Adult;
use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Cadastro público. Somente os campos abaixo são aceitos: qualquer tentativa de enviar
 * role, status, permissões, idade ou e-mail verificado é ignorada (validated() não os contém).
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $this->input('name'))),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')) ?: null,
            'cpf' => trim((string) $this->input('cpf')),
        ]);
    }

    public function rules(): array
    {
        return [
            // Nome completo: ao menos nome e sobrenome.
            'name' => ['required', 'string', 'min:5', 'max:120', 'regex:/^[\pL\'.-]+(\s+[\pL\'.-]+)+$/u'],
            'cpf' => ['required', 'string', 'max:14', new Cpf],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9()+ -]{10,20}$/'],
            'birthdate' => ['required', 'string', new Adult],
            'password' => ['required', 'string', 'confirmed', 'max:128', Password::min(10)->letters()->mixedCase()->numbers()],
            'age_confirmation' => ['accepted'],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
            'website' => ['prohibited'], // honeypot
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'Informe seu nome completo (nome e sobrenome).',
            'name.regex' => 'Informe seu nome completo (nome e sobrenome), sem números ou símbolos.',
            'cpf.required' => 'Informe seu CPF.',
            'email.required' => 'Informe seu e-mail.',
            'birthdate.required' => 'Informe sua data de nascimento.',
            'age_confirmation.accepted' => 'Confirme que você tem 18 anos ou mais.',
            'terms.accepted' => 'É necessário aceitar os Termos de Uso.',
            'privacy.accepted' => 'É necessário aceitar a Política de Privacidade.',
            'phone.regex' => 'Informe um telefone com DDD.',
            'password.confirmed' => 'As senhas não conferem.',
            'website.prohibited' => 'Não foi possível concluir o cadastro.',
        ];
    }

    /** CPF normalizado (somente dígitos). */
    public function cpf(): string
    {
        return Cpf::digits((string) $this->validated('cpf'));
    }
}
