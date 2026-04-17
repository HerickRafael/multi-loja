<?php

namespace App\Services\Supplier\Litoral;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Extrator DOM versionado para páginas de categoria da Litoral.
 *
 * Categorias seguem padrão: /categoria/{slug} ou /categoria/{id}
 * Produtos dentro de categoria possuem links /produto/{id}-{slug}
 * Paginação via ?p={n}
 */
class LitoralCategoryExtractor
{
    public const VERSION = '1.0.0';

    public function extract(string $url, string $html): array
    {
        $dom = new Crawler($html);

        $products = [];

        // Links de produto: /produto/{id}-{slug}
        $dom->filter('a[href*="/produto/"]')->each(function (Crawler $link) use (&$products) {
            $href = $link->attr('href');
            if ($href === null) {
                return;
            }

            // Normalizar URL absoluta
            if (str_starts_with($href, '/')) {
                $href = config('suppliers.adapters.litoral.base_url') . $href;
            }

            // Evitar duplicatas
            $normalized = strtok($href, '?'); // remover querystring
            if ($normalized === false) {
                return;
            }

            // Validar que é realmente um link de produto
            if (! preg_match('/\/produto\/\d+/', $normalized)) {
                return;
            }

            $name = trim($link->text());

            $products[$normalized] = [
                'url'  => $normalized,
                'name' => $name !== '' ? $name : null,
            ];
        });

        return array_values($products);
    }

    /**
     * Detecta se a página de categoria tem paginação e retorna URLs de próximas páginas.
     */
    public function extractPaginationUrls(string $url, string $html): array
    {
        $dom   = new Crawler($html);
        $pages = [];

        // Padrão observado: links com ?p={n}
        $dom->filter('a[href*="?p="], a[href*="&p="]')->each(function (Crawler $link) use (&$pages) {
            $href = $link->attr('href');
            if ($href !== null) {
                if (str_starts_with($href, '/')) {
                    $href = config('suppliers.adapters.litoral.base_url') . $href;
                }
                $pages[$href] = $href;
            }
        });

        return array_values($pages);
    }
}
