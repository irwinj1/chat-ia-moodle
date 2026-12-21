<?php

namespace App\OpenApi;

use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApiTypes;

/**
 * Esquema OpenAPI del contrato de error de ApiExceptionHandler:
 * { status, codigo, message, errors? }
 */
class ContratoError
{
    public static function respuesta(int $status, string $descripcion, string $codigo, string $mensaje, bool $conErrores = false): Response
    {
        $cuerpo = (new OpenApiTypes\ObjectType)
            ->addProperty('status', (new OpenApiTypes\IntegerType)->example($status))
            ->addProperty('codigo', (new OpenApiTypes\StringType)->setDescription('Identificador estable del error')->example($codigo))
            ->addProperty('message', (new OpenApiTypes\StringType)->setDescription('Mensaje para el usuario')->example($mensaje));

        $requeridos = ['status', 'codigo', 'message'];

        if ($conErrores) {
            $cuerpo->addProperty(
                'errors',
                (new OpenApiTypes\ObjectType)
                    ->setDescription('Errores por campo')
                    ->additionalProperties((new OpenApiTypes\ArrayType)->setItems(new OpenApiTypes\StringType))
            );
            $requeridos[] = 'errors';
        }

        return Response::make($status)
            ->setDescription($descripcion)
            ->setContent('application/json', Schema::fromType($cuerpo->setRequired($requeridos)));
    }
}
