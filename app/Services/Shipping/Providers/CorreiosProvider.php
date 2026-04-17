<?php

namespace App\Services\Shipping\Providers;

use App\Contracts\ShippingProviderInterface;
use App\Exceptions\ShippingProviderException;
use Illuminate\Support\Facades\Http;

/**
 * Provider de frete direto via Correios (fallback).
 *
 * Usa a API pública dos Correios para consulta de preços e prazos.
 * Limitação: sem contrato, apenas tabela pública.
 */
class CorreiosProvider implements ShippingProviderInterface
{
    // Códigos de serviço Correios
    private const PAC   = '03298';
    private const SEDEX = '03220';

    public function getName(): string
    {
        return 'correios';
    }

    public function quote(string $zipDestination, array $items, string $zipOrigin): array
    {
        $config = config('shipping.providers.correios');

        $totalWeight = 0.0;
        $totalPrice  = 0.0;
        $maxWidth    = 11;
        $maxHeight   = 2;
        $maxLength   = 16;

        foreach ($items as $item) {
            $qty          = $item['quantity'] ?? 1;
            $totalWeight += ($item['weight_kg'] ?? 0.3) * $qty;
            $totalPrice  += ($item['price'] ?? 0) * $qty;
            $maxWidth     = max($maxWidth, $item['width_cm'] ?? 11);
            $maxHeight    = max($maxHeight, $item['height_cm'] ?? 2);
            $maxLength    = max($maxLength, $item['length_cm'] ?? 16);
        }

        // Garantir dimensões mínimas Correios
        $maxWidth  = max($maxWidth, 11);
        $maxHeight = max($maxHeight, 2);
        $maxLength = max($maxLength, 16);
        $totalWeight = max($totalWeight, 0.3);

        $quotes = [];

        foreach ([self::PAC => 'PAC', self::SEDEX => 'Sedex'] as $code => $serviceName) {
            try {
                $result = $this->fetchService(
                    $code,
                    $serviceName,
                    $zipOrigin,
                    $zipDestination,
                    $totalWeight,
                    $maxLength,
                    $maxHeight,
                    $maxWidth,
                    $totalPrice,
                    $config,
                );

                if ($result !== null) {
                    $quotes[] = $result;
                }
            } catch (\Throwable $e) {
                // Continuar tentando outros serviços
            }
        }

        if (empty($quotes)) {
            throw new ShippingProviderException('Correios returned no valid options', 'correios');
        }

        return $quotes;
    }

    public function isAvailable(): bool
    {
        return true; // API pública sempre disponível (em teoria)
    }

    private function fetchService(
        string $code,
        string $serviceName,
        string $zipOrigin,
        string $zipDest,
        float $weight,
        int $length,
        int $height,
        int $width,
        float $value,
        array $config,
    ): ?array {
        $params = [
            'nCdEmpresa'          => $config['contract'] ?? '',
            'sDsSenha'            => $config['password'] ?? '',
            'nCdServico'          => $code,
            'sCepOrigem'          => preg_replace('/\D/', '', $zipOrigin),
            'sCepDestino'         => preg_replace('/\D/', '', $zipDest),
            'nVlPeso'             => number_format($weight, 2, ',', ''),
            'nCdFormato'          => 1, // caixa
            'nVlComprimento'      => $length,
            'nVlAltura'           => $height,
            'nVlLargura'          => $width,
            'nVlDiametro'         => 0,
            'sCdMaoPropria'       => 'N',
            'nVlValorDeclarado'   => $value > 0 ? number_format($value, 2, ',', '') : '0',
            'sCdAvisoRecebimento' => 'N',
        ];

        $response = Http::timeout($config['timeout'] ?? 20)
            ->get('http://ws.correios.com.br/calculador/CalcPrecoPrazo.asmx/CalcPrecoPrazo', $params);

        if (! $response->successful()) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body());
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return null;
        }

        $svc = $xml->Servicos->cServico ?? null;
        if ($svc === null) {
            return null;
        }

        $errorCode = (string) ($svc->Erro ?? '');
        if ($errorCode !== '' && $errorCode !== '0') {
            return null;
        }

        $price = str_replace(',', '.', str_replace('.', '', (string) $svc->Valor));
        $days  = (int) ($svc->PrazoEntrega ?? 0);

        if ((float) $price <= 0 || $days <= 0) {
            return null;
        }

        return [
            'service' => $serviceName,
            'price'   => (float) $price,
            'days'    => $days,
            'is_free' => false,
        ];
    }
}
