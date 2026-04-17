<?php

namespace App\Services\Supplier\Litoral;

use App\Contracts\SupplierAdapterInterface;
use App\Exceptions\SupplierAdapterException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LitoralAdapter implements SupplierAdapterInterface
{
    public const VERSION = '1.0.0';

    private readonly string $baseUrl;
    private readonly array $config;

    public function __construct()
    {
        $this->config  = config('suppliers.adapters.litoral');
        $this->baseUrl = rtrim($this->config['base_url'], '/');
    }

    public function getSlug(): string
    {
        return 'litoral';
    }

    public function getExtractorVersion(): string
    {
        return self::VERSION;
    }

    // ─── Descoberta ──────────────────────────────────────────────

    public function discoverCategories(): array
    {
        $sitemapUrl = $this->baseUrl . $this->config['crawl']['sitemap_urls']['categories'];

        $xml = $this->fetchSitemapXml($sitemapUrl);
        if ($xml === null) {
            return [];
        }

        $categories = [];
        foreach ($xml->url as $entry) {
            $url = (string) $entry->loc;
            $categories[] = [
                'url'     => $url,
                'name'    => $this->inferCategoryNameFromUrl($url),
                'lastmod' => isset($entry->lastmod) ? (string) $entry->lastmod : null,
            ];
        }

        return $categories;
    }

    public function discoverProducts(): array
    {
        $sitemapUrl = $this->baseUrl . $this->config['crawl']['sitemap_urls']['products'];

        $xml = $this->fetchSitemapXml($sitemapUrl);
        if ($xml === null) {
            return [];
        }

        $products = [];
        foreach ($xml->url as $entry) {
            $products[] = [
                'url'     => (string) $entry->loc,
                'lastmod' => isset($entry->lastmod) ? (string) $entry->lastmod : null,
            ];
        }

        return $products;
    }

    // ─── Extração de Produto ─────────────────────────────────────

    public function extractProduct(string $url, string $html): array
    {
        $extractor = $this->makeProductExtractor();

        return $extractor->extract($url, $html);
    }

    // ─── Extração de Categoria ───────────────────────────────────

    public function extractCategoryProducts(string $url, string $html): array
    {
        $extractor = $this->makeCategoryExtractor();

        return $extractor->extract($url, $html);
    }

    // ─── Frete do Fornecedor (opcional) ──────────────────────────

    public function getShippingQuote(string $zipCode, array $items): ?array
    {
        if (! $this->config['shipping']['enabled']) {
            return null;
        }

        // O frete da Litoral depende de sessão de carrinho do site deles.
        // Sem engenharia reversa do endpoint real (que requer análise de rede
        // em navegador), esta integração fica como stub documentado.
        //
        // Quando o endpoint for mapeado via DevTools, preencher aqui:
        // - URL do endpoint
        // - Payload (CEP, produto, quantidade)
        // - Headers/cookies necessários
        // - Formato da resposta
        //
        // REGRA: se depender de token rotativo ou sessão autenticada,
        // NÃO implementar — marcar como não confiável.

        Log::info('[Litoral] Shipping quote requested but endpoint not yet mapped', [
            'zip'   => $zipCode,
            'items' => count($items),
        ]);

        return null;
    }

    // ─── Health Check ────────────────────────────────────────────

    public function healthCheck(): bool
    {
        try {
            $response = Http::timeout(10)
                ->withUserAgent($this->config['crawl']['user_agent'])
                ->get($this->baseUrl);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    // ─── Internals ───────────────────────────────────────────────

    private function fetchSitemapXml(string $url): ?\SimpleXMLElement
    {
        try {
            $response = Http::timeout(config('suppliers.defaults.timeout_seconds', 30))
                ->withUserAgent($this->config['crawl']['user_agent'])
                ->get($url);

            if (! $response->successful()) {
                Log::warning('[Litoral] Sitemap fetch failed', [
                    'url'    => $url,
                    'status' => $response->status(),
                ]);
                return null;
            }

            $body = $response->body();
            // Suprimir warnings de XML malformado
            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($body);
            libxml_use_internal_errors($previous);

            if ($xml === false) {
                Log::warning('[Litoral] Sitemap XML parse failed', ['url' => $url]);
                return null;
            }

            return $xml;
        } catch (\Throwable $e) {
            throw new SupplierAdapterException(
                "Failed to fetch sitemap: {$e->getMessage()}",
                'litoral',
                $url,
                $e,
            );
        }
    }

    private function inferCategoryNameFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if ($path === null) {
            return null;
        }

        $slug = basename($path);

        return Str::headline(str_replace('-', ' ', $slug));
    }

    private function makeProductExtractor(): LitoralProductExtractor
    {
        return new LitoralProductExtractor();
    }

    private function makeCategoryExtractor(): LitoralCategoryExtractor
    {
        return new LitoralCategoryExtractor();
    }
}
