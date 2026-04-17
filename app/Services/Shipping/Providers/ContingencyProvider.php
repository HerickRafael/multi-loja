<?php

namespace App\Services\Shipping\Providers;

use App\Contracts\ShippingProviderInterface;
use App\Exceptions\ShippingProviderException;

class ContingencyProvider implements ShippingProviderInterface
{
    public function getName(): string
    {
        return 'contingency';
    }

    public function quote(string $zipDestination, array $items, string $zipOrigin): array
    {
        $config = config('shipping.providers.contingency', []);

        if (! ($config['enabled'] ?? true)) {
            throw new ShippingProviderException('Contingency shipping disabled', 'contingency');
        }

        $zipDestination = preg_replace('/\D/', '', $zipDestination) ?: '';
        $zipOrigin = preg_replace('/\D/', '', $zipOrigin) ?: '11450240';

        if (strlen($zipDestination) !== 8) {
            throw new ShippingProviderException('Invalid destination zip code', 'contingency');
        }

        $itemCount = 0;
        $totalWeight = 0.0;

        foreach ($items as $item) {
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $itemCount += $quantity;
            $totalWeight += max(0.1, (float) ($item['weight_kg'] ?? 0.3)) * $quantity;
        }

        $itemCount = max(1, $itemCount);
        $totalWeight = max(0.3, $totalWeight);
        $distanceFactor = $this->distanceFactor($zipOrigin, $zipDestination);
        $extraItems = max(0, $itemCount - 1);
        $extraWeight = max(0, $totalWeight - 0.3);

        $economyPrice = round(
            (float) ($config['economy_base'] ?? 19.9)
            + ($extraItems * (float) ($config['per_item'] ?? 2.5))
            + ($extraWeight * (float) ($config['per_additional_kg'] ?? 7.5))
            + ($distanceFactor * (float) ($config['regional_surcharge'] ?? 3.5)),
            2,
        );

        $expressPrice = round(
            (float) ($config['express_base'] ?? 31.9)
            + ($extraItems * (float) ($config['per_item_express'] ?? 3.5))
            + ($extraWeight * (float) ($config['per_additional_kg_express'] ?? 10.5))
            + ($distanceFactor * (float) ($config['regional_surcharge_express'] ?? 4.5)),
            2,
        );

        return [
            [
                'service' => $config['economy_label'] ?? 'Entrega economica operacional',
                'price' => max(0, $economyPrice),
                'days' => max(3, (int) ($config['economy_days'] ?? 5) + $distanceFactor),
                'is_free' => false,
            ],
            [
                'service' => $config['express_label'] ?? 'Entrega expressa operacional',
                'price' => max($economyPrice + 4, $expressPrice),
                'days' => max(1, (int) ($config['express_days'] ?? 3) + max(0, $distanceFactor - 1)),
                'is_free' => false,
            ],
        ];
    }

    public function isAvailable(): bool
    {
        return (bool) config('shipping.providers.contingency.enabled', true);
    }

    private function distanceFactor(string $zipOrigin, string $zipDestination): int
    {
        $originRegion = (int) substr($zipOrigin, 0, 1);
        $destinationRegion = (int) substr($zipDestination, 0, 1);
        $originPrefix = (int) substr($zipOrigin, 0, 3);
        $destinationPrefix = (int) substr($zipDestination, 0, 3);

        return min(
            4,
            abs($originRegion - $destinationRegion) + (int) floor(abs($originPrefix - $destinationPrefix) / 120),
        );
    }
}