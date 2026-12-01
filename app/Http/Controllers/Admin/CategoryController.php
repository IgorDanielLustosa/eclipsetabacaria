<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class CategoryController extends AdminController
{
    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->requirePermission('products.create', 'products.manage');
        Category::create([...$request->validated(), 'store_id' => $this->currentStore()->id,
            'sort_order' => $this->scoped(Category::query())->count()]);

        return back()->with('success', 'Categoria criada.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->requirePermission('products.update', 'products.manage');
        $this->ensureInStore($category);
        $category->update($request->validated());

        return back()->with('success', 'Categoria atualizada.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->requirePermission('products.delete', 'products.manage');
        $this->ensureInStore($category);
        $category->delete(); // produtos ficam sem categoria (FK ON DELETE SET NULL)

        return back()->with('success', 'Categoria excluída.');
    }
}
