# Workflow — Actualizar un proyecto a una versión nueva de la plantilla

Para proyectos creados desde la plantilla monorepo-vue-laravel. Se aplica la diferencia entre dos tags de la plantilla como un parche: el proyecto recibe los cambios sin el historial de la plantilla. No se hace `merge`, `rebase` ni `cherry-pick` de ramas de la plantilla.

En los comandos, `<actual>` y `<nueva>` son tags de la plantilla, por ejemplo `v1.5.0` y `v1.5.2`. Para crear un proyecto nuevo, ver `ai/workflows/crear-proyecto.md`.

Este workflow se sigue solo cuando se pide expresamente actualizar a una versión de la plantilla. Ante un pedido ambiguo ("actualiza el proyecto", "actualiza las dependencias"), el agente pregunta antes de seguirlo.

---

## Qué es de quién

| Archivo | Dueño | En el proyecto |
|---|---|---|
| `ai/` (salvo `ai/proyecto/`) | Plantilla | Se actualiza con el parche. No se editan sus reglas ni se cambian sus ejemplos al dominio del proyecto. |
| `ai/proyecto/` | Proyecto | La plantilla solo trae su `README.md`. Aquí va todo lo propio (ver ese README). |
| `AGENTS.md` | Plantilla | El proyecto edita solo la descripción de "Proyecto" y la "Rama base". |
| `README.md` (raíz) | Proyecto | Se excluye del parche. Si la versión nueva cambia algo útil del README, se copia a mano. |
| `apps/*/README.md` | Plantilla | Se actualizan con el parche y no se editan en el proyecto. Lo propio va en el `README.md` de la raíz o en `ai/proyecto/`. |
| Código base (`core/`, `shared/`, `Traits/`, módulo usuarios, Docker, hooks) | Plantilla | Se actualiza con el parche; si el proyecto lo adaptó, puede haber conflictos (paso 6). |
| Módulos propios | Proyecto | El parche no los toca. |
| `apps/backend/tests/rutas_publicas.php` | Proyecto | La plantilla lo trae vacío y no lo cambia; ahí van las rutas públicas del proyecto. Las de los módulos de la plantilla están en `RutasProtegidasTest.php`, que es de la plantilla. |

---

## Primera actualización de un proyecto

Para un proyecto que nunca usó este workflow: se creó desde la plantilla y no se actualizó, o se actualizó de otra forma (copiando archivos, con `merge`). Además de los pasos, la primera vez:

1. **Versión de origen.** `AGENTS.md` todavía no tiene "Versión de la plantilla". Se busca en el último commit `chore: actualizar a plantilla ... vX.Y.Z`, en el `README.md` o en el primer commit. Si no se sabe, se traen los tags candidatos (paso 3) y se elige el que tenga menos diferencias con el código base del proyecto:

   ```bash
   git diff --stat plantilla/<candidato> HEAD -- apps/backend/app/Traits apps/frontend/src/core apps/frontend/src/shared
   ```

   Ante la duda, se elige la versión más antigua: un cambio que el proyecto ya tiene igual se aplica sin conflicto, pero uno que falta por elegir una versión más nueva no llega nunca.

2. **Ordenar la documentación** (sección siguiente), si el proyecto editó `ai/` o `AGENTS.md`.

3. **Archivos que el proyecto movió, renombró o borró.** Si el parche toca un archivo que ya no existe, `git apply` responde `<archivo>: does not exist in index` y **no aplica nada**, aunque liste otros archivos como "cleanly". Se excluye ese archivo al generar el parche y su cambio se pasa a mano donde quedó el código:

   ```bash
   git diff plantilla/<actual> plantilla/<nueva> --output=../plantilla.patch -- . ':(exclude)README.md' ':(exclude)<archivo>'
   ```

4. **Más conflictos que en las siguientes.** Es normal: cada adaptación acumulada aparece ahora. Se resuelven con el paso 6.

5. **Lo que llega por primera vez.** El parche agrega la línea "Versión de la plantilla" en `AGENTS.md`, la carpeta `ai/proyecto/` (solo su README) y esta guía. Desde la siguiente actualización, la versión se lee de `AGENTS.md`.

Un proyecto que no comparte historial con la plantilla (se creó copiando archivos) se actualiza igual: el método solo compara dos tags de la plantilla y no necesita historial común.

---

## Antes del primer parche: ordenar la documentación (una sola vez)

En un proyecto que ya editó archivos de `ai/` de la plantilla, cada edición se convierte en un conflicto en cada versión. Antes del primer parche se ordena en un commit propio (`docs(ai): mover la documentación propia a ai/proyecto/`), en la misma rama del paso 2 y antes del parche. Para ver qué cambió el proyecto, después del paso 3:

