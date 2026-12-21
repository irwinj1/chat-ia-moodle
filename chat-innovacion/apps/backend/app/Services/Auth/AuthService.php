<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Models\CtlPermiso;
use App\Models\MntUsuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tymon\JWTAuth\JWTGuard;

class AuthService
{
    /**
     * Entrada con contraseña, **solo para administradores**.
     *
     * Las cuentas de usuario no tienen contraseña utilizable: el registro les
     * genera una aleatoria que nadie conoce, porque entran con un código al
     * correo. Esta vía existe para que un administrador pueda entrar aunque
     * el correo esté caído, que es justo cuando hay que arreglar algo.
     */
    public function login(array $credentials): array
    {
        $token = Auth::guard('api')->attempt([
            'email'    => $credentials['email'],
            'password' => $credentials['password'],
        ]);

        if (! $token) {
            throw new ApiException('Credenciales incorrectas', 401, 'CREDENCIALES_INVALIDAS');
        }

        /** @var MntUsuario $usuario */
        $usuario = Auth::guard('api')->user();

        if (! $usuario->puedeIngresar()) {
            Auth::guard('api')->logout();

            $mensaje = $usuario->estado_registro === MntUsuario::ESTADO_PENDIENTE
                ? 'Tu solicitud de registro está pendiente de aprobación'
                : 'Tu cuenta está desactivada, contacta al administrador';

            throw new ApiException($mensaje, 403, 'USUARIO_INACTIVO');
        }

        if (! $usuario->esAdmin()) {
            Auth::guard('api')->logout();

            throw new ApiException(
                'Esta entrada es solo para administradores. Entra con tu correo y el código que te enviamos',
                403,
                'REQUIERE_ADMIN',
            );
        }

        return $this->sesionDe($usuario, (string) $token);
    }

    /**
     * Emite la sesión de un usuario ya verificado por otra vía.
     *
     * La usa el acceso por código: el usuario demostró quién es al teclear
     * algo que solo llegó a su correo, así que no hay credenciales que
     * comprobar aquí.
     *
     * @return array<string, mixed>
     */
    public function iniciarSesionDe(MntUsuario $usuario): array
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        return $this->sesionDe($usuario, $guard->login($usuario));
    }

    /**
     * @return array<string, mixed>
     */
    private function sesionDe(MntUsuario $usuario, string $token): array
    {
        $usuario->loadMissing(['roles:id,codigo,nombre,activo', 'permisosDirectos:id,codigo']);
        $permisos = $usuario->permisosEfectivos();

        return [
            'token'           => $token,
            'id_usuario'      => $usuario->id,
            'nombre_completo' => $usuario->nombre,
            'email'           => $usuario->email,
            'rol'             => $usuario->rol,
            'roles'           => $usuario->codigosRoles(),
            'permisos'        => $permisos,
            'expira_en'       => now()->addMinutes((int) config('jwt.refresh_ttl'))->toIso8601String(),
            'allowed_routes'  => $this->rutasPermitidas($usuario, $permisos),
        ];
    }

    /**
     * Registro público con flujo de aprobación.
     *
     * La cuenta nace inactiva y en estado `pendiente` hasta que un aprobador
     * le asigne rol(es)/permisos y la active. Si un correo fue previamente
     * rechazado, puede volver a solicitar acceso reutilizando su registro.
     *
     * @param  array{nombre: string, email: string}  $datos
     */
    public function registrar(array $datos): MntUsuario
    {
        $email = trim($datos['email']);
        $existenteRechazado = MntUsuario::query()
            ->where('email', $email)
            ->where('estado_registro', MntUsuario::ESTADO_RECHAZADO)
            ->first();

        if ($existenteRechazado !== null) {
            $existenteRechazado->update([
                'nombre'          => trim($datos['nombre']),
                'password'        => Str::random(40),
                'rol'             => MntUsuario::ROL_USUARIO,
                'activo'          => false,
                'estado_registro' => MntUsuario::ESTADO_PENDIENTE,
                'aprobado_por'    => null,
                'aprobado_at'     => null,
                'motivo_rechazo'  => null,
            ]);

            return $existenteRechazado->fresh();
        }

        return MntUsuario::create([
            'nombre'          => trim($datos['nombre']),
            'email'           => $email,
            'password'        => Str::random(40),
            'rol'             => MntUsuario::ROL_USUARIO,
            'activo'          => false,
            'estado_registro' => MntUsuario::ESTADO_PENDIENTE,
        ]);
    }

    public function logout(): void
    {
        Auth::guard('api')->logout();
    }

    public function refresh(): string
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        return $guard->refresh();
    }

    /**
     * Rutas del frontend que el usuario puede abrir, según sus permisos efectivos.
     *
     * @param  array<int, string>  $permisos
     * @return array<int, array<string, mixed>>
     */
    private function rutasPermitidas(MntUsuario $usuario, array $permisos): array
    {
        $tiene = static fn (string ...$codigos): bool => $usuario->esAdmin()
            || count(array_intersect($codigos, $permisos)) > 0;

        $rutas = [
            [
                'uri'         => '/chat',
                'nombre_uri'  => 'chat',
                'icono'       => 'mdi-message-text-outline',
                'nombre'      => 'Chat',
                'mostrar'     => true,
                'rutas_hijas' => [],
            ],
        ];

        if ($tiene(CtlPermiso::DASHBOARD_VER)) {
            $rutas[] = [
                'uri'         => '/home',
                'nombre_uri'  => 'home',
                'icono'       => 'mdi-view-dashboard-outline',
                'nombre'      => 'Inicio',
                'mostrar'     => true,
                'rutas_hijas' => [],
            ];
        }

        if ($tiene(
            CtlPermiso::USUARIOS_VER,
            CtlPermiso::USUARIOS_CREAR,
            CtlPermiso::USUARIOS_EDITAR,
            CtlPermiso::USUARIOS_ELIMINAR,
            CtlPermiso::USUARIOS_APROBAR,
        )) {
            $rutas[] = [
                'uri'         => '/usuarios',
                'nombre_uri'  => 'usuarios',
                'icono'       => 'mdi-account-multiple',
                'nombre'      => 'Usuarios',
                'mostrar'     => true,
                'rutas_hijas' => [],
            ];
        }

        if ($tiene(
            CtlPermiso::ROLES_GESTIONAR,
            CtlPermiso::MODELOS_GESTIONAR,
            CtlPermiso::AGENTES_GESTIONAR,
            CtlPermiso::GRUPOS_GESTIONAR,
            CtlPermiso::APARIENCIA_GESTIONAR,
        )) {
            $rutas[] = [
                'uri'         => '/configuracion',
                'nombre_uri'  => 'configuracion',
                'icono'       => 'mdi-cog-outline',
                'nombre'      => 'Configuración',
                'mostrar'     => true,
                'rutas_hijas' => [],
            ];
        }

        return $rutas;
    }
}
