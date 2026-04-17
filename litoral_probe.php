<?php
$ch = curl_init("https://www.litoralmodaintima.com.br/gems-sticker-adesivo-brilhoso-para-seios-vibe-toys");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_COOKIEJAR => "/tmp/litoral.txt",
    CURLOPT_COOKIEFILE => "/tmp/litoral.txt",
    CURLOPT_USERAGENT => "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36",
    CURLOPT_HTTPHEADER => ["Accept: text/html", "Accept-Language: pt-BR,pt;q=0.9"],
]);
$html = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Status: $code, Length: " . strlen($html) . "\n";
preg_match_all("/calcul[a-zA-Z]*Frete|frete_url|url_frete|variant_id|product_id/i", $html, $m);
foreach (array_unique($m[0]) as $match) echo "Pattern: $match\n";
preg_match_all('/\/ajax\/[^"]+/', $html, $m2);
foreach (array_unique($m2[0]) as $match) echo "Ajax: $match\n";
file_put_contents("/tmp/litoral_product.html", $html);
echo "Done\n";
