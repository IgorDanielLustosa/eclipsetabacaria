<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => trim((string) $this->input('email')),
            'phone' => trim((string) $this->input('phone')) ?: null,
            'message' => trim((string) $this->input('message')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9()+ -]{8,20}$/'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Honeypot anti-spam: campo invisível que deve permanecer vazio.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => 'Informe seu nome.',
            'name.required' => 'Informe seu nome.',
            'email.email' => 'E-mail inválido.',
            'phone.regex' => 'Telefone inválido.',
            'message.min' => 'Mensagem muito curta (mínimo 10 caracteres).',
            'message.max' => 'Máximo de 2000 caracteres.',
            'website.prohibited' => 'Não foi possível enviar a mensagem.',
        ];
    }
}
