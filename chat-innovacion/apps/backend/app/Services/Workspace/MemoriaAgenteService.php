<?php

namespace App\Services\Workspace;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\MntMemoriaAgente;
use App\Services\Auditoria\AuditoriaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Memoria persistente aislada por usuario y agente.
 * Nunca comparte recuerdos entre usuarios distintos.
 */
class MemoriaAgenteService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /** @return Collection<int, MntMemoriaAgente> */
    public function listar(int $usuarioId, ?int $agenteId = null, ?string $busqueda = null): Collection
    {
        $query = MntMemoriaAgente::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('updated_at');

        if ($agenteId !== null) {
            $query->where('agente_id', $agenteId);
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            $termino = '%' . trim($busqueda) . '%';
            $query->where(static function ($sub) use ($termino): void {
                $sub->where('clave', 'like', $termino)
                    ->orWhere('contenido', 'like', $termino)
                    ->orWhere('categoria', 'like', $termino);
            });
        }

        return $query->limit(50)->get();
    }

    public function guardar(
        int $usuarioId,
        string $clave,
        string $contenido,
        ?int $agenteId = null,
        string $categoria = 'general',
    ): MntMemoriaAgente {
        if ($agenteId !== null && ! CtlAgente::query()->whereKey($agenteId)->exists()) {
            throw new ApiException('El agente indicado no existe', 404, 'AGENTE_NO_ENCONTRADO');
        }

        $claveLimpia = Str::limit(trim($clave), 120, '');
        $contenidoLimpio = Str::limit(trim($contenido), 4000, '');
        $categoriaLimpia = Str::limit(trim($categoria) !== '' ? trim($categoria) : 'general', 60, '');

        $memoria = MntMemoriaAgente::query()->updateOrCreate(
            [
                'usuario_id' => $usuarioId,
                'agente_id'  => $agenteId,
                'clave'      => $claveLimpia,
            ],
            [
                'contenido' => $contenidoLimpio,
                'categoria' => $categoriaLimpia,
            ],
        );

        $this->auditoria->registrar($usuarioId, 'workspace.memoria.guardada', 'memoria_agente', $memoria->id, [
            'agente_id' => $agenteId,
            'clave'     => $claveLimpia,
            'categoria' => $categoriaLimpia,
        ]);

        return $memoria;
    }

    public function eliminar(int $usuarioId, int $memoriaId): void
    {
        $memoria = MntMemoriaAgente::query()
            ->where('usuario_id', $usuarioId)
            ->whereKey($memoriaId)
            ->first();

        if ($memoria === null) {
            throw new ApiException('El recuerdo solicitado no existe', 404, 'MEMORIA_NO_ENCONTRADA');
        }

        $memoria->delete();

        $this->auditoria->registrar($usuarioId, 'workspace.memoria.eliminada', 'memoria_agente', $memoriaId);
    }
}
