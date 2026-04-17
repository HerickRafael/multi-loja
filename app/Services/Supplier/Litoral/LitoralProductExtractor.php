<?php

namespace App\Services\Supplier\Litoral;

use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Extrator DOM versionado para páginas de produto da Litoral.
 *
 * Baseado na análise real do HTML de litoralmodaintima.com.br feita em abril/2026.
 * Plataforma: Livexa (e-commerce). O HTML possui padrão consistente.
 *
 * Sinais de produto disponível:
 *   - Botão "COMPRAR" visível
 *   - Seletor de quantidade "- 1 +"
 *
 * Sinais de produto indisponível:
 *   - Botão "AVISE-ME" no lugar de COMPRAR
 *   - Link para /ajax/produto.php?act=avisodisponiveltodasunidades
 *
 * Dados extraídos do DOM:
 *   - Nome (h1)
 *   - Cod, Ref (texto near metadata)
 *   - Fornecedor/marca (link para /fornecedor/)
 *   - Preço cheio, pix, boleto, cartão, parcelamento
 *   - Categorias (breadcrumb)
 *   - Imagens (galeria)
 *   - Descrição
 */
class LitoralProductExtractor
{
    public const VERSION = '1.1.0';

    public function extract(string $url, string $html): array
    {
        $dom = new Crawler($html);
        $structuredData = $this->extractStructuredProductData($dom);

        $name          = $this->extractName($dom, $structuredData);
        $price         = $this->extractPrice($dom, $structuredData);
        $stock         = $this->extractStock($dom, $structuredData);
        $code          = $this->extractMeta($dom, 'Cod');
        $ref           = $this->extractMeta($dom, 'Ref');
        $brand         = $this->extractBrand($dom, $structuredData);
        $category      = $this->extractCategory($dom);
        $description   = $this->extractDescription($dom, $structuredData);
        $images        = $this->extractImages($dom, $structuredData);
        $externalId    = $this->extractExternalIdFromUrl($url) ?? $this->extractExternalIdFromHtml($html);
        $isValidProductPage = $this->isValidProductPage($html, $structuredData);

        // Rich variations: prefer Livexa inline JSON (has friendly names), fallback to JSON-LD
        $variations    = $this->extractVariationsFromDom($html, $externalId)
                  ?? $this->extractVariations($structuredData);
        $variations    = $this->normalizeVariationSkus($variations, $externalId);

        $contentHash = md5(json_encode([$name, $price, $stock, $code, $ref]));

        return [
            'name'              => $name,
            'slug'              => Str::slug($name),
            'external_id'       => $externalId,
            'supplier_code'     => $code,
            'supplier_ref'      => $ref,
            'brand'             => $brand,
            'description'       => $description,
            'category_slug'     => $category['slug'],
            'category_name'     => $category['name'],
            'images'            => $images,
            'variations'        => $variations,
            'price'             => $price,
            'stock'             => $stock,
            'is_valid_product_page' => $isValidProductPage,
            'content_hash'      => $contentHash,
            'extractor_version' => self::VERSION,
        ];
    }

