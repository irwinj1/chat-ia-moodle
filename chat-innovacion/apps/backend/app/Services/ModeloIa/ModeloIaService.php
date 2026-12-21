<?php

namespace App\Services\ModeloIa;

use App\Exceptions\ApiException;
use App\Integrations\ProxyIa\Dto\ModeloDto;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Models\CtlModeloIa;
use App\Models\MntRolModelo;
use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Collection;

/**
 * Modelos de IA: qué modelos existen y quién puede usarlos.
 *
 * La autorización se resuelve siempre aquí (RF-03, RNF-03): el frontend filtra
 * el selector por comodidad, pero nunca es la fuente de verdad.
 */
class ModeloIaService
{
    public function __construct(
        private readonly ProxyIaContrato $proxy,
    ) {}

    /**
     * Resuelve el usuario a partir de su id.
     *
     * Los Controllers pasan el id, no el modelo: un Controller no toca
     * App\Models (AGENTS.md, "Capas por módulo"; lo verifica ArquitecturaTest).
     *
     * @throws ApiException 404
     */
    private function usuario(int $usuarioId): MntUsuario
    {
        $usuario = MntUsuario::find($usuarioId);

        if ($usuario === null) {
            throw new ApiException('El usuario no existe', 404, 'USUARIO_NO_ENCONTRADO');
        }

        return $usuario;
    }

