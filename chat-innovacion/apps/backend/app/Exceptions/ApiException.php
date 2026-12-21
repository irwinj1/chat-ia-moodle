<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Excepción cuyo mensaje se muestra al usuario tal cual.
 *
 * Úsala para interrumpir el flujo desde un Service con un error esperado.
 * ApiExceptionHandler la transforma en el contrato de error estándar.
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $codigo,
    ) {
        parent::__construct($message);
    }
}
