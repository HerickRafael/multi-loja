<?php
require '/app/vendor/autoload.php';
$app = require_once '/app/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$extractor = new \App\Services\Supplier\Litoral\LitoralProductExtractor();

// Test with a product that has multiple images on the real site
$url = 'https://www.litoralmodaintima.com.br/produto/17841-cinta-liga-chantal-2-pcs-diamantes';
echo "Fetching: {$url}\n";

$html = \Illuminate\Support\Facades\Http::timeout(30)
    ->withUserAgent('MultilojaBot/1.0')
    ->get($url)
    ->body();

echo "HTML size: " . strlen($html) . " bytes\n";

$data = $extractor->extract($url, $html);
echo "\nImages found: " . count($data['images']) . "\n";
foreach ($data['images'] as $i => $img) {
    echo "  [{$i}] {$img}\n";
}

echo "\nVariations found: " . count($data['variations'] ?? []) . "\n";
foreach (($data['variations'] ?? []) as $i => $v) {
    echo "  [{$i}] {$v}\n";
    if ($i >= 5) { echo "  ...\n"; break; }
}

// Also test with the bra product
$url2 = 'https://www.litoralmodaintima.com.br/produto/13683-sutia-de-amamentacao-canelado-com-bojo-e-base-larga-hangar';
echo "\n\nFetching: {$url2}\n";
$html2 = \Illuminate\Support\Facades\Http::timeout(30)
    ->withUserAgent('MultilojaBot/1.0')
    ->get($url2)
    ->body();

$data2 = $extractor->extract($url2, $html2);
echo "Images found: " . count($data2['images']) . "\n";
foreach ($data2['images'] as $i => $img) {
    echo "  [{$i}] {$img}\n";
}
