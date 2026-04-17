<?php

namespace App\Exceptions;

use RuntimeException;

class SupplierAdapterException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $supplier,
        public readonly ?string $url = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
