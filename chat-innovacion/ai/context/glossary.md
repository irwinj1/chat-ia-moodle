# Glosario

Términos y convenciones del proyecto que una IA debe conocer antes de generar código.

---

## Prefijos de tablas y modelos

| Prefijo | Uso                                                                | Tabla / Modelo               |
|---------|--------------------------------------------------------------------|------------------------------|
| `mnt_`  | Mantenimiento: entidades administradas mediante CRUD              | `mnt_usuario` / `MntUsuario` |
| `ctl_`  | Catálogo: valores de referencia que alimentan selects y relaciones | `ctl_estado` / `CtlEstado`   |

Las tablas van en español, singular y minúscula; el modelo usa el mismo prefijo en PascalCase.

Un catálogo puede tener su propio CRUD (por ejemplo, para que un administrador agregue unidades de medida) y sigue siendo `ctl_`. Lo que decide el prefijo es el rol de los datos: `ctl_` si otras tablas lo usan como valor de referencia, `mnt_` si es información del negocio con su propio ciclo de vida (solicitudes, usuarios, movimientos).

---

## Términos

| Término              | Significado                                                                                           |
|----------------------|-------------------------------------------------------------------------------------------------------|
| Módulo               | Dominio de negocio autocontenido. Backend: migración, modelo, requests, resource, service, controller y rutas. Frontend: `src/modules/<modulo>/`. |
| Módulo de referencia | **usuarios**: implementación completa que sirve de patrón para módulos nuevos.                        |
| Service              | Clase de `app/Services/{Modulo}/` que concentra la lógica de negocio del backend. Es lo único que un módulo usa de otro. |
| Resource             | Clase de `app/Http/Resources/{Modulo}/` que define el JSON que recibe el frontend.                    |
| Módulo dueño         | Módulo que escribe e interpreta una tabla `mnt_*`; los demás le piden esos datos a su Service.         |
| Contrato paginado    | Formato `{ data: [...], total: n }` que devuelven los listados; lo consume `fetchWithPagination`.      |
| `Paginable`          | Trait del backend que produce el contrato paginado (`paginarQuery`).                                  |
| `Search`             | Trait del backend para buscar texto sin distinguir mayúsculas ni tildes (`aplicarSearch`).            |
| Ruta pública         | Ruta que no exige JWT; se declara con `->withoutMiddleware('auth:api')`. Todo lo demás está protegido por defecto. |
| Contrato de error    | Formato único de los errores de la API: `{ status, codigo, message, errors?, details? }`. Lo arma `ApiExceptionHandler`. |
| `codigo`             | Identificador estable del error en MAYÚSCULAS (`VALIDACION`, `SIN_STOCK`); el frontend puede usarlo para lógica puntual. |
| `ReglaNegocioException` | Excepción para violaciones de reglas de negocio (422); su mensaje se muestra al usuario. |
| `ApiException`       | Excepción con mensaje para el usuario y status/código propios (p. ej. 401 de credenciales). |
| Integración          | Código que habla con un proveedor externo, en `integrations/` detrás de un contrato. Ver `architecture/integraciones.md`. |
| Job                  | Tarea diferida (ADR-015) en `app/Jobs/`; se despacha desde un Service y la ejecuta el worker. |
| Worker               | Proceso que ejecuta los Jobs de la cola (`queue`, perfil `queue` de Docker). |
| Scheduler            | Proceso que dispara las tareas programadas de `routes/console.php` (una sola instancia). |
| Layout `Dashboard`   | Layout con menú lateral; se asigna a una vista con `meta: { layout: 'Dashboard' }`.                   |
| Store global         | Estado de toda la app en `src/stores/` (`auth`, `app`).                                               |
| Store compartido     | Estado de UI reutilizable entre módulos en `src/shared/stores/` (`useDataTableStore`).                |
| Store de dominio     | Estado propio de un módulo, dentro de `src/modules/<modulo>/`.                                        |
