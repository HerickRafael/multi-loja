<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\Supplier\Litoral\LitoralStockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncStockCommand extends Command
{
    protected $signature = 'multiloja:sync-stock
        {supplier : Slug do fornecedor (ex: litoral)}
        {--product= : ID externo de um produto específico}
        {--limit=0 : Limite de produtos a processar (0 = todos)}
        {--delay=500 : Delay entre requisições em ms}';

    protected $description = 'Sincroniza estoque em tempo real com o fornecedor via scraping';

    public function handle(): int
    {
        ini_set('memory_limit', '512M');

        $slug = $this->argument('supplier');

        if ($slug !== 'litoral') {
            $this->error("Fornecedor '{$slug}' não suporta sync de estoque.");
            return self::FAILURE;
        }

        $supplier = Supplier::where('slug', $slug)->first();
        if (! $supplier) {
            $this->error("Fornecedor '{$slug}' não encontrado.");
            return self::FAILURE;
        }

        $stockService = app(LitoralStockService::class);
        $delay = max(200, (int) $this->option('delay'));
        $limit = max(0, (int) $this->option('limit'));
        $specificProduct = $this->option('product');

        $query = Product::where('supplier_id', $supplier->id)
            ->where('active', true)
            ->orderBy('id');

        if ($specificProduct) {
            $query->where('external_id', $specificProduct);
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $totalCount = (clone $query)->count();

        if ($totalCount === 0) {
            $this->warn('Nenhum produto encontrado.');
            return self::SUCCESS;
        }

        $this->info("Sincronizando estoque de {$totalCount} produtos...");
        $bar = $this->output->createProgressBar($totalCount);
        $bar->start();

        $stats = ['success' => 0, 'failed' => 0, 'in_stock' => 0, 'out_of_stock' => 0];
        $processed = 0;

        $query->chunk(100, function ($products) use ($stockService, $delay, $limit, &$stats, &$processed, $bar) {
            foreach ($products as $product) {
                if ($limit > 0 && $processed >= $limit) {
                    return false;
                }

                try {
                    $snapshot = $stockService->syncProductInventory($product);

                    if ($snapshot) {
                        $stats['success']++;
                        if ($snapshot->available) {
                            $stats['in_stock']++;
                        } else {
                            $stats['out_of_stock']++;
                        }
                    } else {
                        $this->deactivateIfInvalidProductUrl($product);
                        $stats['failed']++;
                    }
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->newLine();
                    $this->warn("Erro no produto {$product->external_id}: {$e->getMessage()}");
                }

                $bar->advance();
                $processed++;

                // Rate limiting
                usleep($delay * 1000);
            }

            // Free memory between chunks
            gc_collect_cycles();
        });

        $bar->finish();
        $this->newLine(2);

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Processados', $stats['success'] + $stats['failed']],
                ['Sucesso', $stats['success']],
                ['Falhas', $stats['failed']],
                ['Em estoque', $stats['in_stock']],
                ['Sem estoque', $stats['out_of_stock']],
            ],
        );

        return self::SUCCESS;
    }

    private function deactivateIfInvalidProductUrl(Product $product): void
    {
        if (! $product->active || ! is_string($product->url) || trim($product->url) === '') {
            return;
        }

        try {
            $response = Http::timeout(15)
                ->withUserAgent('MultilojaBot/1.0')
                ->withHeaders([
                    'Accept' => 'text/html,application/xhtml+xml',
                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                ])
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 10,
                        'track_redirects' => true,
                    ],
                ])
                ->get($product->url);

            $effectiveUri = method_exists($response, 'effectiveUri') ? $response->effectiveUri() : null;
            $effectiveUrl = $effectiveUri ? (string) $effectiveUri : $product->url;

            if (! $response->successful() || $this->isUnsupportedRedirectTarget($effectiveUrl)) {
                $product->active = false;
                $product->save();
            }
        } catch (\Throwable) {
            // O comando principal já contabiliza falha de estoque; não precisa quebrar o fluxo.
        }
    }

    private function isUnsupportedRedirectTarget(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return false;
        }

        $normalizedPath = '/' . ltrim($path, '/');

        return $normalizedPath === '/404'
            || str_starts_with($normalizedPath, '/fornecedor/');
    }
}
