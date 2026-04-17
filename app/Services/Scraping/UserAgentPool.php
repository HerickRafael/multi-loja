<?php

namespace App\Services\Scraping;

/**
 * Pool de User-Agents reais com headers consistentes.
 *
 * Cada UA é retornado com seus headers complementares corretos
 * (Sec-Ch-Ua, Sec-Ch-Ua-Platform, Accept-Language) para evitar
 * inconsistências detectáveis por WAFs.
 */
class UserAgentPool
{
    /**
     * User-Agents atualizados com metadados de consistência.
     * Formato: [ua_string, sec_ch_ua, sec_ch_ua_platform, sec_ch_ua_mobile]
     */
    private const AGENTS = [
        // Chrome Windows
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"', '"Windows"', '?0'],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36', '"Chromium";v="123", "Google Chrome";v="123", "Not-A.Brand";v="99"', '"Windows"', '?0'],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36', '"Chromium";v="122", "Google Chrome";v="122", "Not-A.Brand";v="99"', '"Windows"', '?0'],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36', '"Chromium";v="121", "Google Chrome";v="121", "Not-A.Brand";v="99"', '"Windows"', '?0'],

        // Chrome Mac
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"', '"macOS"', '?0'],
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36', '"Chromium";v="123", "Google Chrome";v="123", "Not-A.Brand";v="99"', '"macOS"', '?0'],
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36', '"Chromium";v="122", "Google Chrome";v="122", "Not-A.Brand";v="99"', '"macOS"', '?0'],

        // Chrome Linux
        ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"', '"Linux"', '?0'],
        ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36', '"Chromium";v="123", "Google Chrome";v="123", "Not-A.Brand";v="99"', '"Linux"', '?0'],

        // Firefox Windows
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:125.0) Gecko/20100101 Firefox/125.0', null, null, null],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:124.0) Gecko/20100101 Firefox/124.0', null, null, null],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:123.0) Gecko/20100101 Firefox/123.0', null, null, null],

        // Firefox Mac
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:125.0) Gecko/20100101 Firefox/125.0', null, null, null],
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:124.0) Gecko/20100101 Firefox/124.0', null, null, null],

        // Firefox Linux
        ['Mozilla/5.0 (X11; Linux x86_64; rv:125.0) Gecko/20100101 Firefox/125.0', null, null, null],
        ['Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:124.0) Gecko/20100101 Firefox/124.0', null, null, null],

        // Safari Mac
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/605.1.15', null, null, null],
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.3 Safari/605.1.15', null, null, null],
        ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15', null, null, null],

        // Edge Windows
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Edg/124.0.0.0', '"Chromium";v="124", "Microsoft Edge";v="124", "Not-A.Brand";v="99"', '"Windows"', '?0'],
        ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36 Edg/123.0.0.0', '"Chromium";v="123", "Microsoft Edge";v="123", "Not-A.Brand";v="99"', '"Windows"', '?0'],

        // Chrome Android Mobile
        ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.6367.82 Mobile Safari/537.36', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"', '"Android"', '?1'],
        ['Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.6367.82 Mobile Safari/537.36', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"', '"Android"', '?1'],
        ['Mozilla/5.0 (Linux; Android 13; SM-A546B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.6312.99 Mobile Safari/537.36', '"Chromium";v="123", "Google Chrome";v="123", "Not-A.Brand";v="99"', '"Android"', '?1'],

        // Safari iOS Mobile
        ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_4_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1', null, null, null],
        ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_3_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.3 Mobile/15E148 Safari/604.1', null, null, null],
    ];

    private const LANGUAGES = [
        'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
        'pt-BR,pt;q=0.9,en;q=0.8',
        'pt-BR,pt;q=0.8,en-US;q=0.5,en;q=0.3',
        'pt-BR;q=0.9,pt;q=0.8',
    ];

    /**
     * Retorna um conjunto completo de headers para uma requisição.
     */
    public function getHeaders(): array
    {
        $agent = self::AGENTS[array_rand(self::AGENTS)];
        $lang = self::LANGUAGES[array_rand(self::LANGUAGES)];

        $headers = [
            'User-Agent' => $agent[0],
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => $lang,
            'Accept-Encoding' => 'gzip, deflate, br',
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
        ];

        // Add Client Hints for Chrome/Edge (not Firefox/Safari)
        if ($agent[1] !== null) {
            $headers['Sec-Ch-Ua'] = $agent[1];
            $headers['Sec-Ch-Ua-Platform'] = $agent[2];
            $headers['Sec-Ch-Ua-Mobile'] = $agent[3];
            $headers['Sec-Fetch-Dest'] = 'document';
            $headers['Sec-Fetch-Mode'] = 'navigate';
            $headers['Sec-Fetch-Site'] = 'none';
            $headers['Sec-Fetch-User'] = '?1';
            $headers['Upgrade-Insecure-Requests'] = '1';
        }

        return $headers;
    }

    /**
     * Retorna apenas o User-Agent string.
     */
    public function getRandomUA(): string
    {
        return self::AGENTS[array_rand(self::AGENTS)][0];
    }
}
