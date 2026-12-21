<?php

namespace Database\Seeders;

use App\Models\CtlPermiso;
use App\Models\CtlRol;
use App\Models\MntUsuario;
use Illuminate\Database\Seeder;

/**
 * Siembra el catálogo base de permisos y roles institucionales, y sincroniza
 * el rol heredado de usuarios existentes sin perder personalizaciones.
 */
class CtlRolPermisoSeeder extends Seeder
{
    /** @return array<int, array{codigo: string, nombre: string, modulo: string, descripcion: string}> */
    public static function catalogoPermisos(): array
    {
        return [
            ['codigo' => CtlPermiso::DASHBOARD_VER, 'nombre' => 'Ver dashboard', 'modulo' => 'dashboard', 'descripcion' => 'Accede al panel de métricas e indicadores en Inicio'],
            ['codigo' => CtlPermiso::USUARIOS_VER, 'nombre' => 'Ver usuarios', 'modulo' => 'usuarios', 'descripcion' => 'Consulta el listado y detalle de usuarios y solicitudes'],
            ['codigo' => CtlPermiso::USUARIOS_CREAR, 'nombre' => 'Crear usuarios', 'modulo' => 'usuarios', 'descripcion' => 'Crea cuentas de usuario manualmente'],
            ['codigo' => CtlPermiso::USUARIOS_EDITAR, 'nombre' => 'Editar usuarios', 'modulo' => 'usuarios', 'descripcion' => 'Modifica información, estado, roles y permisos de usuarios'],
            ['codigo' => CtlPermiso::USUARIOS_ELIMINAR, 'nombre' => 'Eliminar usuarios', 'modulo' => 'usuarios', 'descripcion' => 'Elimina cuentas de usuario'],
            ['codigo' => CtlPermiso::USUARIOS_APROBAR, 'nombre' => 'Aprobar solicitudes', 'modulo' => 'usuarios', 'descripcion' => 'Aprueba o rechaza solicitudes de registro y activa cuentas'],
            ['codigo' => CtlPermiso::USUARIOS_VIRTUAL_KEY, 'nombre' => 'Asignar Virtual Keys', 'modulo' => 'usuarios', 'descripcion' => 'Asigna o revoca Virtual Keys de LiteLLM por usuario'],
            ['codigo' => CtlPermiso::ROLES_GESTIONAR, 'nombre' => 'Gestionar roles y permisos', 'modulo' => 'roles', 'descripcion' => 'Crea y configura roles institucionales y sus permisos'],
            ['codigo' => CtlPermiso::MODELOS_GESTIONAR, 'nombre' => 'Gestionar modelos de IA', 'modulo' => 'configuracion', 'descripcion' => 'Sincroniza, habilita y asigna modelos de IA a roles y usuarios'],
            ['codigo' => CtlPermiso::AGENTES_GESTIONAR, 'nombre' => 'Gestionar agentes', 'modulo' => 'configuracion', 'descripcion' => 'Crea, importa, versiona y activa agentes educativos'],
            ['codigo' => CtlPermiso::GRUPOS_GESTIONAR, 'nombre' => 'Gestionar grupos', 'modulo' => 'configuracion', 'descripcion' => 'Administra grupos institucionales y su acceso a agentes'],
            ['codigo' => CtlPermiso::AUDITORIA_VER_TODOS, 'nombre' => 'Ver auditoría global', 'modulo' => 'auditoria', 'descripcion' => 'Consulta eventos de auditoría de todos los usuarios'],
            ['codigo' => CtlPermiso::MOODLE_USAR, 'nombre' => 'Integración Moodle', 'modulo' => 'moodle', 'descripcion' => 'Conecta cuenta personal de Moodle y evalúa entregas'],
            ['codigo' => CtlPermiso::APARIENCIA_GESTIONAR, 'nombre' => 'Personalizar apariencia y marca', 'modulo' => 'configuracion', 'descripcion' => 'Configura logo principal, nombre de institución, imagen y textos del login'],
        ];
    }

