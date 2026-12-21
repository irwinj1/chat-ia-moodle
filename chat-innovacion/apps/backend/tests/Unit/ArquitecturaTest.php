<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Reglas de organización por módulo y de dependencias entre capas
 * (ver "Organización por módulo" en ai/context/architecture/backend.md).
 *
 * Analiza el código fuente sin cargar Laravel: lee los `use` y los nombres
 * de clase completos de cada archivo.
 */
class ArquitecturaTest extends TestCase
{
    /** Capas que se agrupan en una subcarpeta por módulo: carpeta => namespace base. */
    private const CAPAS_POR_MODULO = [
        'Http/Controllers/Api' => 'App\\Http\\Controllers\\Api\\',
        'Http/Requests'        => 'App\\Http\\Requests\\',
        'Http/Resources'       => 'App\\Http\\Resources\\',
        'Services'             => 'App\\Services\\',
    ];

    /**
     * Clases que aún están en la raíz de su capa. Solo para migraciones en curso:
     * un archivo nuevo nunca se agrega aquí.
     */
    private const PENDIENTES_DE_MIGRAR = [];

    /** @var array<string, array{referencias: string[], funciones: string[]}> */
    private array $analisis = [];

    #[DataProvider('capasPorModulo')]
    public function test_las_clases_estan_en_la_subcarpeta_de_su_modulo(string $carpeta): void
    {
        $enLaRaiz = [];

        foreach (glob($this->rutaApp($carpeta) . '/*.php') as $archivo) {
            $relativo = $carpeta . '/' . basename($archivo);

            if (! in_array($relativo, self::PENDIENTES_DE_MIGRAR, true)) {
                $enLaRaiz[] = $relativo;
            }
        }

        $this->assertSame([], $enLaRaiz, "Mueve estas clases a app/{$carpeta}/<Modulo>/");
    }

    public static function capasPorModulo(): array
    {
        return array_combine(
            array_keys(self::CAPAS_POR_MODULO),
            array_map(fn (string $carpeta) => [$carpeta], array_keys(self::CAPAS_POR_MODULO)),
        );
    }

    public function test_los_controllers_solo_usan_clases_de_su_modulo(): void
    {
        $violaciones = [];

        foreach ($this->clases('Http/Controllers/Api') as $clase => $referencias) {
            $modulo = $this->modulo($clase, 'Http/Controllers/Api');

            foreach ($referencias as $referencia) {
                if (str_starts_with($referencia, 'App\\Models\\') || $referencia === 'Illuminate\\Support\\Facades\\DB') {
                    $violaciones[] = "{$clase} usa {$referencia}: los datos se obtienen a través de un Service";

                    continue;
                }

                foreach (['Services', 'Http/Requests', 'Http/Resources'] as $capa) {
                    $otroModulo = $this->modulo($referencia, $capa);

                    if ($modulo !== null && $otroModulo !== null && $otroModulo !== $modulo) {
                        $violaciones[] = "{$clase} usa {$referencia}: un Controller solo usa clases de su módulo ({$modulo}); "
                            . 'lo que necesite de otro módulo lo pide su Service';
                    }
                }
            }
        }

        $this->assertSame([], $violaciones);
    }

    public function test_los_services_no_dependen_de_la_capa_http(): void
    {
        $violaciones = [];

        foreach ($this->clases('Services') as $clase => $referencias) {
            foreach ($referencias as $referencia) {
                if (str_starts_with($referencia, 'App\\Http\\') || str_starts_with($referencia, 'Illuminate\\Http\\')) {
                    $violaciones[] = "{$clase} usa {$referencia}: el Service devuelve datos, el Controller arma la respuesta";
                }
            }

            foreach (['response', 'abort', 'abort_if', 'abort_unless'] as $funcion) {
                if (in_array($funcion, $this->funcionesLlamadas($clase), true)) {
                    $violaciones[] = "{$clase} llama a {$funcion}(): el Service devuelve datos o lanza ReglaNegocioException/ApiException";
                }
            }
        }

        $this->assertSame([], $violaciones);
    }

    public function test_los_services_no_leen_el_usuario_autenticado(): void
    {
        $violaciones = [];

        foreach ($this->clases('Services') as $clase => $referencias) {
            // El módulo Auth es el único que trabaja con la sesión
            if ($this->modulo($clase, 'Services') === 'Auth') {
                continue;
            }

            foreach ($referencias as $referencia) {
                if (in_array($referencia, ['Illuminate\\Support\\Facades\\Auth', 'Auth'], true)) {
                    $violaciones[] = "{$clase} usa {$referencia}: el Controller le pasa el usuario que ejecuta la acción";
                }
            }

            if (in_array('auth', $this->funcionesLlamadas($clase), true)) {
                $violaciones[] = "{$clase} llama a auth(): el Controller le pasa el usuario que ejecuta la acción";
            }
        }

        $this->assertSame([], $violaciones, 'Un Service también corre desde Jobs y comandos, donde no hay sesión');
    }

