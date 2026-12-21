<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Tests\TestCase;

/**
 * Inventario de rutas de la API (ver "Tests" en ai/context/architecture/backend.md).
 *
 * Cubre el caso 401 de todos los endpoints a la vez: una ruta nueva queda verificada
 * sin escribir su propio test de 401, y una ruta pública que no esté declarada falla.
 */
class RutasProtegidasTest extends TestCase
{
    /**
     * Rutas públicas de los módulos de la plantilla, como "MÉTODO uri".
     * Las rutas públicas del proyecto se declaran en tests/rutas_publicas.php.
     */
    private const RUTAS_PUBLICAS_PLANTILLA = [
        'POST api/auth/login',
        'POST api/auth/refresh',
    ];

    /**
     * Valores de prueba para los parámetros de ruta. Se usa el primero que cumpla la
     * restricción de la ruta (whereNumber, whereUuid, whereUlid, whereAlpha...).
     */
    private const VALORES_DE_PARAMETRO = [
        '1',
        '00000000-0000-0000-0000-000000000000',
        '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'a',
    ];

    public function test_toda_ruta_protegida_responde_401_sin_sesion(): void
    {
        $fallas = [];
        $revisadas = 0;

        foreach ($this->rutasApi() as $clave => $ruta) {
            if (! $this->exigeSesion($ruta)) {
                continue;
            }

            $uri = $this->uriConParametros($ruta);

            if ($uri === null) {
                $fallas[] = "{$clave}: ningún valor de VALORES_DE_PARAMETRO cumple la restricción de sus parámetros; agrega uno";
                continue;
            }

            $revisadas++;
            $respuesta = $this->json($ruta->methods()[0], '/' . $uri);

            $cumpleContrato = $respuesta->status() === 401
                && $respuesta->json('status') === 401
                && $respuesta->json('codigo') === 'NO_AUTENTICADO'
                && is_string($respuesta->json('message')) && $respuesta->json('message') !== '';

            if (! $cumpleContrato) {
                $fallas[] = "{$clave} respondió {$respuesta->status()}: " . $respuesta->getContent();
            }
        }

        $this->assertGreaterThan(0, $revisadas, 'No se encontraron rutas protegidas en api/*');
        $this->assertSame([], $fallas, 'Estas rutas no responden 401 con el contrato estándar { status, codigo, message } sin sesión');
    }

    /**
     * Toda ruta pública está declarada. No se exige lo contrario: un proyecto puede quitar una
     * ruta pública de la plantilla (p. ej. reemplazar el login) o registrar una solo en algunos
     * entornos, sin editar este test.
     */
    public function test_toda_ruta_publica_esta_declarada(): void
    {
        $publicas = array_keys(array_filter($this->rutasApi(), fn (Route $ruta) => ! $this->exigeSesion($ruta)));
        $declaradas = array_merge(self::RUTAS_PUBLICAS_PLANTILLA, $this->rutasPublicasDelProyecto());

        $this->assertSame(
            [],
            array_values(array_diff($publicas, $declaradas)),
            'Estas rutas no exigen sesión y no están declaradas: decláralas en tests/rutas_publicas.php con la razón, o protégelas',
        );
    }

    /** @return list<string> */
    private function rutasPublicasDelProyecto(): array
    {
        $archivo = base_path('tests/rutas_publicas.php');

        return is_file($archivo) ? require $archivo : [];
    }

    /** @return array<string, Route> Rutas de api/*, indexadas por "MÉTODO uri". */
    private function rutasApi(): array
    {
        $rutas = [];

        foreach (app('router')->getRoutes()->getRoutes() as $ruta) {
            if (str_starts_with($ruta->uri(), 'api/')) {
                $rutas[$this->metodo($ruta) . ' ' . $ruta->uri()] = $ruta;
            }
        }

        return $rutas;
    }

    private function exigeSesion(Route $ruta): bool
    {
        return in_array('auth:api', $ruta->gatherMiddleware(), true)
            && ! in_array('auth:api', $ruta->excludedMiddleware(), true);
    }

    private function metodo(Route $ruta): string
    {
        return implode('|', array_diff($ruta->methods(), ['HEAD']));
    }

    /**
     * La URI con un valor de prueba en cada parámetro. Las restricciones de la ruta se evalúan
     * antes que el middleware: un valor que no las cumple daría 404 en vez de 401.
     * Devuelve null si ningún valor cumple la restricción de algún parámetro.
     */
    private function uriConParametros(Route $ruta): ?string
    {
        $uri = $ruta->uri();

        foreach ($ruta->parameterNames() as $parametro) {
            $valor = $this->valorParaParametro($ruta->wheres[$parametro] ?? null);

            if ($valor === null) {
                return null;
            }

            $uri = preg_replace('/\{' . preg_quote($parametro, '/') . '\??\}/', $valor, $uri);
        }

        return $uri;
    }

    private function valorParaParametro(?string $patron): ?string
    {
        if ($patron === null) {
            return self::VALORES_DE_PARAMETRO[0];
        }

        // whereIn (p. ej. un Enum): el patrón es una lista de valores separados por |
        if (preg_match('/^[\w-]+(\|[\w-]+)*$/', $patron)) {
            return explode('|', $patron)[0];
        }

        foreach (self::VALORES_DE_PARAMETRO as $valor) {
            if (preg_match('#^(?:' . $patron . ')$#u', $valor)) {
                return $valor;
            }
        }

        return null;
    }
}