    /** @return array<int, array{codigo: string, nombre: string, descripcion: string, es_sistema: bool, permisos: array<int, string>}> */
    public static function catalogoRoles(): array
    {
        $todos = array_column(self::catalogoPermisos(), 'codigo');

        return [
            [
                'codigo'      => CtlRol::CODIGO_ADMIN,
                'nombre'      => 'Administrador',
                'descripcion' => 'Control total de la plataforma, usuarios, roles, modelos, agentes y aprobaciones.',
                'es_sistema'  => true,
                'permisos'    => $todos,
            ],
            [
                'codigo'      => CtlRol::CODIGO_COORDINADOR_CARRERA,
                'nombre'      => 'Coordinador de Carrera',
                'descripcion' => 'Consulta el dashboard y el directorio de usuarios sin aprobar solicitudes ni alterar configuraciones críticas.',
                'es_sistema'  => true,
                'permisos'    => [
                    CtlPermiso::DASHBOARD_VER,
                    CtlPermiso::USUARIOS_VER,
                    CtlPermiso::MOODLE_USAR,
                ],
            ],
            [
                'codigo'      => CtlRol::CODIGO_DOCENTE,
                'nombre'      => 'Docente',
                'descripcion' => 'Personal docente con acceso al chat, agentes pedagógicos y herramientas de Moodle.',
                'es_sistema'  => true,
                'permisos'    => [
                    CtlPermiso::MOODLE_USAR,
                ],
            ],
            [
                'codigo'      => CtlRol::CODIGO_ESTUDIANTE,
                'nombre'      => 'Estudiante',
                'descripcion' => 'Estudiante con acceso al chat y a los asistentes/modelos asignados a su perfil.',
                'es_sistema'  => true,
                'permisos'    => [],
            ],
            [
                'codigo'      => CtlRol::CODIGO_USUARIO,
                'nombre'      => 'Usuario general',
                'descripcion' => 'Cuenta estándar de chat sin permisos administrativos.',
                'es_sistema'  => true,
                'permisos'    => [],
            ],
        ];
    }

    public function run(): void
    {
        $permisosPorCodigo = [];

        foreach (self::catalogoPermisos() as $datos) {
            $permiso = CtlPermiso::updateOrCreate(
                ['codigo' => $datos['codigo']],
                [
                    'nombre'      => $datos['nombre'],
                    'modulo'      => $datos['modulo'],
                    'descripcion' => $datos['descripcion'],
                ],
            );
            $permisosPorCodigo[$permiso->codigo] = $permiso->id;
        }

        $rolesPorCodigo = [];

        foreach (self::catalogoRoles() as $datos) {
            $rol = CtlRol::firstOrCreate(
                ['codigo' => $datos['codigo']],
                [
                    'nombre'      => $datos['nombre'],
                    'descripcion' => $datos['descripcion'],
                    'es_sistema'  => $datos['es_sistema'],
                    'activo'      => true,
                ],
            );

            $rolesPorCodigo[$rol->codigo] = $rol;

            // El rol ADMIN siempre mantiene todos los permisos del sistema.
            // Otros roles solo reciben sus defaults si aún no tienen permisos configurados (o recién se crearon).
            if ($rol->codigo === CtlRol::CODIGO_ADMIN || $rol->wasRecentlyCreated) {
                $ids = array_values(array_intersect_key($permisosPorCodigo, array_flip($datos['permisos'])));
                $rol->permisos()->sync($ids);
            }
        }

        // Vincula usuarios ya existentes que todavía no tienen filas en mnt_usuario_rol.
        MntUsuario::query()
            ->doesntHave('roles')
            ->get()
            ->each(function (MntUsuario $usuario) use ($rolesPorCodigo): void {
                $codigo = $usuario->rol === MntUsuario::ROL_ADMIN
                    ? CtlRol::CODIGO_ADMIN
                    : CtlRol::CODIGO_USUARIO;

                if (isset($rolesPorCodigo[$codigo])) {
                    $usuario->roles()->syncWithoutDetaching([
                        $rolesPorCodigo[$codigo]->id => ['asignado_en' => now()],
                    ]);
                }
            });
    }
}
