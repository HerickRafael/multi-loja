<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\StoreCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Contracts\View\View;

class AdminStoreCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = StoreCategory::query()
            ->withCount('products')
            ->with('parent')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'ilike', '%' . $request->search . '%'))
            ->orderBy('position')
            ->orderBy('name')
            ->paginate(50);

        return view('admin.store-categories.index', compact('categories'));
    }

    public function create(): View
    {
        $category = null;
        $parents = StoreCategory::whereNull('parent_id')->orderBy('position')->get();
        $supplierCategories = Category::orderBy('name')->get();
        $mappedIds = [];

        return view('admin.store-categories.form', compact('category', 'parents', 'supplierCategories', 'mappedIds'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->mergeIfMissing(['active' => false]);

        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255|unique:store_categories,slug',
            'description' => 'nullable|string|max:1000',
            'image_url'   => 'nullable|url|max:500',
            'parent_id'   => 'nullable|exists:store_categories,id',
            'position'    => 'integer|min:0',
            'active'      => 'boolean',
            'supplier_category_ids'   => 'nullable|array',
            'supplier_category_ids.*' => 'exists:categories,id',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category = StoreCategory::create(collect($data)->except('supplier_category_ids')->toArray());

        if (! empty($data['supplier_category_ids'])) {
            $category->supplierCategories()->sync($data['supplier_category_ids']);
        }

        return redirect()->route('admin.store-categories.index')
            ->with('success', 'Categoria criada com sucesso.');
    }

    public function edit(StoreCategory $storeCategory): View
    {
        $category = $storeCategory;
        $parents = StoreCategory::whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('position')
            ->get();
        $supplierCategories = Category::orderBy('name')->get();
        $mappedIds = $category->supplierCategories()->pluck('categories.id')->toArray();

        return view('admin.store-categories.form', compact('category', 'parents', 'supplierCategories', 'mappedIds'));
    }

    public function update(Request $request, StoreCategory $storeCategory): RedirectResponse
    {
        $request->mergeIfMissing(['active' => false]);

        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255|unique:store_categories,slug,' . $storeCategory->id,
            'description' => 'nullable|string|max:1000',
            'image_url'   => 'nullable|url|max:500',
            'parent_id'   => 'nullable|exists:store_categories,id',
            'position'    => 'integer|min:0',
            'active'      => 'boolean',
            'supplier_category_ids'   => 'nullable|array',
            'supplier_category_ids.*' => 'exists:categories,id',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $storeCategory->update(collect($data)->except('supplier_category_ids')->toArray());
        $storeCategory->supplierCategories()->sync($data['supplier_category_ids'] ?? []);

        return redirect()->route('admin.store-categories.index')
            ->with('success', 'Categoria atualizada com sucesso.');
    }

    public function destroy(StoreCategory $storeCategory): RedirectResponse
    {
        $storeCategory->delete();

        return redirect()->route('admin.store-categories.index')
            ->with('success', 'Categoria removida com sucesso.');
    }

    public function toggleActive(StoreCategory $storeCategory): JsonResponse
    {
        $storeCategory->update(['active' => ! $storeCategory->active]);

        return response()->json(['active' => $storeCategory->active]);
    }
}
