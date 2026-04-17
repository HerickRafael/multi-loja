<?php

namespace App\Contracts;

/**
 * Contrato que todo adapter de fornecedor deve implementar.
 *
 * O adapter encapsula TODA a comunicação com o fornecedor externo.
 * O restante do sistema NUNCA lida com HTML, seletores ou endpoints brutos.
 */
interface SupplierAdapterInterface
{
    /**
     * Slug único do fornecedor.
     */
    public function getSlug(): string;

    /**
     * Descobre URLs de categorias a partir do sitemap ou crawling.
     *
     * @return array<int, array{url: string, name: string|null, lastmod: string|null}>
     */
    public function discoverCategories(): array;

    /**
     * Descobre URLs de produtos a partir do sitemap, categorias ou crawling.
     *
     * @return array<int, array{url: string, lastmod: string|null}>
     */
    public function discoverProducts(): array;

    /**
     * Extrai dados estruturados de uma página de produto.
     *
     * @return array{
     *   name: string,
     *   slug: string,
     *   external_id: string|null,
     *   supplier_code: string|null,
     *   supplier_ref: string|null,
     *   brand: string|null,
     *   description: string|null,
     *   category_slug: string|null,
    *   category_name: string|null,
     *   images: array,
     *   variations: array|null,
     *   price: array{full: float, pix: float|null, boleto: float|null, card: float|null, installments: int|null, installment_value: float|null},
     *   stock: array{available: bool, quantity: int|null, confidence: string, signals: array},
     *   content_hash: string,
     *   extractor_version: string,
     * }
     */
    public function extractProduct(string $url, string $html): array;

    /**
     * Extrai links de produtos de uma página de categoria.
     *
     * @return array<int, array{url: string, name: string|null}>
     */
    public function extractCategoryProducts(string $url, string $html): array;

    /**
     * Tenta obter cotação de frete do fornecedor.
     * Retorna null se não suportado ou indisponível.
     *
     * @return array{service: string, price: float, days: int}[]|null
     */
    public function getShippingQuote(string $zipCode, array $items): ?array;

    /**
     * Retorna a versão atual do extrator DOM.
     */
    public function getExtractorVersion(): string;

    /**
     * Testa a saúde da conexão com o fornecedor.
     */
    public function healthCheck(): bool;
}
