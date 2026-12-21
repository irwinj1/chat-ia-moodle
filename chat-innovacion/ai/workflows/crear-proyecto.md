# Workflow — Crear un proyecto desde la plantilla

Para empezar un proyecto nuevo con la plantilla monorepo-vue-laravel. El proyecto parte de un **tag** de la plantilla, en un repositorio propio y con un solo commit inicial: no trae el historial de la plantilla ni queda conectado a ella para subir cambios. Las versiones nuevas se aplican después con `ai/workflows/actualizar-plantilla.md`.

Para sumarse a un proyecto que ya existe no se usa este workflow: se clona el repositorio del proyecto.

Este workflow se sigue solo cuando se pide expresamente crear un proyecto desde la plantilla. Ante un pedido ambiguo, el agente pregunta antes de seguirlo: el paso 3 borra `.git`.

---

## Qué no hacer

| No | Por qué |
|---|---|
| `git clone -b template-v1 …` y seguir trabajando ahí | Trae todo el historial de la plantilla y `origin` queda apuntando a la plantilla: un `git push` intentaría subir a ella. |
| Hacer un *fork* de la plantilla | Mismo problema: el proyecto hereda el historial y la relación con la plantilla. |
| Partir de la punta de `template-v1` en vez de un tag | El proyecto no sabe de qué versión partió, y la primera actualización tiene que adivinarlo. |
| Renombrar contenedores, puertos o la base en `docker-compose.yml` | Es un archivo de la plantilla: cada versión que lo toque daría conflicto. Ver "Varios proyectos en la misma máquina". |
| Editar `ai/` o cambiar sus ejemplos al dominio del proyecto | Son de la plantilla. Lo propio va en `ai/proyecto/`. |

---

## Pasos

1. **Elegir la versión:** la última publicada, salvo que haya un motivo para otra.

   ```bash
   git ls-remote --tags --refs --sort=-v:refname <url-del-repositorio-de-la-plantilla> "v*" | head -3
   ```

2. **Crear el repositorio del proyecto en GitLab, vacío** (sin README ni licencia), con el nombre del proyecto.

3. **Bajar el tag sin historial** y empezar un repositorio nuevo:

   ```bash
   git clone --depth 1 --branch <version> <url-del-repositorio-de-la-plantilla> <nombre-proyecto>
   cd <nombre-proyecto>
   rm -rf .git            # PowerShell: Remove-Item -Recurse -Force .git
   git init -b main
   ```

4. **Instalar dependencias del host**, que además activa los git hooks (commitlint, lint-staged):

   ```bash
   pnpm install
   ```

5. **Adaptar solo lo que es del proyecto:**
   - `AGENTS.md`: la descripción de "Proyecto" (sin mencionar la versión de la plantilla) y la "Rama base" (por ejemplo `dev`). La línea "Versión de la plantilla" se deja como viene: es la versión de partida.
   - `README.md` de la raíz: es del proyecto; se reescribe con su nombre y lo que haga falta.
   - `package.json` de la raíz: el campo `name`.

   Nada más en este commit. Los `.env` no se versionan: se crean desde los `.env.example` (`README.md`, "Variables de entorno").

6. **Commit inicial:**

   ```bash
   git add -A
   git update-index --chmod=+x apps/backend/docker/entrypoint.sh   # en Windows se registra sin permiso de ejecución
   git commit -m "chore: inicializar proyecto desde plantilla monorepo-vue-laravel <version>"
   ```

7. **Comprobar que solo cambió lo del paso 5.** Se agrega el remoto de la plantilla, que también se usa en las actualizaciones:

   ```bash
   git remote add plantilla <url-del-repositorio-de-la-plantilla>
   git fetch plantilla refs/tags/<version>:refs/plantilla/<version> --no-tags
   git diff --stat plantilla/<version> HEAD
   ```

   Deben aparecer solo `AGENTS.md`, `README.md` y `package.json`. Si aparece otro archivo, se revisa antes de subir: cualquier diferencia con la plantilla es un conflicto futuro.

8. **Subir.** El hook pre-push corre PHPStan dentro del contenedor `backend`, así que antes se levanta el entorno (`README.md`, "Levantar el entorno con Docker"):

   ```bash
   docker compose up -d --build
   git remote add origin <url-del-repositorio-del-proyecto>
   git push -u origin main
   git checkout -b dev
   git push -u origin dev
   ```

9. **Configurar GitLab:** rama por defecto la rama base (`dev`), `main` y `dev` protegidas (sin push directo, todo por MR) y, si el equipo lo usa, la integración de avisos.

10. **Empezar a trabajar** en ramas nuevas desde la rama base (`AGENTS.md`, "Ramas"):
    - Módulos propios con los workflows de `ai/agents/master.md`.
    - Lo propio se documenta en `ai/proyecto/` según "Cuándo se documenta" de su README.
    - Las versiones nuevas de la plantilla se aplican con `ai/workflows/actualizar-plantilla.md`; la versión de partida está en `AGENTS.md`.

---

## Casos

| Caso | Qué hacer |
|---|---|
| Varios proyectos en la misma máquina | Los contenedores se llaman igual en todos (`monorepo_*`) y usan los mismos puertos. Cada desarrollador crea un `compose.override.yml` personal (ignorado por git) con otros `container_name` y puertos (`ports: !override [...]`); no se edita `docker-compose.yml`. Compose carga un solo archivo override, así que no se versiona otro. |
| El proyecto reemplaza el login o el módulo usuarios | Se reemplaza en un cambio propio, después del commit inicial, y se documenta en `ai/proyecto/backend.md` ("Reemplaza …"). Las secciones de la plantilla no se editan. |
| El repositorio de GitLab se creó con un commit inicial (README) | Se integra antes del primer push: `git pull origin main --allow-unrelated-histories`, se resuelve el README dejando el del proyecto y se sube. |
| Se partió de `template-v1` sin tag | Se identifica la versión como en "Primera actualización de un proyecto" (`ai/workflows/actualizar-plantilla.md`) y se deja en "Versión de la plantilla" de `AGENTS.md`. |
| `git diff --stat` del paso 7 muestra archivos reformateados | lint-staged reformateó archivos de la plantilla al hacer el commit. Se avisa a quien mantiene la plantilla para formatearlos allí; mientras tanto se aceptan (son solo formato) y se resuelven en la primera actualización. |
