<?php

namespace App\Services\Supplier\Litoral;

use App\Enums\StockConfidence;
use App\Models\InventorySnapshot;
use App\Models\Product;
use App\Services\Scraping\ResilientHttpClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Consulta estoque em tempo real na Litoral via scraping da página de produto.
 *
 * Extrai dados do JSON embutido em <div id="skuProducts"> que contém:
 *   {"produtos": {"<id>": {"unidades": {"<optionId>/<sizeId>": {"estoque": "N", ...}}}}}
 */
class LitoralStockService
{
    private string $baseUrl;

    public function __construct(
        private readonly ResilientHttpClient $httpClient,
    ) {
        $this->baseUrl = rtrim(
            config('suppliers.adapters.litoral.base_url', 'https://www.litoralmodaintima.com.br'),
            '/',
        );
    }

    /**
     * Busca o estoque atual de um produto na Litoral.
     *
     * @return array{available: bool, quantity: int|null, confidence: string, signals: array, variants: array}|null
     */
    public function fetchStock(Product $product): ?array
    {
        $externalId = $product->external_id;
        if (! $externalId) {
            return null;
        }

        $cacheKey = "litoral_stock:{$externalId}";
        $ttl = (int) config('inventory.stock_cache_ttl_minutes', 15);

        return Cache::remember($cacheKey, now()->addMinutes($ttl), function () use ($externalId) {
            return $this->scrapeStock($externalId);
        });
    }

    /**
     * Busca estoque sem cache (força nova consulta).
     *
     * @param  string  $context  'checkout' para timeout agressivo, 'batch' para normal
     */
    public function fetchStockFresh(Product $product, string $context = 'batch'): ?array
    {
        $externalId = $product->external_id;
        if (! $externalId) {
            return null;
        }

        $cacheKey = "litoral_stock:{$externalId}";
        Cache::forget($cacheKey);

        $result = $this->scrapeStock($externalId, $context);
        if ($result !== null) {
            $ttl = (int) config('inventory.stock_cache_ttl_minutes', 15);
            Cache::put($cacheKey, $result, now()->addMinutes($ttl));
        }

        return $result;
    }

    /**
     * Persiste o snapshot de inventário no banco a partir dos dados de estoque.
     */
    public function syncProductInventory(Product $product): ?InventorySnapshot
    {
        $stockData = $this->fetchStockFresh($product);
        if ($stockData === null) {
            return null;
        }

        return InventorySnapshot::create([
            'product_id'        => $product->id,
            'available'         => $stockData['available'],
            'quantity_observed' => $stockData['quantity'],
            'confidence'        => $stockData['confidence'],
            'source'            => 'litoral_realtime',
            'signals'           => $stockData['signals'],
            'extractor_version' => 'stock_v1',
        ]);
    }

    private function scrapeStock(string $externalId, string $context = 'batch'): ?array
    {
        try {
            $url = "{$this->baseUrl}/produto/{$externalId}-x";
            $timeout = $context === 'checkout'
                ? (int) config('inventory.jit_timeout_seconds', 3)
                : 15;

            $response = $this->httpClient->get($url, $timeout);

            if (! $response->successful()) {
                Log::warning('[LitoralStock] HTTP failed', [
                    'product_id' => $externalId,
                    'status'     => $response->status(),
                ]);
                return null;
            }

            $html = $response->body();
            unset($response);

            $result = $this->parseStockFromHtml($html, $externalId);
            unset($html);

            return $result;
        } catch (\Throwable $e) {
            Log::warning('[LitoralStock] Fetch failed', [
                'product_id' => $externalId,
                'error'      => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function parseStockFromHtml(string $html, string $externalId): ?array
    {
        $signals = [];
        $variants = [];

        // Método 1: Extrair do <div id="skuProducts"> (mais confiável)
        if (preg_match('/<div id="skuProducts"[^>]*>(.*?)<\/div>/s', $html, $m)) {
            $json = trim($m[1]);
            $data = json_decode($json, true);

            if (is_array($data) && isset($data['produtos'])) {
                $produtos = $data['produtos'];

                // O JSON pode ter o produto como chave (ex: {"17845": {...}})
                $productData = $produtos[$externalId] ?? reset($produtos) ?: null;

                if (is_array($productData) && isset($productData['unidades'])) {
                    $signals[] = 'skuProducts_extracted';

                    foreach ($productData['unidades'] as $key => $unit) {
                        $stock = (int) ($unit['estoque'] ?? 0);
                        $optionId = $unit['opcao']['id'] ?? null;
                        $sizeId = $unit['tamanho']['id'] ?? null;
                        $optionName = $unit['opcao']['descricao'] ?? null;

                        $variants[] = [
                            'key'         => $key,
                            'option_id'   => $optionId,
                            'size_id'     => $sizeId,
                            'option_name' => $optionName,
                            'stock'       => $stock,
                        ];
                    }
                }
            }
        }

        // Método 2: Fallback por regex nos blocos de grade
        if (empty($variants)) {
            preg_match_all(
                '/"opcao":\{"id":"(\d+)","descricao":"([^"]+)"[^}]*\},"tamanho":\{"id":"(\d+)"[^}]*\}[^}]*"estoque":"(\d+)"/s',
                $html,
                $matches,
                PREG_SET_ORDER,
            );

            if ($matches) {
                $signals[] = 'grade_regex_fallback';
                $seen = [];
                foreach ($matches as $match) {
                    $key = $match[1] . '/' . $match[3];
                    // Pega apenas a primeira ocorrência de cada chave
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    $variants[] = [
                        'key'         => $key,
                        'option_id'   => $match[1],
                        'size_id'     => $match[3],
                        'option_name' => $match[2],
                        'stock'       => (int) $match[4],
                    ];
                }
            }
        }

        if (empty($variants)) {
            // Nenhum dado de estoque encontrado — checar se é página de "avise-me"
            $isAviseme = str_contains($html, 'avisodisponivel') || stripos($html, 'AVISE-ME') !== false;
            if ($isAviseme) {
                $signals[] = 'avise_me_detected';
                return [
                    'available'  => false,
                    'quantity'   => 0,
                    'confidence' => StockConfidence::HIGH->value,
                    'signals'    => $signals,
                    'variants'   => [],
                ];
            }

            return null;
        }

        $totalStock = array_sum(array_column($variants, 'stock'));
        $available = $totalStock > 0;

        $signals[] = "total_stock:{$totalStock}";
        $signals[] = 'variant_count:' . count($variants);

        return [
            'available'  => $available,
            'quantity'   => $totalStock,
            'confidence' => StockConfidence::HIGH->value,
            'signals'    => $signals,
            'variants'   => $variants,
        ];
    }
}
