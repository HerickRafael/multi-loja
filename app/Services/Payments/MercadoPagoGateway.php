<?php

namespace App\Services\Payments;

use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;

class MercadoPagoGateway
{
    public function createCheckout(Order $order): Payment
    {
        $config = config('commerce.payments.mercado_pago');

        if (! ($config['enabled'] ?? false) || empty($config['access_token'])) {
            return Payment::create([
                'order_id' => $order->id,
                'provider' => 'mercado_pago',
                'method' => 'checkout_pro',
                'status' => 'aguardando_configuracao',
                'amount' => $order->total_amount,
                'currency' => $order->currency,
                'external_reference' => $order->uuid,
                'metadata' => [
                    'reason' => 'mercado_pago_not_configured',
                ],
            ]);
        }

        $payload = [
            'external_reference' => $order->uuid,
            'items' => $order->items->map(fn ($item) => [
                'id' => (string) ($item->product_id ?: $item->id),
                'title' => $item->product_name,
                'quantity' => $item->quantity,
                'currency_id' => $order->currency,
                'unit_price' => round((float) $item->unit_price, 2),
            ])->values()->all(),
            'payer' => array_filter([
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone ? ['number' => preg_replace('/\D/', '', $order->customer_phone)] : null,
            ]),
            'back_urls' => [
                'success' => route('storefront.orders.show', $order),
                'pending' => route('storefront.orders.show', $order),
                'failure' => route('storefront.orders.show', $order),
            ],
            'auto_return' => 'approved',
            'notification_url' => $this->buildNotificationUrl(),
            'statement_descriptor' => substr((string) ($config['statement_descriptor'] ?? 'MULTILOJA'), 0, 13),
        ];

        if (! empty($config['sponsor_id'])) {
            $payload['sponsor_id'] = (int) $config['sponsor_id'];
        }

        $startedAt = microtime(true);
        $response = Http::timeout(20)
            ->withToken((string) $config['access_token'])
            ->acceptJson()
            ->post('https://api.mercadopago.com/checkout/preferences', $payload);

        $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);

        if (! $response->successful()) {
            IntegrationLog::create([
                'integration_type' => 'payment',
                'action' => 'mercado_pago_preference',
                'status' => 'failure',
                'response_time_ms' => $elapsedMs,
                'http_status' => $response->status(),
                'error_message' => 'Falha ao criar preferencia no Mercado Pago.',
                'context' => [
                    'order_uuid' => $order->uuid,
                    'body' => $response->json() ?: $response->body(),
                ],
            ]);

            return Payment::create([
                'order_id' => $order->id,
                'provider' => 'mercado_pago',
                'method' => 'checkout_pro',
                'status' => 'falha_integracao',
                'amount' => $order->total_amount,
                'currency' => $order->currency,
                'external_reference' => $order->uuid,
                'metadata' => [
                    'response' => $response->json() ?: $response->body(),
                ],
            ]);
        }

        $body = $response->json();

        IntegrationLog::create([
            'integration_type' => 'payment',
            'action' => 'mercado_pago_preference',
            'status' => 'success',
            'response_time_ms' => $elapsedMs,
            'http_status' => $response->status(),
            'context' => [
                'order_uuid' => $order->uuid,
                'preference_id' => $body['id'] ?? null,
            ],
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'provider' => 'mercado_pago',
            'method' => 'checkout_pro',
            'status' => 'pendente',
            'amount' => $order->total_amount,
            'currency' => $order->currency,
            'external_id' => (string) ($body['id'] ?? ''),
            'external_reference' => $order->uuid,
            'checkout_url' => $body['init_point'] ?? $body['sandbox_init_point'] ?? null,
            'metadata' => $body,
        ]);
    }

    public function syncPaymentNotification(array $payload): ?Payment
    {
        $config = config('commerce.payments.mercado_pago');
        $paymentId = (string) ($payload['data']['id'] ?? $payload['id'] ?? '');

        if ($paymentId === '' || empty($config['access_token'])) {
            return null;
        }

        $startedAt = microtime(true);
        $response = Http::timeout(20)
            ->withToken((string) $config['access_token'])
            ->acceptJson()
            ->get("https://api.mercadopago.com/v1/payments/{$paymentId}");

        $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);

        if (! $response->successful()) {
            IntegrationLog::create([
                'integration_type' => 'payment',
                'action' => 'mercado_pago_webhook',
                'status' => 'failure',
                'response_time_ms' => $elapsedMs,
                'http_status' => $response->status(),
                'error_message' => 'Falha ao consultar pagamento no Mercado Pago.',
                'context' => [
                    'payment_id' => $paymentId,
                    'payload' => $payload,
                ],
            ]);

            return null;
        }

        $body = $response->json();
        $order = Order::query()->where('uuid', $body['external_reference'] ?? null)->first();

        if (! $order instanceof Order) {
            return null;
        }

        $status = $this->mapStatus((string) ($body['status'] ?? 'pending'));

        $payment = Payment::query()->firstOrNew([
            'provider' => 'mercado_pago',
            'external_id' => (string) $paymentId,
        ]);

        $alreadyApprovedAt = $payment->paid_at;

        $payment->fill([
            'order_id' => $order->id,
            'method' => 'checkout_pro',
            'status' => $status,
            'amount' => (float) ($body['transaction_amount'] ?? $order->total_amount),
            'currency' => $body['currency_id'] ?? $order->currency,
            'external_reference' => $order->uuid,
            'metadata' => $body,
            'paid_at' => $status === 'aprovado' ? ($alreadyApprovedAt ?? now()) : null,
        ]);
        $payment->save();

        if ($status === 'aprovado' && $order->status !== Order::STATUS_PAID) {
            $order->update(['status' => Order::STATUS_PAID]);
        }

        $remoteStatus = (string) ($body['status'] ?? 'pending');
        $alreadyLogged = $order->events()
            ->where('type', 'payment')
            ->where('context->payment_id', (string) $paymentId)
            ->where('context->status', $remoteStatus)
            ->exists();

        if (! $alreadyLogged) {
            $order->events()->create([
                'type' => 'payment',
                'title' => 'Atualizacao de pagamento recebida',
                'description' => "Mercado Pago retornou status {$status}.",
                'context' => [
                    'payment_id' => $paymentId,
                    'status' => $remoteStatus,
                ],
            ]);
        }

        IntegrationLog::create([
            'integration_type' => 'payment',
            'action' => 'mercado_pago_webhook',
            'status' => 'success',
            'response_time_ms' => $elapsedMs,
            'http_status' => $response->status(),
            'context' => [
                'payment_id' => $paymentId,
                'order_uuid' => $order->uuid,
                'mapped_status' => $status,
            ],
        ]);

        return $payment;
    }

    private function mapStatus(string $remoteStatus): string
    {
        return match ($remoteStatus) {
            'approved' => 'aprovado',
            'cancelled', 'cancelled_by_user' => 'cancelado',
            'rejected', 'refunded', 'charged_back' => 'recusado',
            default => 'pendente',
        };
    }

    private function buildNotificationUrl(): string
    {
        $base = rtrim((string) config('app.url'), '/') . '/api/payments/mercado-pago/webhook';
        $token = (string) config('commerce.payments.mercado_pago.webhook_token', '');

        if ($token === '') {
            return $base;
        }

        return $base . '?token=' . rawurlencode($token);
    }
}