<?php

namespace App\Services\Shipping\Providers;

use App\Contracts\ShippingProviderInterface;
use App\Exceptions\ShippingProviderException;
use Illuminate\Support\Facades\Http;

/**
 * Provider de frete via Frenet (agregador).
 *
 * Frenet consolida Correios, Jadlog, Azul Cargo e outros em uma única API.
 * Documentação: https://docs.frenet.com.br/
 */
class FrenetProvider implements ShippingProviderInterface
{
    public function getName(): string
    {
        return 'frenet';
    }

    public function quote(string $zipDestination, array $items, string $zipOrigin): array
    {
        $config = config('shipping.providers.frenet');

        if (empty($config['token'])) {
            throw new ShippingProviderException('Frenet token not configured', 'frenet');
        }

        // Consolidar itens para a API Frenet
        $totalWeight = 0.0;
        $totalPrice  = 0.0;
        $maxWidth    = 11;
        $maxHeight   = 2;
        $maxLength   = 16;

        foreach ($items as $item) {
            $qty          = $item['quantity'] ?? 1;
            $totalWeight += ($item['weight_kg'] ?? 0.3) * $qty;
            $totalPrice  += ($item['price'] ?? 0) * $qty;
            $maxWidth     = max($maxWidth, $item['width_cm'] ?? 11);
            $maxHeight    = max($maxHeight, $item['height_cm'] ?? 2);
            $maxLength    = max($maxLength, $item['length_cm'] ?? 16);
        }

        $payload = [
            'SellerCEP'       => $zipOrigin,
            'RecipientCEP'    => $zipDestination,
            'ShipmentInvoiceValue' => $totalPrice,
            'ShippingItemArray' => [
                [
                    'Height'   => $maxHeight,
                    'Length'   => $maxLength,
                    'Width'    => $maxWidth,
                    'Weight'   => $totalWeight,
                    'Quantity' => 1,
                ],
            ],
        ];

        try {
            $response = Http::timeout($config['timeout'] ?? 15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'token'        => $config['token'],
                ])
                ->post('https://private-anon.frenet.com.br/shipping/quote', $payload);

            if (! $response->successful()) {
                throw new ShippingProviderException(
                    "Frenet API returned HTTP {$response->status()}",
                    'frenet',
                    $response->status(),
                );
            }

            $data = $response->json();

            return $this->parseResponse($data);
        } catch (ShippingProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new ShippingProviderException(
                "Frenet request failed: {$e->getMessage()}",
                'frenet',
                previous: $e,
            );
        }
    }

    public function isAvailable(): bool
    {
        return ! empty(config('shipping.providers.frenet.token'));
    }

    private function parseResponse(array $data): array
    {
        $quotes = [];

        $services = $data['ShippingSevicesArray'] ?? $data['ShippingServices'] ?? [];

        foreach ($services as $svc) {
            if (isset($svc['Error']) && $svc['Error']) {
                continue;
            }

            $quotes[] = [
                'service' => $svc['ServiceDescription'] ?? $svc['Carrier'] ?? 'Unknown',
                'price'   => (float) ($svc['ShippingPrice'] ?? 0),
                'days'    => (int) ($svc['DeliveryTime'] ?? 0),
                'is_free' => false,
            ];
        }

        if (empty($quotes)) {
            throw new ShippingProviderException('Frenet returned no valid shipping options', 'frenet');
        }

        return $quotes;
    }
}
