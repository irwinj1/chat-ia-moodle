<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Paginable
{
    /**
     * Retorna una página de resultados junto con el total de registros.
     * El contrato de respuesta coincide con fetchWithPagination<T> del frontend:
     * { data: T[], total: number }
     */
    protected function paginarQuery(Builder $query, int $page, int $perPage): array
    {
        $total   = $query->count();
        $data    = $query->forPage($page, $perPage)->get();

        return [
            'data'  => $data,
            'total' => $total,
        ];
    }
}
