<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StoreCategory;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $supplier = $this->litoralSupplier();

        return view('storefront.home', [
            'supplier' => $supplier,
            'featuredProducts' => $this->catalogQuery($supplier)
                ->latest('products.updated_at')
                ->limit(12)
                ->get(),
            'categories' => $this->storeCategoryQuery()->limit(8)->get(),
            'metrics' => [
                'products' => $supplier
                    ? Product::where('supplier_id', $supplier->id)->where('active', true)->count()
                    : 0,
                'categories' => StoreCategory::where('active', true)->count(),
                'last_sync' => $supplier
                    ? Product::where('supplier_id', $supplier->id)->max('updated_at')
                    : null,
            ],
        ]);
    }

    public function index(Request $request): View
    {
        $supplier = $this->litoralSupplier();
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category', 0);
        $currentCategory = null;

        $query = $this->catalogQuery($supplier);

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('products.name', 'ilike', "%{$search}%")
                    ->orWhere('products.brand', 'ilike', "%{$search}%")
                    ->orWhere('products.supplier_code', 'ilike', "%{$search}%")
                    ->orWhere('products.supplier_ref', 'ilike', "%{$search}%");
            });
        }

        if ($categoryId > 0) {
            $currentCategory = StoreCategory::where('id', $categoryId)->where('active', true)->first();

            if ($currentCategory) {
                $query->where('products.store_category_id', $currentCategory->id);
            }
        }

        return view('storefront.index', [
            'supplier' => $supplier,
            'products' => $query->paginate(24)->withQueryString(),
            'categories' => $this->storeCategoryQuery()->limit(20)->get(),
            'currentCategory' => $currentCategory,
            'search' => $search,
        ]);
    }

    public function show(Product $product, ?string $slug = null): View|RedirectResponse
    {
        $product->load(['supplier', 'category', 'storeCategory', 'latestPrice', 'latestInventory', 'productImages', 'activeVariations']);

        if ($product->supplier?->slug !== 'litoral' || ! $product->active) {
            abort(404);
        }

        $canonicalSlug = $product->slug ?: Str::slug($product->name);

        if ($slug !== $canonicalSlug) {
            return redirect()->route('storefront.products.show', [
                'product' => $product->id,
                'slug' => $canonicalSlug,
            ], 301);
        }

        $variations = $product->activeVariations->map(fn ($v) => [
            'id'          => $v->id,
            'name'        => $v->name,
            'sku'         => $v->sku,
            'attributes'  => $v->attributes,
            'image_url'   => $v->image_url,
            'can_sell'    => $v->canSell(),
            'stock'       => $v->effectiveStock(),
            'prices'      => $v->resolvedPrices(),
        ]);

        return view('storefront.show', [
            'product' => $product,
            'variationsJson' => $variations->toJson(),
            'relatedProducts' => $this->catalogQuery($product->supplier)
                ->when($product->store_category_id, fn (Builder $builder) => $builder->where('products.store_category_id', $product->store_category_id))
                ->where('products.id', '!=', $product->id)
                ->limit(4)
                ->get(),
        ]);
    }

    private function litoralSupplier(): ?Supplier
    {
        return Supplier::query()
            ->where('slug', 'litoral')
            ->where('enabled', true)
            ->first();
    }

    private function catalogQuery(?Supplier $supplier): Builder
    {
        $query = Product::query()
            ->select('products.*')
            ->with(['supplier', 'category', 'latestPrice', 'latestInventory', 'productImages']);

        if (! $supplier) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('products.supplier_id', $supplier->id)
            ->where('products.active', true)
            ->sellable()
            ->orderByDesc('products.updated_at');
    }

    private function storeCategoryQuery(): Builder
    {
        return StoreCategory::query()
            ->withCount([
                'products as active_products_count' => fn (Builder $builder) => $builder->where('active', true),
            ])
            ->where('active', true)
            ->whereHas('products', fn (Builder $builder) => $builder->where('active', true))
            ->orderBy('position')
            ->orderBy('name');
    }
}