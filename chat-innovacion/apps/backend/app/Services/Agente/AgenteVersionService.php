<?php

namespace App\Services\Agente;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlGrupo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AgenteVersionService
{
    /** @return Collection<int, CtlAgenteVersion> */
    public function listarVersiones(int $agenteId): Collection
    {
        $agente = CtlAgente::query()->find($agenteId);

        if ($agente === null) {
            throw new ApiException('El agente no existe', 404, 'AGENTE_NO_ENCONTRADO');
        }

        return CtlAgenteVersion::query()
            ->where('agente_id', $agente->id)
            ->orderByDesc('version')
            ->get();
    }

    /**
     * Publica un snapshot inmutable de la configuración del agente y sincroniza
     * sus atributos vigentes en `ctl_agente` (y opcionalmente sus grupos).
     *
     * @param  array<string, mixed>  $cambios
     */
    public function publicarSiguiente(int $agenteId, array $cambios, ?int $actorId = null): CtlAgenteVersion
    {
        return DB::transaction(function () use ($agenteId, $cambios, $actorId): CtlAgenteVersion {
            $agente = CtlAgente::query()->lockForUpdate()->find($agenteId);

            if ($agente === null) {
                throw new ApiException('El agente no existe', 404, 'AGENTE_NO_ENCONTRADO');
            }

            $ultimaVersion = CtlAgenteVersion::query()
                ->where('agente_id', $agente->id)
                ->orderByDesc('version')
                ->first();

            $version = ($ultimaVersion->version ?? 0) + 1;

            $valor = static fn (string $campo): mixed => array_key_exists($campo, $cambios)
                ? $cambios[$campo]
                : $agente->getAttribute($campo);

            $archivos = array_key_exists('archivos', $cambios)
                ? $this->normalizarArchivos($cambios['archivos'])
                : ($ultimaVersion->archivos ?? []);

            $nombre = $valor('nombre');
            $descripcion = $valor('descripcion');
            $promptSistema = $valor('prompt_sistema');
            $modeloId = $valor('modelo_id');
            $temperatura = $valor('temperatura');
            $maxTokens = $valor('max_tokens');
            $herramientas = $valor('herramientas') ?? [];

            $agente->update([
                'nombre'         => $nombre,
                'descripcion'    => $descripcion,
                'prompt_sistema' => $promptSistema,
                'modelo_id'      => $modeloId,
                'temperatura'    => $temperatura,
                'max_tokens'     => $maxTokens,
                'herramientas'   => $herramientas,
            ]);

            if (array_key_exists('grupo_ids', $cambios) && is_array($cambios['grupo_ids'])) {
                $ids = array_values(array_unique(array_map('intval', $cambios['grupo_ids'])));
                $existentes = CtlGrupo::whereIn('id', $ids)->pluck('id');

                if ($existentes->count() !== count($ids)) {
                    throw new ApiException('Uno o más grupos no existen', 422, 'GRUPO_NO_ENCONTRADO');
                }

                $ahora = now();
                $agente->grupos()->sync(
                    $existentes->mapWithKeys(static fn (int $id): array => [$id => ['asignado_en' => $ahora]])->all()
                );
            }

            return CtlAgenteVersion::query()->create([
                'agente_id'      => $agente->id,
                'version'        => $version,
                'nombre'         => $nombre,
                'descripcion'    => $descripcion,
                'prompt_sistema' => $promptSistema,
                'modelo_id'      => $modeloId,
                'modelo_origen'  => $cambios['modelo_origen'] ?? $ultimaVersion?->modelo_origen,
                'temperatura'    => $temperatura,
                'max_tokens'     => $maxTokens,
                'herramientas'   => $herramientas,
                'archivos'       => $archivos,
                'creado_por'     => $actorId,
                'publicado_at'   => now(),
            ]);
        });
    }

    /**
     * Normaliza el arreglo de archivos de comportamiento: acepta tanto cadenas
     * legadas (`['guia.md']`) como documentos estructurados (`{ nombre, tipo, contenido }`).
     *
     * @return array<int, mixed>
     */
    private function normalizarArchivos(mixed $archivos): array
    {
        if (! is_array($archivos)) {
            return [];
        }

        $resultado = [];

        foreach ($archivos as $item) {
            if (is_string($item) && trim($item) !== '') {
                $resultado[] = trim($item);

                continue;
            }

            if (is_array($item)) {
                $nombre = is_string($item['nombre'] ?? null) ? trim($item['nombre']) : '';
                $contenido = is_string($item['contenido'] ?? null) ? $item['contenido'] : '';

                if ($nombre === '') {
                    continue;
                }

                $tipo = is_string($item['tipo'] ?? null) && trim($item['tipo']) !== ''
                    ? strtolower(trim($item['tipo']))
                    : strtolower((string) pathinfo($nombre, PATHINFO_EXTENSION));

                $resultado[] = [
                    'nombre'    => $nombre,
                    'tipo'      => in_array($tipo, ['md', 'json', 'txt'], true) ? $tipo : 'md',
                    'contenido' => $contenido,
                ];
            }
        }

        return $resultado;
    }
}

