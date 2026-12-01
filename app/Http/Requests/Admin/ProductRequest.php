<?php

namespace App\Http\Requests\Admin;

use App\Enums\LegalStatus;
use App\Services\StoreContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $storeId = app(StoreContext::class)->id($this->user());
        $perm = $this->route('product') ? 'products.update' : 'products.create';

        return (bool) $this->user()?->hasPermission($perm, $storeId);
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
            'price' => str_replace(',', '.', (string) $this->input('price', '0')),
            'stock' => $this->input('stock') === '' || $this->input('stock') === null ? null : $this->input('stock'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;
        $storeId = app(StoreContext::class)->id($this->user());

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'regex:/^[a-z0-9-]{1,120}$/', Rule::unique('products', 'slug')->ignore($id)],
            'short_description' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:4000'],
            'category_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')->where('store_id', $storeId)],
            'legal_status' => ['required', Rule::enum(LegalStatus::class)],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99', 'decimal:0,2'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'published' => [
                'boolean',
                function (string $attr, mixed $value, \Closure $fail): void {
                    if ($value && $this->input('legal_status') !== LegalStatus::Approved->value) {
                        $fail('Só é possível publicar produtos com classificação jurídica aprovada.');
                    }
                },
            ],
            'image' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max(5 * 1024), 'dimensions:max_width=8000,max_height=8000'],
            'remove_image' => ['boolean'],
            'variations' => ['nullable', 'array', 'max:20'],
            'variations.*.id' => ['nullable', 'integer'],
            'variations.*.name' => ['required', 'string', 'max:80'],
            'variations.*.price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'variations.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variations.*.active' => ['boolean'],
            'addons' => ['nullable', 'array', 'max:30'],
            'addons.*.id' => ['nullable', 'integer'],
            'addons.*.name' => ['required', 'string', 'max:80'],
            'addons.*.price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'addons.*.active' => ['boolean'],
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
            'price.*' => 'Preço inválido.',
            'stock.*' => 'Estoque inválido.',
        ];
    }

    /** @return array<string, mixed> */
    public function productData(): array
    {
        return $this->safe()->only(['name', 'slug', 'short_description', 'description', 'category_id', 'legal_status', 'published', 'price', 'stock']);
    }
}
