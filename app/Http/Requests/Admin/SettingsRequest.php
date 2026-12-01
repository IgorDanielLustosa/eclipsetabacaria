<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff(); // permissão por loja verificada no controller
    }

    public function rules(): array
    {
        $rules = [];
        foreach (SiteSetting::TEXT_FIELDS as $field => $max) {
            $rules[$field] = ['nullable', 'string', "max:{$max}"];
        }
        $rules['email'][] = 'email:rfc';
        $rules['whatsapp'][] = 'regex:/^(?:\D*\d){10,}\D*$/';
        $rules['hours'] = ['nullable', 'array', 'max:14'];
        $rules['hours.*.day'] = ['nullable', 'string', 'max:40'];
        $rules['hours.*.open'] = ['nullable', 'string', 'max:60'];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'whatsapp.regex' => 'WhatsApp deve ter DDD + número.',
            'email.email' => 'E-mail inválido.',
        ];
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        $data = [];
        foreach (array_keys(SiteSetting::TEXT_FIELDS) as $field) {
            $value = trim((string) $this->input($field, ''));
            $data[$field] = $value === '' ? null : $value;
        }
        $data['hours'] = collect($this->input('hours', []))
            ->map(fn ($h) => ['day' => trim((string) ($h['day'] ?? '')), 'open' => trim((string) ($h['open'] ?? ''))])
            ->filter(fn ($h) => $h['day'] !== '')
            ->values()
            ->all();

        return $data;
    }
}
