<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Search
{
    /**
     * Aplica un filtro de búsqueda por texto sobre los campos especificados.
     * El término se recorta antes de buscar; si queda vacío, retorna el query sin modificaciones.
     * No se depende del middleware TrimStrings: el trait también se usa desde Jobs y comandos.
     * "0" es un término válido (no se usa empty(), que lo trataría como vacío).
     *
     * No distingue mayúsculas ni tildes: "jose" encuentra "José".
     * - PostgreSQL: unaccent(campo) ILIKE unaccent(término); requiere la extensión unaccent (migración 0001_01_01_000003).
     * - SQLite (tests): unaccent(campo) LIKE unaccent(término); TestCase registra la función unaccent.
     *
     * Los comodines del término (`%`, `_`) se buscan como texto literal: sin escaparlos, `?search=_`
     * coincidiría con cualquier registro. El carácter de escape es `!` y no `\`: con PHP < 8.4, pdo_pgsql
     * lee `'\'` como una comilla escapada y deja sin enlazar los `?` siguientes.
     */
    protected function aplicarSearch(Builder $query, string $term, array $campos): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $patron = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
        $grammar = $query->getQuery()->getGrammar();
        $operador = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        return $query->where(function (Builder $q) use ($patron, $campos, $grammar, $operador) {
            foreach ($campos as $campo) {
                $q->orWhereRaw(
                    "unaccent(CAST({$grammar->wrap($campo)} AS TEXT)) {$operador} unaccent(CAST(? AS TEXT)) ESCAPE '!'",
                    [$patron],
                );
            }
        });
    }
}
