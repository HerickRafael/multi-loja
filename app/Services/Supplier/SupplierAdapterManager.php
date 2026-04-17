<?php

namespace App\Services\Supplier;

use App\Contracts\SupplierAdapterInterface;
use InvalidArgumentException;

/**
 * Gerenciador de adapters de fornecedor.
 *
 * Resolve o adapter correto pelo slug e gerencia ciclo de vida.
 * Para adicionar novo fornecedor: registrar em config/suppliers.php
 * e criar uma classe que implemente SupplierAdapterInterface.
 */
class SupplierAdapterManager
{
    /** @var array<string, SupplierAdapterInterface> */
    private array $resolved = [];

    /**
     * Retorna o adapter para um fornecedor específico.
     */
    public function adapter(string $slug): SupplierAdapterInterface
    {
        if (isset($this->resolved[$slug])) {
            return $this->resolved[$slug];
        }

        $config = config("suppliers.adapters.{$slug}");

        if ($config === null) {
            throw new InvalidArgumentException("Supplier adapter [{$slug}] is not configured.");
        }

        if (! ($config['enabled'] ?? false)) {
            throw new InvalidArgumentException("Supplier adapter [{$slug}] is disabled.");
        }

        $driverClass = $config['driver'];

        if (! class_exists($driverClass)) {
            throw new InvalidArgumentException("Supplier adapter driver [{$driverClass}] not found.");
        }

        $adapter = app($driverClass);

        if (! $adapter instanceof SupplierAdapterInterface) {
            throw new InvalidArgumentException("Driver [{$driverClass}] must implement SupplierAdapterInterface.");
        }

        $this->resolved[$slug] = $adapter;

        return $adapter;
    }

    /**
     * Mantem compatibilidade com chamadas legadas do codigo de jobs/comandos.
     */
    public function resolve(string $slug): SupplierAdapterInterface
    {
        return $this->adapter($slug);
    }

    /**
     * Lista todos os slugs de fornecedores habilitados.
     *
     * @return string[]
     */
    public function enabledSlugs(): array
    {
        $slugs = [];

        foreach (config('suppliers.adapters', []) as $slug => $config) {
            if ($config['enabled'] ?? false) {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }
}