    public function isValidProductPage(string $html, ?array $structuredData = null): bool
    {
        if ($this->extractExternalIdFromHtml($html) !== null) {
            return true;
        }

        if (preg_match('/class="productId"\s+value="\d+"/i', $html)) {
            return true;
        }

        if ($structuredData !== null) {
            return true;
        }

        try {
            $dom = new Crawler($html);

            return $this->extractStructuredProductData($dom) !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    // ─── Nome ────────────────────────────────────────────────────

    private function extractName(Crawler $dom, ?array $structuredData): string
    {
        $structuredName = trim((string) ($structuredData['name'] ?? ''));
        if ($structuredName !== '') {
            return $structuredName;
        }

        $node = $dom->filter('h1');

        return $node->count() > 0 ? trim($node->first()->text()) : 'Produto sem nome';
    }

    // ─── Preço ───────────────────────────────────────────────────

    private function extractPrice(Crawler $dom, ?array $structuredData): array
    {
        $result = [
            'full'              => 0.0,
            'pix'               => null,
            'boleto'            => null,
            'card'              => null,
            'installments'      => null,
            'installment_value' => null,
        ];

        $offer = $this->extractPrimaryOffer($structuredData);
        if ($offer !== null && isset($offer['price'])) {
            $result['full'] = (float) $offer['price'];
            $result['card'] = (float) $offer['price'];
        }

        $bodyText = $dom->filter('body')->text();

        if ($result['full'] <= 0 && preg_match('/R\$\s*([\d.,]+)/', $bodyText, $m)) {
            $result['full'] = $this->parseBrl($m[1]);
            $result['card'] = $result['full'];
        }

        // PIX price: prefer DOM selector #valorDe (main product), fall back to body text
        $pixExtracted = false;
        $valorDe = $dom->filter('#valorDe');
        if ($valorDe->count() > 0) {
            $valorDeText = $valorDe->first()->text();
            if (preg_match('/R\$\s*([\d.,]+)/', $valorDeText, $m)) {
                $result['pix'] = $this->parseBrl($m[1]);
                $pixExtracted = true;
            }
        }
        if (! $pixExtracted && preg_match('/R\$\s*([\d.,]+)\s*no\s*pix/i', $bodyText, $m)) {
            $result['pix'] = $this->parseBrl($m[1]);
        }

        // Boleto price: prefer DOM selector .billet-price (main product), fall back to body text
        $boletoExtracted = false;
        $billetNode = $dom->filter('.billet-price');
        if ($billetNode->count() > 0) {
            $billetText = $billetNode->first()->text();
            if (preg_match('/R\$\s*([\d.,]+)/', $billetText, $m)) {
                $result['boleto'] = $this->parseBrl($m[1]);
                $boletoExtracted = true;
            }
        }
        if (! $boletoExtracted && preg_match('/(?:boleto\s*R\$\s*([\d.,]+)|R\$\s*([\d.,]+)\s*(?:no\s*)?boleto)/i', $bodyText, $m)) {
            $result['boleto'] = $this->parseBrl($m[1] !== '' ? $m[1] : $m[2]);
        }

        if (preg_match('/(\d+)x\s*de\s*R\$\s*([\d.,]+)/i', $bodyText, $m)) {
            $result['installments']      = (int) $m[1];
            $result['installment_value'] = $this->parseBrl($m[2]);
        }

        return $result;
    }

    // ─── Estoque ─────────────────────────────────────────────────

    private function extractStock(Crawler $dom, ?array $structuredData): array
    {
        $signals = [];
        $bodyText = $dom->filter('body')->text();

        $structuredAvailability = $this->extractStructuredAvailability($structuredData);

        if ($structuredAvailability !== null) {
            $signals[] = "structured_availability:{$structuredAvailability}";
        }

        $available  = $structuredAvailability !== 'out_of_stock';
        $confidence = $structuredAvailability === null ? 'medium' : 'high';

        $hasBuyButton = false;
        $dom->filter('button, input[type="submit"], a')->each(function (Crawler $node) use (&$hasBuyButton) {
            $text = trim($node->text(''));
            if ($text === '') {
                $text = trim((string) ($node->attr('value') ?? ''));
            }

            if (str_contains(Str::upper($text), 'COMPRAR')) {
                $hasBuyButton = true;
            }
        });

        if ($hasBuyButton) {
            $signals[] = 'buy_button_present';
        }

        if ($dom->filter('a[href*="avisodisponivel"]')->count() > 0 || stripos($bodyText, 'AVISE-ME') !== false) {
            $signals[] = 'avise_me_present';
        }

        $hasQtySelector = $dom->filter('input[type="number"], .qty-selector, .product-qty');
        if ($hasQtySelector->count() > 0) {
            $signals[] = 'qty_selector_present';
        }

        $quantityObserved = null;

        // Try to find stock quantity in specific DOM elements (not full body text)
        $stockSelectors = ['.product-stock', '.stock-info', '.estoque', '#product-stock', '[data-stock]'];
        foreach ($stockSelectors as $sel) {
            if ($dom->filter($sel)->count() > 0) {
                $stockText = $dom->filter($sel)->first()->text('');
                if (preg_match('/(\d+)\s*(?:un|peça|item|disponíve|em\s+estoque)/iu', $stockText, $m)) {
                    $quantityObserved = (int) $m[1];
                    $signals[] = "visible_qty:{$quantityObserved}";
                    break;
                }
            }
        }

        // Fallback: look for "Estoque: X" or "X unidades" patterns near stock-related keywords
        if ($quantityObserved === null && preg_match('/(?:estoque|disponíve|unidades?\s*disponíve)[^\d]{0,20}(\d+)/iu', $bodyText, $m)) {
            $qty = (int) $m[1];
            if ($qty > 0 && $qty < 10000) {
                $quantityObserved = $qty;
                $signals[] = "visible_qty:{$qty}";
            }
        }

        if ($structuredAvailability === null) {
            if (in_array('avise_me_present', $signals, true)) {
                $available = false;
                $confidence = 'high';
            } elseif ($hasBuyButton) {
                $available = true;
                $confidence = $quantityObserved !== null ? 'high' : 'medium';
            } else {
                $available = false;
                $confidence = 'low';
            }
        } elseif (! $available && $hasBuyButton) {
            $signals[] = 'buy_button_conflicts_with_structured_data';
        }

        if (in_array('avise_me_present', $signals, true) && $structuredAvailability === null) {
            $available  = false;
            $confidence = 'high';
        }

        return [
            'available'  => $available,
            'quantity'   => $quantityObserved,
            'confidence' => $confidence,
            'signals'    => $signals,
        ];
    }

    // ─── Metadata ────────────────────────────────────────────────

    private function extractMeta(Crawler $dom, string $label): ?string
    {
        $bodyText = $dom->filter('body')->text();

        if (preg_match('/' . preg_quote($label, '/') . ':\s*(\S+)/i', $bodyText, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function extractBrand(Crawler $dom, ?array $structuredData): ?string
    {
        $structuredBrand = trim((string) (($structuredData['brand']['name'] ?? null) ?: ''));
        if ($structuredBrand !== '') {
            return $structuredBrand;
        }

        $link = $dom->filter('a[href*="/fornecedor/"]');

        return $link->count() > 0 ? trim($link->first()->text()) : null;
    }

    private function extractCategory(Crawler $dom): array
    {
        $breadcrumbs = $dom->filter('a[href*="/categoria/"]');

        if ($breadcrumbs->count() > 0) {
            $node = $breadcrumbs->last();
            $href = $node->attr('href');
            $path = parse_url($href, PHP_URL_PATH);

            return [
                'slug' => $path ? basename($path) : null,
                'name' => $this->normalizeText($node->text('')) ?: null,
            ];
        }

        return [
            'slug' => null,
            'name' => null,
        ];
    }

    private function extractDescription(Crawler $dom, ?array $structuredData): ?string
    {
        $structuredDescription = $this->normalizeText((string) ($structuredData['description'] ?? ''));
        if ($structuredDescription !== '') {
            return $structuredDescription;
        }

        $desc = $dom->filter('.product-description, .descricao, #descricao');

        if ($desc->count() > 0) {
            return $this->normalizeText($desc->first()->text(''));
        }

        return null;
    }

    private function extractImages(Crawler $dom, ?array $structuredData): array
    {
        $images = [];

        // Primary: gallery container has the best image set (produto + unidade folders)
        $dom->filter('.gallery img')->each(function (Crawler $img) use (&$images) {
            $src = $img->attr('src') ?? $img->attr('data-src') ?? '';
            if ($src !== '' && str_contains($src, 'cdnlive.com.br')) {
                $normalized = $this->normalizeImageUrl($src);
                if ($normalized !== '' && ! in_array($normalized, $images, true)) {
                    $images[] = $normalized;
                }
            }
        });

        if ($images !== []) {
            return $images;
        }

        // Fallback: any product/unit images in the DOM
        $dom->filter('img')->each(function (Crawler $img) use (&$images) {
            $src = $img->attr('src') ?? $img->attr('data-src') ?? '';
            if ($src !== '' && str_contains($src, 'cdnlive.com.br') && preg_match('/uploads\/102\/(produto|unidade)\//', $src)) {
                $normalized = $this->normalizeImageUrl($src);
                if ($normalized !== '' && ! in_array($normalized, $images, true)) {
                    $images[] = $normalized;
                }
            }
        });

        if ($images !== []) {
            return $images;
        }

        // Last resort: JSON-LD structured data
        return $this->extractStructuredImages($structuredData);
    }

    /**
     * Normalize CDN image URL to 1000x1000 zoom resolution.
     */
    private function normalizeImageUrl(string $src): string
    {
        // Ensure protocol
        if (str_starts_with($src, '//')) {
            $src = 'https:' . $src;
        }

        // Normalize to 1000x1000 zoom resolution
        $src = preg_replace('/\/\d+x\d+\//', '/1000x1000/', $src);

        return $src;
    }

    /**
     * Extract rich variations from Livexa's inline "unidades" JSON (the real source of friendly names).
     *
     * The Livexa platform embeds a JSON object like:
     *   "unidades":{"63/2":{"opcao":{"id":"63","descricao":"AMARULA","imagem":"//cdn..."},"tamanho":{"id":"2","descricao":"U"},...}}
     *
     * SKU pattern: {productExternalId}-{opcaoId}-{tamanhoId}  (e.g. "5881-63-2")
     */
    public function extractVariationsFromDom(string $html, ?string $externalId): ?array
    {
        $needle = '"unidades":{';
        $pos = strpos($html, $needle);
        if ($pos === false) {
            return null;
        }

        // Extract balanced JSON object after "unidades":
        $jsonStart = $pos + strlen($needle) - 1; // include the opening {
        $depth = 0;
        $inStr = false;
        $esc = false;
        $jsonEnd = $jsonStart;

        for ($i = $jsonStart; $i < min(strlen($html), $jsonStart + 100000); $i++) {
            $c = $html[$i];
            if ($esc) { $esc = false; continue; }
            if ($c === '\\') { $esc = true; continue; }
            if ($c === '"') { $inStr = ! $inStr; continue; }
            if ($inStr) { continue; }
            if ($c === '{') { $depth++; }
            if ($c === '}') {
                $depth--;
                if ($depth === 0) { $jsonEnd = $i; break; }
            }
        }

        $unidades = json_decode(substr($html, $jsonStart, $jsonEnd - $jsonStart + 1), true);
        if (! is_array($unidades) || empty($unidades)) {
            return null;
        }

        $variations = [];
        $position = 0;

        foreach ($unidades as $key => $unit) {
            if (! is_array($unit)) { continue; }

            $opcao  = $unit['opcao'] ?? [];
            $tamanho = $unit['tamanho'] ?? [];

            $optId  = (string) ($opcao['id'] ?? '');
            $tamId  = (string) ($tamanho['id'] ?? '');
            $optName = trim((string) ($opcao['descricao'] ?? ''));
            $tamName = trim((string) ($tamanho['descricao'] ?? ''));

            // Build SKU: {externalId}-{optId}-{tamId}
            $sku = $externalId ? "{$externalId}-{$optId}-{$tamId}" : "{$optId}-{$tamId}";

            // Build friendly name
            $name = $optName;
            if ($tamName !== '' && $tamName !== 'U') {
                $name = $name !== '' ? "{$optName} - {$tamName}" : $tamName;
            }
            if ($name === '') {
                $name = $sku;
            }

            // Image (normalize to 1000x1000)
            $imageUrl = null;
            $rawImg = (string) ($opcao['imagem'] ?? '');
            if ($rawImg !== '') {
                $imageUrl = $this->normalizeImageUrl($rawImg);
            }

            // Price ("R$ 46,50" → 46.50)
            $price = null;
            $priceStr = (string) ($unit['por'] ?? '');
            if ($priceStr !== '' && $priceStr !== 'R$ 0,00') {
                $price = $this->parseBrl(str_replace('R$ ', '', $priceStr));
                if ($price <= 0) { $price = null; }
            }

            // Stock
            $stock = (int) ($unit['estoque'] ?? 0);
            $controlsStock = ($unit['controlaEstoque'] ?? '0') === '1';
            $available = ! $controlsStock || $stock > 0;

            $variations[] = [
                'sku'       => $sku,
                'name'      => $name,
                'image'     => $imageUrl,
                'price'     => $price,
                'available' => $available,
                'stock'     => $controlsStock ? $stock : null,
            ];

            $position++;
        }

        return $variations !== [] ? $variations : null;
    }

    private function extractVariations(?array $structuredData): ?array
    {
        $variations = [];
        $seenSkus = [];

        foreach (($structuredData['hasVariant'] ?? []) as $variant) {
            if (! is_array($variant)) {
                continue;
            }

            $sku  = trim((string) ($variant['sku'] ?? ''));
            $name = trim((string) ($variant['name'] ?? ''));

            if ($sku === '' && $name === '') {
                continue;
            }

            // Deduplicate by sku
            $key = $sku !== '' ? $sku : $name;
            if (isset($seenSkus[$key])) {
                continue;
            }
            $seenSkus[$key] = true;

            // Extract first image and normalize to 1000x1000
            $imageUrl = null;
            $variantImages = (array) ($variant['image'] ?? []);
            foreach ($variantImages as $img) {
                if (is_string($img) && $img !== '') {
                    $imageUrl = $this->normalizeImageUrl(stripslashes($img));
                    break;
                }
            }

            // Extract offer data (price, availability)
            $offer = $variant['offers'] ?? null;
            if (is_array($offer) && array_is_list($offer)) {
                $offer = $offer[0] ?? null;
            }

            $price = null;
            $available = true;

            if (is_array($offer)) {
                $price = isset($offer['price']) ? (float) $offer['price'] : null;
                $availability = Str::lower((string) ($offer['availability'] ?? ''));
                if (str_contains($availability, 'outofstock')) {
                    $available = false;
                }
            }

            $variations[] = [
                'sku'       => $sku !== '' ? $sku : null,
                'name'      => $name !== '' ? $name : $sku,
                'image'     => $imageUrl,
                'price'     => $price,
                'available' => $available,
            ];
        }

        return $variations !== [] ? $variations : null;
    }

    // ─── Helpers ─────────────────────────────────────────────────

    public function extractExternalIdFromUrl(string $url): ?string
    {
        // Padrão: /produto/17782-slug-do-produto
        $path = parse_url($url, PHP_URL_PATH);
        if ($path && preg_match('/\/produto\/(\d+)/', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    public function extractExternalIdFromHtml(string $html): ?string
    {
        $patterns = [
            '/class="productId"\s+value="(\d+)"/i',
            '/["\']productGroupID["\']\s*:\s*["\'](\d+)["\']/i',
            '/["\']sku["\']\s*:\s*["\'](\d+)["\']/i',
            '/["\']sku["\']\s*:\s*["\'](\d+)-\d+-\d+["\']/i',
            '/["\']@id["\']\s*:\s*["\']https?:\/\/[^"\']*\/produto\/(\d+)-[^"\']*#product["\']/i',
            '/\bproduto=(\d+)\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    public function normalizeVariationSkus(?array $variations, ?string $externalId): ?array
    {
        if (! is_array($variations) || $variations === [] || ! $externalId) {
            return $variations;
        }

        return array_map(function ($variation) use ($externalId) {
            if (is_string($variation)) {
                return $this->normalizeVariationSku($variation, $externalId);
            }

            if (! is_array($variation)) {
                return $variation;
            }

            if (isset($variation['sku']) && is_string($variation['sku'])) {
                $variation['sku'] = $this->normalizeVariationSku($variation['sku'], $externalId);
            }

            return $variation;
        }, $variations);
    }

    public function normalizeVariationSku(string $sku, string $externalId): string
    {
        $sku = trim($sku);

        if ($sku === '') {
            return $sku;
        }

        if (preg_match('/^\d+-\d+$/', $sku)) {
            return "{$externalId}-{$sku}";
        }

        return $sku;
    }

    private function parseBrl(string $value): float
    {
        // "1.234,56" → 1234.56
        $cleaned = str_replace('.', '', $value);
        $cleaned = str_replace(',', '.', $cleaned);

        return (float) $cleaned;
    }

    private function extractStructuredProductData(Crawler $dom): ?array
    {
        $nodes = [];

        foreach ($dom->filter('script[type="application/ld+json"]') as $script) {
            $json = trim((string) $script->textContent);
            if ($json === '') {
                continue;
            }

            $decoded = json_decode($json, true);
            if (! is_array($decoded)) {
                continue;
            }

            $nodes = [...$nodes, ...$this->flattenStructuredData($decoded)];
        }

        foreach ($nodes as $node) {
            $type = $node['@type'] ?? null;
            $types = is_array($type) ? $type : [$type];

            foreach ($types as $candidateType) {
                if ($candidateType === 'Product') {
                    return $node;
                }
            }
        }

        return null;
    }

    private function flattenStructuredData(array $data): array
    {
        $nodes = [];

        if (array_is_list($data)) {
            foreach ($data as $item) {
                if (is_array($item)) {
                    $nodes = [...$nodes, ...$this->flattenStructuredData($item)];
                }
            }

            return $nodes;
        }

        $nodes[] = $data;

        foreach (['@graph', 'hasVariant'] as $childKey) {
            $child = $data[$childKey] ?? null;
            if (! is_array($child)) {
                continue;
            }

            foreach ($child as $item) {
                if (is_array($item)) {
                    $nodes = [...$nodes, ...$this->flattenStructuredData($item)];
                }
            }
        }

        return $nodes;
    }

    private function extractPrimaryOffer(?array $structuredData): ?array
    {
        $offers = $structuredData['offers'] ?? null;

        if (! is_array($offers)) {
            return null;
        }

        if (array_is_list($offers)) {
            return isset($offers[0]) && is_array($offers[0]) ? $offers[0] : null;
        }

        return $offers;
    }

    private function extractStructuredAvailability(?array $structuredData): ?string
    {
        $offer = $this->extractPrimaryOffer($structuredData);
        $availability = Str::lower((string) ($offer['availability'] ?? ''));

        if ($availability === '') {
            return null;
        }

        if (str_contains($availability, 'instock')) {
            return 'in_stock';
        }

        if (str_contains($availability, 'outofstock')) {
            return 'out_of_stock';
        }

        return 'unknown';
    }

    private function extractStructuredImages(?array $structuredData): array
    {
        if (! is_array($structuredData)) {
            return [];
        }

        $images = [];

        foreach ((array) ($structuredData['image'] ?? []) as $image) {
            if (is_string($image) && $image !== '') {
                $images[] = stripslashes($image);
            }
        }

        foreach ((array) ($structuredData['hasVariant'] ?? []) as $variant) {
            if (! is_array($variant)) {
                continue;
            }

            foreach ((array) ($variant['image'] ?? []) as $image) {
                if (is_string($image) && $image !== '') {
                    $images[] = stripslashes($image);
                }
            }
        }

        return array_values(array_unique($images));
    }

    private function normalizeText(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
