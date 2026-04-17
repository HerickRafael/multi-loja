<?php

namespace App\Jobs;

use App\Models\ShippingQuote;
use App\Services\Shipping\ShippingEngine;
use App\Services\Shipping\SupplierShippingComparator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CompareShippingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        private readonly string $supplierSlug,
        private readonly string $zipCode,
        private readonly array $items,
        private readonly array $ownQuoteIds,
    ) {}

    public function handle(SupplierShippingComparator $comparator): void
    {
        $ownQuotes = ShippingQuote::whereIn('id', $this->ownQuoteIds)->get()->toArray();

        $result = $comparator->compare(
            $ownQuotes,
            $this->supplierSlug,
            $this->zipCode,
            $this->items,
        );

        if ($result && ($result['divergence_detected'] ?? false)) {
            Log::warning("[CompareShipping] Divergência detectada para CEP {$this->zipCode}", $result);
        }
    }

    public function tags(): array
    {
        return ['shipping-compare', "supplier:{$this->supplierSlug}"];
    }
}