```bash
git diff plantilla/<actual> HEAD -- ai AGENTS.md
```

Las ediciones suelen ser de estos tipos:

| Tipo | Ejemplo | Qué hacer |
|---|---|---|
| Datos del proyecto | Nombre y descripción, rama base `dev` | Se quedan en `AGENTS.md`, en "Proyecto" y "Rama base". Si la descripción menciona una versión de la plantilla, se quita: la versión va solo en "Versión de la plantilla". |
| Ejemplos de la plantilla cambiados al dominio | `UsuarioService` → `SolicitudCompraService` en una tabla de rutas o un ejemplo de Job | Se revierten a la versión de la plantilla: no agregan reglas y generan conflictos. |
| Documentación de lo propio | Módulos, integraciones, endpoints, roles, traits y enums nuevos, términos del glosario | Se mueven a `ai/proyecto/backend.md`, `frontend.md` o `glosario.md`. |
| Excepciones a una regla | Otro nombre para el Request del listado, otro tope de `per_page` | Se mueven a `ai/proyecto/excepciones.md`, con la regla, la excepción y el motivo. |
| Código base adaptado | Campos nuevos en el módulo usuarios (documento de identidad, usuario vinculado) | Se documenta la diferencia en `ai/proyecto/backend.md` o `frontend.md`, citando la sección que amplía; la sección de la plantilla se deja como está. |
| Código base reemplazado | El login con email y contraseña cambiado por un proveedor de identidad | Se documenta en `ai/proyecto/` indicando qué sección de la plantilla reemplaza; la sección de la plantilla se deja como está. |
| Documentación que sirve a todos los proyectos | Una advertencia de despliegue que faltaba en la plantilla | Se propone en la plantilla y se revierte en el proyecto. Si se necesita antes de que salga la versión, va en `ai/proyecto/excepciones.md` y se borra al actualizar. |
| Corrección de código que viene de la plantilla | Un error en un trait de `app/Traits/` | Se mantiene en el proyecto, se propone en la plantilla y el mensaje del commit o la descripción del MR lo dice. No va en `excepciones.md`, salvo que contradiga algo escrito en `ai/`: entonces esa diferencia se anota ahí hasta que llegue la versión que la trae. Al actualizar, ver el paso 6. |

---

## Pasos

1. **Versión actual.** Está en `AGENTS.md` ("Versión de la plantilla"). Si no aparece, es la primera actualización con este workflow: ver "Primera actualización de un proyecto".

2. **Rama nueva** desde la rama base actualizada, sin cambios pendientes:

   ```bash
   git checkout -b chore/plantilla-<nueva>
   ```

3. **Remoto de la plantilla** (se agrega una sola vez) y los dos tags:

   ```bash
   git remote add plantilla <url-del-repositorio-de-la-plantilla>
   git fetch plantilla refs/tags/<actual>:refs/plantilla/<actual> refs/tags/<nueva>:refs/plantilla/<nueva> --no-tags
   ```

   - `fetch` trae los archivos de la plantilla para poder comparar; el historial del proyecto no cambia.
   - Los tags quedan como `plantilla/<version>` y no como tags del proyecto: no chocan con sus propios tags ni se suben con `git push --tags`.

4. **Revisar qué trae:**

   ```bash
   git show -s plantilla/<nueva>
   git diff --stat plantilla/<actual> plantilla/<nueva>
   ```

5. **Generar y aplicar el parche.** El archivo va fuera del repositorio para no subirlo por error:

   ```bash
   git diff plantilla/<actual> plantilla/<nueva> --output=../plantilla.patch -- . ':(exclude)README.md'
   git apply --3way ../plantilla.patch
   ```

   - Se puede saltar versiones: de la v1.5.0 a la v1.5.2 directo.
   - `--3way` aplica los archivos que el proyecto no tocó y fusiona los que sí. Donde los dos cambiaron las mismas líneas, deja marcas de conflicto como un `merge`.
   - Si hubo conflictos, `git apply` termina con error y lista los archivos "with conflicts": es lo esperado, se resuelven en el paso 6. "Falling back to direct application" en un archivo nuevo es normal.
   - En PowerShell no se usa `git diff > archivo` ni `git diff | git apply`: PowerShell 5.1 reescribe el texto (BOM o UTF-16 al redirigir, otra codificación en la tubería) y el parche no se aplica. `--output` funciona en cualquier terminal.

