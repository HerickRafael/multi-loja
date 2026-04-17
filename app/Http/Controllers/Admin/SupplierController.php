<?php

namespace App\Http\Controllers\Admin;

use App\Models\Supplier;
use App\Services\CircuitBreaker\CircuitBreaker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Supplier::withCount(['products', 'categories'])->get()
        );
    }

    public function show(string $slug): JsonResponse
    {
        $supplier = Supplier::where('slug', $slug)
            ->withCount(['products', 'categories'])
            ->firstOrFail();

        return response()->json($supplier);
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $supplier = Supplier::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'enabled'              => 'sometimes|boolean',
            'shipping_enabled'     => 'sometimes|boolean',
            'shipping_compare_only' => 'sometimes|boolean',
        ]);

        $supplier->update($validated);

        return response()->json($supplier);
    }

    public function healthCheck(string $slug, CircuitBreaker $circuitBreaker): JsonResponse
    {
        $supplier = Supplier::where('slug', $slug)->firstOrFail();

        $cbKeys = [
            "supplier:{$slug}:catalog",
            "supplier:{$slug}:shipping",
            "shipping:frenet",
            "shipping:correios",
        ];

        $statuses = [];
        foreach ($cbKeys as $key) {
            $statuses[$key] = $circuitBreaker->getStatus($key);
        }

        return response()->json([
            'supplier'         => $supplier->slug,
            'enabled'          => $supplier->enabled,
            'circuit_breakers' => $statuses,
        ]);
    }
}
