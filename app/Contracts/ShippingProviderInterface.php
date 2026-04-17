<?php

namespace App\Contracts;

/**
 * Motor de frete interno (autoritativo para checkout).
 */
interface ShippingProviderInterface
{
    /**
     * Nome identificador do provider (e.g. 'frenet', 'correios').
     */
    public function getName(): string;

    /**
     * Calcula cotações de frete.
     *
     * @param  string  $zipDestination  CEP de destino (apenas números, 8 dígitos)
     * @param  array   $items           [{weight_kg: float, width_cm: int, height_cm: int, length_cm: int, quantity: int, price: float}]
     * @param  string  $zipOrigin       CEP de origem
     * @return array{service: string, price: float, days: int, is_free: bool}[]
     *
     * @throws \App\Exceptions\ShippingProviderException
     */
    public function quote(string $zipDestination, array $items, string $zipOrigin): array;

    /**
     * Verifica se o provider está operacional.
     */
    public function isAvailable(): bool;
}
