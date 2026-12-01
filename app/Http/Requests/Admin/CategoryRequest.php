<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff(); // permissão por loja verificada no controller
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $this->merge([
            'name' => $name,
            'slug' => Str::limit(Str::slug($name), 80, ''),
            'description' => trim((string) $this->input('description')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'regex:/^[a-z0-9-]{1,80}$/', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe um nome (até 80 caracteres).',
            'slug.unique' => 'Já existe uma categoria com esse nome.',
            'slug.required' => 'Nome inválido.',
        ];
    }
}
