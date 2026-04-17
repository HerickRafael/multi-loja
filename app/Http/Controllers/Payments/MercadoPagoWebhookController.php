<?php

namespace App\Http\Controllers\Payments;

use App\Services\Payments\MercadoPagoGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, MercadoPagoGateway $mercadoPagoGateway): JsonResponse
    {
        $expectedToken = (string) config('commerce.payments.mercado_pago.webhook_token', '');

        if ($expectedToken === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Webhook token not configured.',
            ], 503);
        }

        $providedToken = (string) ($request->header('X-Webhook-Token') ?? $request->query('token') ?? '');
        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized webhook request.',
            ], 401);
        }

        $payload = array_replace_recursive($request->query(), $request->all());
        $payment = $mercadoPagoGateway->syncPaymentNotification($payload);

        return response()->json([
            'ok' => true,
            'payment_id' => $payment?->id,
        ]);
    }
}