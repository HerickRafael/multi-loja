<?php

namespace App\Services\Scraping;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Gerenciador de proxies com health tracking.
 *
 * Suporta lista configurável via env var ou config, com report de falha/sucesso
 * e remoção automática temporária de proxies que falham.
 */
class ProxyManager
{
    private array $proxies = [];
    private const REDIS_COOLDOWN_PREFIX = 'multiloja:proxy:cooldown:';
    private const COOLDOWN_SECONDS = 300; // 5 min cooldown after failure

    public function __construct()
    {
        $this->loadProxies();
    }

    /**
     * Retorna um proxy aleatório (ou null se nenhum disponível/configurado).
     */
    public function getProxy(?string $tier = null): ?string
    {
        $available = $this->getAvailableProxies($tier);

        if (empty($available)) {
            return null;
        }

        return $available[array_rand($available)]['url'];
    }

    /**
     * Reporta falha de um proxy (coloca em cooldown temporário).
     */
    public function reportFailure(string $proxyUrl): void
    {
        $key = self::REDIS_COOLDOWN_PREFIX . md5($proxyUrl);

        try {
            Redis::setex($key, self::COOLDOWN_SECONDS, now()->timestamp);
        } catch (\Throwable) {
            // Redis unavailable — ignore
        }

        Log::warning('[ProxyManager] Proxy failure reported', [
            'proxy' => $this->maskProxy($proxyUrl),
        ]);
    }

    /**
     * Reporta sucesso de um proxy.
     */
    public function reportSuccess(string $proxyUrl): void
    {
        $key = self::REDIS_COOLDOWN_PREFIX . md5($proxyUrl);

        try {
            Redis::del($key);
        } catch (\Throwable) {
            // Redis unavailable — ignore
        }
    }

    /**
     * Verifica se há proxies configurados.
     */
    public function hasProxies(): bool
    {
        return ! empty($this->proxies);
    }

    /**
     * Retorna contagem de proxies disponíveis.
     */
    public function availableCount(?string $tier = null): int
    {
        return count($this->getAvailableProxies($tier));
    }

    private function getAvailableProxies(?string $tier): array
    {
        $proxies = $this->proxies;

        if ($tier !== null) {
            $proxies = array_filter($proxies, fn ($p) => ($p['tier'] ?? 'datacenter') === $tier);
        }

        // Filter out proxies in cooldown
        return array_filter($proxies, function ($proxy) {
            $key = self::REDIS_COOLDOWN_PREFIX . md5($proxy['url']);
            try {
                return ! Redis::exists($key);
            } catch (\Throwable) {
                return true; // If Redis is down, assume proxy is fine
            }
        });
    }

    private function loadProxies(): void
    {
        // From config
        $configProxies = config('scraping.proxies', []);
        foreach ($configProxies as $proxy) {
            if (! empty($proxy['url'])) {
                $this->proxies[] = $proxy;
            }
        }

        // From env var (comma-separated URLs)
        $envProxies = config('scraping.proxy_urls', '');
        if ($envProxies !== '' && $envProxies !== null) {
            foreach (explode(',', $envProxies) as $url) {
                $url = trim($url);
                if ($url !== '') {
                    $this->proxies[] = ['url' => $url, 'tier' => 'datacenter'];
                }
            }
        }
    }

    private function maskProxy(string $url): string
    {
        $parsed = parse_url($url);
        $host = $parsed['host'] ?? 'unknown';

        return ($parsed['scheme'] ?? 'http') . '://' . substr($host, 0, 4) . '***';
    }
}