    public function test_no_hay_dependencias_circulares_entre_modulos(): void
    {
        $dependencias = [];

        foreach ($this->clases('Services') as $clase => $referencias) {
            $modulo = $this->modulo($clase, 'Services');

            foreach ($referencias as $referencia) {
                $otroModulo = $this->modulo($referencia, 'Services');

                if ($modulo !== null && $otroModulo !== null && $otroModulo !== $modulo) {
                    $dependencias[$modulo][$otroModulo] = true;
                }
            }
        }

        $ciclos = [];

        foreach (array_keys($dependencias) as $modulo) {
            $this->buscarCiclos($modulo, [$modulo], $dependencias, $ciclos);
        }

        $this->assertSame([], array_values(array_unique($ciclos)), 'Hay módulos que dependen en círculo: al menos uno debe dejar de depender del siguiente');
    }

    /**
     * Recorre las dependencias desde el último módulo del camino y guarda cada ciclo
     * encontrado, empezando por su módulo de menor nombre para no repetirlo.
     *
     * @param  array<string, array<string, true>>  $dependencias
     */
    private function buscarCiclos(string $actual, array $camino, array $dependencias, array &$ciclos): void
    {
        foreach (array_keys($dependencias[$actual] ?? []) as $siguiente) {
            $posicion = array_search($siguiente, $camino, true);

            if ($posicion !== false) {
                $ciclo = array_slice($camino, $posicion);
                $inicio = array_search(min($ciclo), $ciclo, true);
                $ciclo = [...array_slice($ciclo, $inicio), ...array_slice($ciclo, 0, $inicio)];
                $ciclos[] = implode(' -> ', [...$ciclo, $ciclo[0]]);

                continue;
            }

            $this->buscarCiclos($siguiente, [...$camino, $siguiente], $dependencias, $ciclos);
        }
    }

    /**
     * Clases de una capa con las clases que referencian.
     *
     * @return array<string, string[]>
     */
    private function clases(string $carpeta): array
    {
        $clases = [];
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->rutaApp($carpeta)));

        foreach ($iterador as $archivo) {
            if ($archivo->getExtension() !== 'php') {
                continue;
            }

            [$clase, $referencias, $funciones] = $this->analizar($archivo->getPathname());
            $this->analisis[$clase] = ['referencias' => $referencias, 'funciones' => $funciones];
            $clases[$clase] = $referencias;
        }

        return $clases;
    }

    private function funcionesLlamadas(string $clase): array
    {
        return $this->analisis[$clase]['funciones'];
    }

    /**
     * @return array{0: string, 1: string[], 2: string[]} clase, referencias y funciones globales llamadas
     */
    private function analizar(string $ruta): array
    {
        $tokens = array_values(array_filter(
            \PhpToken::tokenize(file_get_contents($ruta)),
            fn (\PhpToken $token) => ! $token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT]),
        ));

        $namespace = '';
        $nombre = basename($ruta, '.php');
        $referencias = [];
        $funciones = [];

        foreach ($tokens as $i => $token) {
            $siguiente = $tokens[$i + 1] ?? null;
            $anterior = $tokens[$i - 1] ?? null;

            if ($token->is(T_NAMESPACE) && $siguiente?->is(T_NAME_QUALIFIED)) {
                $namespace = $siguiente->text;
            } elseif ($token->is(T_USE) && $siguiente?->is([T_NAME_QUALIFIED, T_STRING])) {
                $referencias[] = $siguiente->text;
            } elseif ($token->is(T_NAME_FULLY_QUALIFIED)) {
                $referencias[] = ltrim($token->text, '\\');
            } elseif (
                $token->is(T_STRING) && $siguiente?->text === '('
                && ! $anterior?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW])
            ) {
                $funciones[] = strtolower($token->text);
            }
        }

        return [$namespace . '\\' . $nombre, array_values(array_unique($referencias)), array_values(array_unique($funciones))];
    }

    /** Módulo de una clase dentro de una capa, o null si no pertenece a la capa o está en su raíz. */
    private function modulo(string $clase, string $carpeta): ?string
    {
        $base = self::CAPAS_POR_MODULO[$carpeta];

        if (! str_starts_with($clase, $base)) {
            return null;
        }

        $partes = explode('\\', substr($clase, strlen($base)));

        return count($partes) > 1 ? $partes[0] : null;
    }

    private function rutaApp(string $carpeta): string
    {
        return dirname(__DIR__, 2) . '/app/' . $carpeta;
    }
}
