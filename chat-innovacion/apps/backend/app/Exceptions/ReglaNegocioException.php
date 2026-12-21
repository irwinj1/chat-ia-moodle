<?php

namespace App\Exceptions;

/**
 * Violación de una regla de negocio (HTTP 422).
 *
 * Ejemplo: throw new ReglaNegocioException('El producto no tiene stock suficiente', 'SIN_STOCK');
 */
class ReglaNegocioException extends ApiException
{
    public function __construct(string $message, string $codigo = 'REGLA_NEGOCIO')
    {
        parent::__construct($message, 422, $codigo);
    }
}
