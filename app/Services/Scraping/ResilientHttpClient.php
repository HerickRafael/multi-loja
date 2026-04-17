<?php

namespace App\Services\Scraping;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * HTTP client resiliente com:
 * - Rotação de User-Agent (com headers consistentes)
 * - Rotação de proxy
 * - Rate limiting por domínio via Redis token bucket
 * - Retry automático com proxy diferente em 403/429
 */
class ResilientHttpClient
{
    private const RATE_LIMIT_PREFIX = 'multiloja:ratelimit:';

    public function __construct(
        private readonly UserAgentPool $userAgentPool,
        private readonly ProxyManager $proxyManager,
    ) {}

    /**
     * Faz uma requisição GET resiliente.
     *
     * @param  string  $url     URL alvo
     * @param  int     $timeout Timeout em segundos
     * @param  int     $maxRetries Número máximo de retries
     * @return Response
     *
     * @throws \RuntimeException Se todas as tentativas falharem
     */
    public function get(string $url, int $timeout = 15, int $maxRetries = 2): Response
    {
        $domain = parse_url($url, PHP_URL_HOST) ?: 'unknown';
        $this->waitForRateLimit($domain);

        $lastException = null;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $proxy = $this->proxyManager->getProxy();
            $headers = $this->userAgentPool->getHeaders();

            try {
                $options = [
                    'allow_redirects' => [
                        'max' => 10,
                        'track_redirects' => true,
                    ],
                ];

                if ($proxy !== null) {
                    $options['proxy'] = $proxy;
                }

                $request = Http::timeout($timeout)
                    ->withHeaders($headers)
                    ->withOptions($options);

                $response = $request->get($url);

                // Success
                if ($response->successful()) {
                    if ($proxy !== null) {
                        $this->proxyManager->reportSuccess($proxy);
                    }
                    $this->recordRequest($domain);
                    return $response;
                }

                // Blocked — retry with different proxy
                if (in_array($response->status(), [403, 429, 503])) {
                    if ($proxy !== null) {
                        $this->proxyManager->reportFailure($proxy);
                    }

                    Log::warning('[ResilientHttp] Blocked response, retrying', [
                        'url' => $url,
                        'status' => $response->status(),
                        'attempt' => $attempt + 1,
                    ]);

                    // Brief delay before retry
                    $delay = (int) (500 * (2 ** $attempt) + random_int(0, 200));
                    usleep($delay * 1000);
                    continue;
                }

                // Other HTTP errors — return as-is
                $this->recordRequest($domain);
                return $response;

            } catch (\Throwable $e) {
                $lastException = $e;

                if ($proxy !== null) {
                    $this->proxyManager->reportFailure($proxy);
                }

                Log::warning('[ResilientHttp] Request failed, retrying', [
                    'url' => $url,
                    'error' => $e->getMessage(),
                    'attempt' => $attempt + 1,
                ]);

                $delay = (int) (500 * (2 ** $attempt) + random_int(0, 200));
                usleep($delay * 1000);
            }
        }

        throw new \RuntimeException(
            "All {$maxRetries} retries exhausted for {$url}: "
            . ($lastException?->getMessage() ?? 'Unknown error')
        );
    }

    /**
     * Rate limit: espera se necessário para respeitar requests/minuto por domínio.
     */
    private function waitForRateLimit(string $domain): void
    {
        $maxPerMinute = (int) config('scraping.rate_limits.' . $domain,
            config('scraping.default_rate_limit', 30)
        );

        $key = self::RATE_LIMIT_PREFIX . $domain;

        try {
            $current = (int) Redis::get($key);

            if ($current >= $maxPerMinute) {
                $ttl = Redis::ttl($key);
                if ($ttl > 0) {
                    // Add jitter to avoid thundering herd
                    $sleepMs = ($ttl * 1000) + random_int(100, 500);
                    usleep($sleepMs * 1000);
                }
            }
        } catch (\Throwable) {
            // Redis unavailable — proceed without rate limit
        }
    }

    private function recordRequest(string $domain): void
    {
        $key = self::RATE_LIMIT_PREFIX . $domain;

        try {
            $pipe = Redis::pipeline();
            $pipe->incr($key);
            $pipe->expire($key, 60); // Reset counter every minute
            $pipe->execute();
        } catch (\Throwable) {
            // Redis unavailable — ignore
        }
    }
}
