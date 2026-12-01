<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create([...$request->validated(), 'sort_order' => Category::query()->count()]);

        return back()->with('success', 'Categoria criada.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', 'Categoria atualizada.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Produtos ficam sem categoria (FK ON DELETE SET NULL).
        $category->delete();

        return back()->with('success', 'Categoria excluída.');
    }
}
