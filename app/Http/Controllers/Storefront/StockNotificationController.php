<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Product;
use App\Models\StockNotificationSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StockNotificationController extends Controller
{
    /**
     * POST /api/produto/{product}/avise-me
     *
     * Registra interesse do cliente quando o produto estiver disponível novamente.
     */
    public function subscribe(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        StockNotificationSubscriber::updateOrCreate(
            [
                'product_id' => $product->id,
                'email' => $validated['email'],
            ],
            [
                'customer_id' => $request->user()?->id,
                'notified_at' => null, // Reset if re-subscribing
            ],
        );

        return response()->json([
            'message' => 'Você será notificado quando o produto estiver disponível.',
        ], 201);
    }
}
