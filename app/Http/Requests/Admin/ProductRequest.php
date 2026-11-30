<?php

namespace App\Http\Requests\Admin;

use App\Enums\LegalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('staff');
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $slug = trim((string) $this->input('slug')) ?: $name;
        $this->merge([
            'name' => $name,
            'slug' => Str::limit(Str::slug($slug), 120, ''),
            'short_description' => trim((string) $this->input('short_description')) ?: null,
            'description' => trim((string) $this->input('description')) ?: null,
            'category_id' => $this->input('category_id') ?: null,
            'published' => $this->boolean('published'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'regex:/^[a-z0-9-]{1,120}$/', Rule::unique('products', 'slug')->ignore($id)],
            'short_description' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:4000'],
            'category_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')],
            'legal_status' => ['required', Rule::enum(LegalStatus::class)],
            'published' => [
                'boolean',
                // Publicação só com classificação jurídica aprovada.
                function (string $attr, mixed $value, \Closure $fail): void {
                    if ($value && $this->input('legal_status') !== LegalStatus::Approved->value) {
                        $fail('Só é possível publicar produtos com classificação jurídica aprovada.');
                    }
                },
            ],
            'image' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(5 * 1024), 'dimensions:max_width=8000,max_height=8000'],
            'remove_image' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nome obrigatório (até 120 caracteres).',
            'slug.unique' => 'Já existe um produto com esse identificador (slug).',
            'slug.required' => 'Identificador inválido.',
            'image.max' => 'Imagem acima de 5 MB.',
            'image.mimes' => 'Use JPG, PNG ou WEBP.',
        ];
    }

    /** @return array<string, mixed> */
    public function productData(): array
    {
        return $this->safe()->only(['name', 'slug', 'short_description', 'description', 'category_id', 'legal_status', 'published']);
    }
}
