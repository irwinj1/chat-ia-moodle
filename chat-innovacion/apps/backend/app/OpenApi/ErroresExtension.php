<?php

namespace App\OpenApi;

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Documenta las excepciones con el contrato de error de ApiExceptionHandler
 * en lugar del formato por defecto de Laravel ({ message }).
 */
class ErroresExtension extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type)
    {
        return $type instanceof ObjectType && $this->respuestaPara($type) !== null;
    }

    public function toResponse(Type $type)
    {
        return $this->respuestaPara($type);
    }

    public function reference(ObjectType $type)
    {
        return new Reference('responses', Str::start($type->name, '\\'), $this->components);
    }

    private function respuestaPara(Type $type)
    {
        if (! $type instanceof ObjectType) {
            return null;
        }

        return match (true) {
            $type->isInstanceOf(ValidationException::class) => ContratoError::respuesta(422, 'Error de validación', 'VALIDACION', 'El campo nombre es obligatorio', conErrores: true),
            $type->isInstanceOf(ReglaNegocioException::class) => ContratoError::respuesta(422, 'Regla de negocio', 'REGLA_NEGOCIO', 'El producto no tiene stock suficiente'),
            $type->isInstanceOf(AuthenticationException::class) => ContratoError::respuesta(401, 'No autenticado', 'NO_AUTENTICADO', 'No autenticado'),
            $type->isInstanceOf(AuthorizationException::class),
            $type->isInstanceOf(AccessDeniedHttpException::class) => ContratoError::respuesta(403, 'Sin permiso', 'SIN_PERMISO', 'No tiene permisos para realizar esta acción'),
            $type->isInstanceOf(RecordsNotFoundException::class),
            $type->isInstanceOf(NotFoundHttpException::class) => ContratoError::respuesta(404, 'No encontrado', 'NO_ENCONTRADO', 'Recurso no encontrado'),
            $type->isInstanceOf(ApiException::class) => ContratoError::respuesta(400, 'Error con mensaje para el usuario (el status real lo define quien lanza ApiException)', 'CODIGO', 'Mensaje para el usuario'),
            default => null,
        };
    }
}