6. **Resolver conflictos.** `git status` los lista como `UU`. En cada uno se conserva la regla nueva de la plantilla y la adaptación del proyecto:
   - Un archivo de `ai/` de la plantilla: si la documentación ya está ordenada, se toma la versión de la plantilla; si el conflicto trae contenido del proyecto, ese contenido va a `ai/proyecto/`.
   - Tests: si los dos agregaron tests en el mismo lugar, se dejan ambos.
   - Si el bloque de la plantilla trae algo que el proyecto borró o cambió a propósito (un test, un método, una opción), se toma solo lo nuevo de la plantilla. Si lo borrado debe volver, se decide aparte y se explica en el MR.
   - Código base adaptado: se aplica el cambio de la plantilla sobre la versión del proyecto (por ejemplo, si la plantilla reordenó los bloques de un layout que el proyecto amplió, se deja el script del proyecto en la posición nueva).
   - `pnpm-lock.yaml` o `composer.lock`: no se resuelven a mano; se toma la versión del proyecto y se regenera con `pnpm install` o `composer update <paquete>`.
   - `AGENTS.md`, "Versión de la plantilla": va la versión nueva.
   - Una corrección propia que la versión nueva ya trae: en esas líneas se toma la de la plantilla y se conservan las demás adaptaciones del archivo. Si la anotó en `ai/proyecto/excepciones.md`, se borra. Si las dos correcciones son idénticas, `--3way` no marca conflicto.

   Después de resolver un archivo: `git add <archivo>`. `git add` acepta un archivo con marcas olvidadas; antes del commit se comprueba que no quede ninguna (no debe imprimir nada):

   ```bash
   git diff --cached --check
   ```

7. **Dependencias, migraciones y variables.** Si el parche cambió `package.json`, `composer.json`, migraciones o `.env.example`: `pnpm install`, `docker compose exec backend composer install`, `docker compose exec backend php artisan migrate` y las variables nuevas en el `.env` propio.

8. **Validar** con los comandos de "Comandos" en `AGENTS.md` (tests, PHPStan, `scramble:analyze`, type-check, lint y tests del frontend) y el build: `pnpm --filter @monorepo/frontend build`.

9. **Commit y MR.** El parche va en un solo commit, después del de ordenar la documentación si lo hubo:

   ```bash
   git commit -m "chore: actualizar a plantilla monorepo-vue-laravel <nueva>"
   ```

   Se audita (`ai/agents/backend/auditoria-backend.md` y `ai/agents/frontend/auditoria-frontend.md`) y entra por MR como cualquier cambio. Al terminar se borra `../plantilla.patch`.

---

## Errores frecuentes

| Error | Causa | Solución |
|---|---|---|
| `error: patch failed` / `does not apply` | Se aplicó sin `--3way`, o faltan los archivos de la plantilla | `git fetch` de los dos tags (paso 3) y aplicar con `--3way` |
| `corrupt patch`, o el parche no aplica nada | El parche se generó en PowerShell con `>` o con una tubería | Generarlo con `--output` |
| `does not match index` | Hay cambios sin commit en archivos que toca el parche | Partir de una rama limpia |
| `does not exist in index` (y no se aplica nada) | El proyecto movió, renombró o borró un archivo que el parche toca | Excluirlo con `':(exclude)<archivo>'` y pasar su cambio a mano ("Primera actualización de un proyecto") |
| `would clobber existing tag` | Los tags de la plantilla se trajeron como tags y el proyecto tiene uno con el mismo nombre | Traerlos a `refs/plantilla/` (paso 3) |
| Commits de la plantilla en el historial | Se hizo `merge` o `cherry-pick` | Deshacer y aplicar el parche |

---

## Al publicar una versión de la plantilla

Solo en el repositorio de la plantilla:

- El MR de la versión actualiza "Versión de la plantilla" en `AGENTS.md`, para que el parche la cambie en los proyectos.
- El tag es anotado, va sobre el commit de merge en `template-v1` y su mensaje resume los cambios (`git show -s` lo muestra en el paso 4).
- Un tag publicado no se mueve: una corrección sale como una versión nueva.
- La plantilla no agrega archivos en `ai/proyecto/` salvo su `README.md`.
- **Aviso a los equipos.** Al subir el tag, la integración de Google Chat del repositorio (Configuración → Integraciones → Google Chat, solo el evento de tags) publica el aviso en el espacio del equipo. Ese mensaje trae solo el nombre y el enlace del tag, así que después se crea un *Release* desde el tag (Despliegue → Releases → Nuevo release) con la nota para los proyectos: qué cambió, qué es urgente (correcciones de seguridad o de datos) y que se actualiza con este workflow. Si el aviso no llega al espacio, se envía a mano.