    /**
     * Modelos que el usuario puede usar.
     *
     * Un ADMIN usa todos los activos. Para el resto el acceso es la **unión**
     * de dos fuentes: lo que da su rol (`mnt_rol_modelo`) más lo asignado a esa
     * persona (`mnt_usuario_modelo`). Unión y no intersección: el rol marca el
     * mínimo de todos y la asignación individual añade excepciones, así que
     * quitar un modelo del rol no debe arrebatárselo a quien lo tiene aparte.
     *
     * @return Collection<int, CtlModeloIa>
     */
    public function permitidosPara(int $usuarioId): Collection
    {
        $usuario = $this->usuario($usuarioId);

        if ($usuario->esAdmin()) {
            return CtlModeloIa::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get();
        }

        return CtlModeloIa::query()
            ->where('activo', true)
            ->whereKey($this->idsPermitidosPara($usuario))
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Ids que el usuario tiene por su rol o por asignación directa.
     *
     * @return array<int, int>
     */
    private function idsPermitidosPara(MntUsuario $usuario): array
    {
        $codigosRoles = $usuario->codigosRoles();
        $porRol = MntRolModelo::whereIn('rol', $codigosRoles)->pluck('modelo_id');
        $propios = $usuario->modelos()->pluck('ctl_modelo_ia.id');

        return $porRol->merge($propios)->unique()->values()->all();
    }

    /**
     * Devuelve el modelo solo si el usuario puede usarlo.
     *
     * @throws ApiException 403 si no tiene permiso, 422 si el modelo está inactivo
     */
    public function autorizar(int $usuarioId, int $modeloId): CtlModeloIa
    {
        $usuario = $this->usuario($usuarioId);
        $modelo  = CtlModeloIa::find($modeloId);

        if ($modelo === null) {
            throw new ApiException('El modelo solicitado no existe', 404, 'MODELO_NO_ENCONTRADO');
        }

        if (! $modelo->activo) {
            throw new ApiException('El modelo solicitado no está disponible', 422, 'MODELO_INACTIVO');
        }

        if ($usuario->esAdmin()) {
            return $modelo;
        }

        $tieneAcceso = in_array($modeloId, $this->idsPermitidosPara($usuario), true);

        if (! $tieneAcceso) {
            throw new ApiException('No tienes acceso a este modelo', 403, 'MODELO_NO_AUTORIZADO');
        }

        return $modelo;
    }

    /**
     * Catálogo completo, incluidos los inactivos. Solo para administración.
     *
     * @return Collection<int, CtlModeloIa>
     */
    public function catalogoCompleto(): Collection
    {
        return CtlModeloIa::query()->orderBy('nombre')->get();
    }

    /**
     * Habilita, deshabilita o renombra un modelo del catálogo.
     *
     * @param  array{activo?: bool, nombre?: string}  $datos
     */
    public function actualizar(int $modeloId, array $datos): CtlModeloIa
    {
        $modelo = CtlModeloIa::find($modeloId);

        if ($modelo === null) {
            throw new ApiException('El modelo solicitado no existe', 404, 'MODELO_NO_ENCONTRADO');
        }

        $modelo->update($datos);

        return $modelo->fresh();
    }

    /**
     * Modelos que recibe todo usuario de un rol.
     *
     * @return Collection<int, CtlModeloIa>
     */
    public function modelosDelRol(string $rol): Collection
    {
        return CtlModeloIa::query()
            ->whereIn('id', MntRolModelo::where('rol', $rol)->pluck('modelo_id'))
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Reemplaza el conjunto de modelos de un rol.
     *
     * No toca `mnt_usuario_modelo`: quitar un modelo del rol no se lo arrebata
     * a quien lo tenga asignado aparte.
     *
     * @param  array<int, int>  $modeloIds
     *
     * @throws ApiException 422 si algún modelo no existe
     */
    public function asignarARol(string $rol, array $modeloIds): void
    {
        $existentes = CtlModeloIa::whereIn('id', $modeloIds)->pluck('id');

        if ($existentes->count() !== count(array_unique($modeloIds))) {
            throw new ApiException('Uno o más modelos no existen', 422, 'MODELO_NO_ENCONTRADO');
        }

        MntRolModelo::where('rol', $rol)->whereNotIn('modelo_id', $existentes)->delete();

        foreach ($existentes as $modeloId) {
            MntRolModelo::firstOrCreate(['rol' => $rol, 'modelo_id' => $modeloId]);
        }
    }

    /**
     * Modelos asignados a un usuario (sin filtrar por activo: la pantalla de
     * administración necesita ver también los que están deshabilitados).
     *
     * @return Collection<int, CtlModeloIa>
     */
    public function asignadosA(int $usuarioId): Collection
    {
        return $this->usuario($usuarioId)->modelos()->orderBy('nombre')->get();
    }

    /**
     * Reemplaza el conjunto de modelos asignados a un usuario.
     *
     * @param  array<int, int>  $modeloIds
     */
    public function asignar(int $usuarioId, array $modeloIds): void
    {
        $usuario    = $this->usuario($usuarioId);
        $existentes = CtlModeloIa::whereIn('id', $modeloIds)->pluck('id');

        if ($existentes->count() !== count(array_unique($modeloIds))) {
            throw new ApiException('Uno o más modelos no existen', 422, 'MODELO_NO_ENCONTRADO');
        }

        $usuario->modelos()->sync(
            $existentes->mapWithKeys(fn (int $id) => [$id => ['otorgado_en' => now()]])->all()
        );
    }

    /**
     * Sincroniza el catálogo con lo que expone el proxy.
     *
     * Por defecto los modelos nuevos entran inactivos: un administrador decide
     * cuáles se exponen. Con $activarNuevos entran listos para usarse, que es
     * lo habitual al preparar un entorno. No se pisa el nombre ni el estado
     * que haya puesto una persona; los que desaparecen del proxy se desactivan,
     * no se borran, para no romper las conversaciones que los referencian.
     *
     * @return array{nuevos: int, desactivados: int, total: int, activos: int}
     */
    public function sincronizarDesdeProxy(bool $activarNuevos = false): array
    {
        $delProxy = $this->proxy->listarModelos();
        $claves   = array_map(static fn (ModeloDto $m) => $m->clave, $delProxy);

        $nuevos = 0;

        foreach ($delProxy as $modelo) {
            $existente = CtlModeloIa::where('clave_modelo', $modelo->clave)->first();

            if ($existente === null) {
                CtlModeloIa::create([
                    'nombre'           => $modelo->clave,
                    'clave_modelo'     => $modelo->clave,
                    'descripcion'      => $modelo->propietario !== null ? "Proveedor: {$modelo->propietario}" : null,
                    'ventana_contexto' => $modelo->ventanaContexto,
                    'activo'           => $activarNuevos,
                ]);
                $nuevos++;

                continue;
            }

            // Solo se completa lo que el proxy sabe y la fila aún no tiene
            if ($existente->ventana_contexto === null && $modelo->ventanaContexto !== null) {
                $existente->update(['ventana_contexto' => $modelo->ventanaContexto]);
            }
        }

        $desactivados = CtlModeloIa::whereNotIn('clave_modelo', $claves)
            ->where('activo', true)
            ->update(['activo' => false]);

        return [
            'nuevos'       => $nuevos,
            'desactivados' => $desactivados,
            'total'        => count($delProxy),
            'activos'      => CtlModeloIa::where('activo', true)->count(),
        ];
    }
}
