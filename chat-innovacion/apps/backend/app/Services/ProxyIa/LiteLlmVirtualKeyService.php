<?php

namespace App\Services\ProxyIa;

use App\Exceptions\ApiException;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Models\MntUsuario;

class LiteLlmVirtualKeyService
{
    public function __construct(
        private readonly ProxyIaContrato $proxy,
    ) {}

    /**
     * Asigna o revoca la Virtual Key personal cifrada del usuario.
     * Cuando $validar es true y se envía una clave no vacía, comprueba contra
     * LiteLLM (`GET /v1/models`) que la clave sea aceptada antes de persistirla.
     */
    public function asignar(MntUsuario $usuario, ?string $virtualKey, bool $validar = false): bool
    {
        $virtualKey = $virtualKey !== null ? trim($virtualKey) : null;
        $limpia = $virtualKey === '' ? null : $virtualKey;

        if ($validar && $limpia !== null) {
            $this->proxy->listarModelos($limpia);
        }

        $usuario->litellm_virtual_key = $limpia;
        $usuario->save();

        return $usuario->litellm_virtual_key !== null;
    }

    public function tieneConfigurada(MntUsuario $usuario): bool
    {
        $clave = $usuario->litellm_virtual_key;

        return is_string($clave) && trim($clave) !== '';
    }

    public function paraUsuario(int $usuarioId): ?string
    {
        $clave = MntUsuario::query()->find($usuarioId)?->litellm_virtual_key;

        if (is_string($clave) && trim($clave) !== '') {
            return $clave;
        }

        if ((bool) config('services.proxy_ia.require_user_virtual_key', false)) {
            throw new ApiException(
                'El docente no tiene una Virtual Key de LiteLLM asignada',
                503,
                'LITELLM_VIRTUAL_KEY_NO_CONFIGURADA',
            );
        }

        return null;
    }
}
