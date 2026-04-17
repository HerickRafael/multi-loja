<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use App\Models\ProductVariation;
use App\Models\StoreCategory;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    // ── Index ────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $query = Product::with(['latestPrice', 'latestInventory', 'category', 'supplier', 'coverImage'])
            ->withCount('productVariations');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('supplier_code', 'ilike', "%{$search}%")
                  ->orWhere('brand', 'ilike', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category')) {
            $query->where('store_category_id', (int) $categoryId);
        }

        if ($request->filled('status')) {
            $query->where('active', $request->input('status') === 'active');
        }

        if ($request->filled('stock')) {
            $query->whereHas('latestInventory', function ($q) use ($request) {
                $q->where('available', $request->input('stock') === 'in_stock');
            });
        }

        if ($request->filled('source')) {
            $query->where('managed_manually', $request->input('source') === 'manual');
        }

        $sort = $request->input('sort', 'name');
        $dir = $request->input('dir', 'asc');
        $allowedSorts = ['name', 'created_at', 'updated_at'];
        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $dir === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('name');
        }

        $products = $query->paginate(50)->withQueryString();
        $categories = StoreCategory::orderBy('position')->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    // ── Create ───────────────────────────────────────────────────

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $storeCategories = StoreCategory::orderBy('position')->orderBy('name')->get();
        $storeCategoryMappings = $this->buildStoreCategoryMappings();
        $suppliers = Supplier::where('enabled', true)->orderBy('name')->get();

        return view('admin.products.form', [
            'product'               => null,
            'categories'            => $categories,
            'storeCategories'       => $storeCategories,
            'storeCategoryMappings' => $storeCategoryMappings,
            'suppliers'             => $suppliers,
        ]);
    }

    // ── Store ────────────────────────────────────────────────────

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        return DB::transaction(function () use ($validated, $request) {
            $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
            $validated['managed_manually'] = true;
            $validated['active'] = $request->boolean('active', true);

            $product = Product::create($validated);

            $this->syncPrices($product, $request);

            return redirect()
                ->route('admin.products.edit', $product)
                ->with('success', 'Produto criado com sucesso. Agora adicione imagens e variações.');
        });
    }

    // ── Edit ─────────────────────────────────────────────────────

    public function edit(Product $product): View
    {
        $product->load([
            'productImages' => fn ($q) => $q->orderBy('position'),
            'productVariations' => fn ($q) => $q->orderBy('position'),
            'latestPrice',
            'category',
            'storeCategory',
            'supplier',
        ]);

        $categories = Category::orderBy('name')->get();
        $storeCategories = StoreCategory::orderBy('position')->orderBy('name')->get();
        $storeCategoryMappings = $this->buildStoreCategoryMappings();
        $suppliers = Supplier::where('enabled', true)->orderBy('name')->get();

        return view('admin.products.form', [
            'product'               => $product,
            'categories'            => $categories,
            'storeCategories'       => $storeCategories,
            'storeCategoryMappings' => $storeCategoryMappings,
            'suppliers'             => $suppliers,
        ]);
    }

    // ── Update ───────────────────────────────────────────────────

    public function update(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        // AJAX price-only update (backward compat with inline editing)
        if ($request->wantsJson() && $request->has('price_full') && ! $request->has('name')) {
            return $this->updatePriceOnly($request, $product);
        }

        $validated = $this->validateProduct($request);

        return DB::transaction(function () use ($validated, $request, $product) {
            $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
            $validated['active'] = $request->boolean('active', true);
            // Supplier category is controlled by scraping/sync and must not be changed in admin product form.
            $validated['category_id'] = $product->category_id;

            $product->update($validated);

            $this->syncPrices($product, $request);

            return redirect()
                ->route('admin.products.edit', $product)
                ->with('success', 'Produto atualizado com sucesso.');
        });
    }

    // ── Destroy ──────────────────────────────────────────────────

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produto \"{$product->name}\" removido.");
    }

    // ── Toggle Active ────────────────────────────────────────────

    public function toggleActive(Product $product): JsonResponse
    {
        $product->update(['active' => ! $product->active]);

        return response()->json([
            'success' => true,
            'active'  => $product->active,
        ]);
    }

    // ── Images ───────────────────────────────────────────────────

    public function uploadImages(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'images'   => 'required|array|max:20',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $maxPos = $product->productImages()->max('position') ?? -1;
        $uploaded = [];

        foreach ($request->file('images') as $file) {
            $maxPos++;
            $path = $file->store("products/{$product->id}", 'public');

            $image = $product->productImages()->create([
                'path'     => $path,
                'disk'     => 'public',
                'alt'      => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'position' => $maxPos,
                'is_cover' => $maxPos === 0 && $product->productImages()->count() === 1,
            ]);

            $uploaded[] = [
                'id'       => $image->id,
                'url'      => $image->url,
                'position' => $image->position,
                'is_cover' => $image->is_cover,
            ];
        }

        return response()->json(['success' => true, 'images' => $uploaded]);
    }

    public function deleteImage(Product $product, ProductImage $image): JsonResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        if ($image->disk === 'public') {
            Storage::disk('public')->delete($image->path);
        }

        $wasCover = $image->is_cover;
        $image->delete();

        if ($wasCover) {
            $next = $product->productImages()->orderBy('position')->first();
            $next?->update(['is_cover' => true]);
        }

        return response()->json(['success' => true]);
    }

    public function reorderImages(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer|exists:product_images,id',
        ]);

        foreach ($request->input('order') as $position => $imageId) {
            ProductImage::where('id', $imageId)
                ->where('product_id', $product->id)
                ->update(['position' => $position]);
        }

        $coverId = $request->input('order')[0] ?? null;
        if ($coverId) {
            ProductImage::where('product_id', $product->id)->update(['is_cover' => false]);
            ProductImage::where('id', $coverId)->where('product_id', $product->id)->update(['is_cover' => true]);
        }

        return response()->json(['success' => true]);
    }

    // ── Variations ───────────────────────────────────────────────

    public function storeVariation(Request $request, Product $product): JsonResponse
    {
        $data = $this->validateVariation($request);

        $maxPos = $product->productVariations()->max('position') ?? -1;
        $data['position'] = $maxPos + 1;

        $variation = $product->productVariations()->create($data);

        return response()->json([
            'success'   => true,
            'variation' => $this->variationPayload($variation),
        ]);
    }

    public function updateVariation(Request $request, Product $product, ProductVariation $variation): JsonResponse
    {
        abort_unless($variation->product_id === $product->id, 404);

        $data = $this->validateVariation($request);
        $variation->update($data);

        return response()->json([
            'success'   => true,
            'variation' => $this->variationPayload($variation->fresh()),
        ]);
    }

    public function destroyVariation(Product $product, ProductVariation $variation): JsonResponse
    {
        abort_unless($variation->product_id === $product->id, 404);
        $variation->delete();

        return response()->json(['success' => true]);
    }

    // ── Private helpers ──────────────────────────────────────────

    private function buildStoreCategoryMappings(): array
    {
        $rows = DB::table('category_mappings as cm')
            ->join('categories as c', 'c.id', '=', 'cm.supplier_category_id')
            ->where('c.supplier_id', 1)
            ->select('cm.store_category_id', 'c.name')
            ->orderBy('c.name')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[$row->store_category_id][] = $row->name;
        }
        return $result;
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255',
            'brand'       => 'nullable|string|max:100',
            'description' => 'nullable|string|max:10000',
            'category_id' => 'nullable|integer|exists:categories,id',
            'store_category_id' => 'nullable|integer|exists:store_categories,id',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
        ]);
    }

    private function validateVariation(Request $request): array
    {
        return $request->validate([
            'name'              => 'required|string|max:255',
            'sku'               => 'nullable|string|max:100',
            'attributes'        => 'nullable|array',
            'price_pix'         => 'nullable|numeric|min:0|max:99999.99',
            'price_full'        => 'nullable|numeric|min:0|max:99999.99',
            'price_card'        => 'nullable|numeric|min:0|max:99999.99',
            'price_boleto'      => 'nullable|numeric|min:0|max:99999.99',
            'installments'      => 'nullable|integer|min:1|max:24',
            'installment_value' => 'nullable|numeric|min:0|max:99999.99',
            'stock_quantity'    => 'nullable|integer|min:0|max:99999',
            'stock_available'   => 'nullable|boolean',
            'weight_grams'      => 'nullable|integer|min:0|max:100000',
            'image_url'         => 'nullable|url|max:2048',
            'active'            => 'nullable|boolean',
        ]);
    }

    private function syncPrices(Product $product, Request $request): void
    {
        $priceFull = $request->input('price_full');
        if ($priceFull === null || $priceFull === '') {
            return;
        }

        ProductPrice::create([
            'product_id'  => $product->id,
            'price_full'  => (float) $priceFull,
            'price_pix'   => $request->input('price_pix') ?: (float) $priceFull,
            'price_card'  => $request->input('price_card') ?: (float) $priceFull,
            'source'      => 'manual',
        ]);
    }

    private function updatePriceOnly(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'price_full' => 'required|numeric|min:0.01|max:99999.99',
            'price_pix'  => 'nullable|numeric|min:0|max:99999.99',
            'price_card' => 'nullable|numeric|min:0|max:99999.99',
        ]);

        $price = ProductPrice::create([
            'product_id'  => $product->id,
            'price_full'  => $validated['price_full'],
            'price_pix'   => $validated['price_pix'] ?? $validated['price_full'],
            'price_card'  => $validated['price_card'] ?? $validated['price_full'],
            'source'      => 'manual',
        ]);

        return response()->json([
            'success'    => true,
            'price_full' => number_format((float) $price->price_full, 2, ',', '.'),
            'price_pix'  => number_format((float) $price->price_pix, 2, ',', '.'),
            'price_card' => number_format((float) $price->price_card, 2, ',', '.'),
        ]);
    }

    private function variationPayload(ProductVariation $v): array
    {
        return [
            'id'              => $v->id,
            'name'            => $v->name,
            'sku'             => $v->sku,
            'attributes'      => $v->attributes,
            'price_pix'       => $v->price_pix,
            'price_full'      => $v->price_full,
            'price_card'      => $v->price_card,
            'price_boleto'    => $v->price_boleto,
            'installments'    => $v->installments,
            'installment_value' => $v->installment_value,
            'stock_quantity'  => $v->stock_quantity,
            'stock_available' => $v->stock_available,
            'weight_grams'    => $v->weight_grams,
            'image_url'       => $v->image_url,
            'position'        => $v->position,
            'active'          => $v->active,
        ];
    }
}
