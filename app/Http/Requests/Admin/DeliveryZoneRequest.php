<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff(); // permissão por loja verificada no controller
    }

    protected function prepareForValidation(): void
    {
        $fee = trim(str_replace(',', '.', (string) $this->input('fee')));
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'fee' => $fee === '' ? null : $fee,
            'eta' => trim((string) $this->input('eta')) ?: null,
            'notes' => trim((string) $this->input('notes')) ?: null,
            'active' => $this->has('active') ? $this->boolean('active') : true,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:99999.99', 'decimal:0,2'],
            'eta' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:300'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe o bairro ou região.',
            'fee.*' => 'Taxa inválida.',
        ];
    }
}
