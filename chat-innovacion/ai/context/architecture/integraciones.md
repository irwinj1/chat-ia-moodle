# Integraciones con proveedores externos

Criterio común a backend y frontend para el código que habla con un servicio que no es nuestro: inicio de sesión con un proveedor de identidad, firma electrónica, otros servicios del Estado, SDK de terceros en el navegador. El correo tiene su propio criterio (ver "Correo").

La plantilla no trae integraciones. Al crear la primera, sigue la estructura de este documento: `app/Integrations/<Proveedor>/` en el backend y `src/modules/<modulo>/integrations/<proveedor>/` en el frontend.

## Correo

El correo es una excepción: **no** se crea una integración en `app/Integrations/`. La fachada `Mail` de Laravel ya es el contrato, y el proveedor (SMTP, servicio del Estado, log en local) se cambia con `MAIL_MAILER` y `config/mail.php` sin tocar código.

- El mensaje es un Mailable en `app/Mail/` (sufijo `Mail`, p. ej. `UsuarioCreadoMail`) y su plantilla va en `resources/views/mail/`, solo con interpolación `{{ }}`.
- El envío siempre es diferido: el Service del módulo despacha un Job y el Job delega en un Service que hace `Mail::to(...)->send(...)` (ver `ai/workflows/backend/create-job.md`). El Mailable no implementa `ShouldQueue`, porque ya corre dentro del Job.
- Los tests usan `Mail::fake()` y `Queue::fake()`.
- Solo se crea una integración en `app/Integrations/` si el proveedor de correo exige una API propia que `Mail` no cubre (plantillas remotas, envíos masivos con seguimiento). En ese caso aplica la regla general de este documento.

## Regla

El código específico del proveedor vive en una carpeta `integrations` **detrás de un contrato**. La lógica de la aplicación (Service en el backend, composable en el frontend) depende del contrato, nunca de la implementación: orquesta, no implementa el transporte.

Así, cambiar de proveedor, adoptar la librería oficial o mover la integración a un servicio central es reemplazar una implementación, sin tocar el flujo del sistema.

## Backend y frontend

| | Backend | Frontend |
|---|---|---|
| Dónde vive | `app/Integrations/<Proveedor>/` | `src/modules/<modulo>/integrations/<proveedor>/` si la usa un solo módulo; `src/core/integrations/<proveedor>/` si la usan varios |
| Contrato | `interface` PHP; *binding* en `AppServiceProvider::register()` | `interface` TS (prefijo `I`) en `types.ts` de la carpeta |
| Qué contiene | Cliente HTTP (fachada `Http` con `timeout`), configuración (`config/<proveedor>.php`), DTO de respuesta normalizada, excepción del proveedor | TS puro: sin Vue, axios, Pinia ni router. Ventanas, `postMessage`, redirecciones, SDK de terceros |
| Errores | Excepción que extiende `ApiException` (código y mensaje para el contrato estándar); nunca se expone el mensaje crudo del proveedor | Clase de error propia con un motivo tipado; el composable decide qué mostrar |
| Quién la usa | Solo un Service | Solo el composable del módulo |
| Tests | `Http::fake` | `window.open`, `MessageEvent`, `location` simulados |

Reglas comunes:

- Las credenciales y URLs del proveedor van en el backend (`config/` + `.env`). El frontend no guarda `client_secret` ni configura endpoints del proveedor si el backend puede entregárselos.
- La respuesta del proveedor se normaliza en la integración (DTO o tipo): el resto del sistema no conoce sus nombres de campos.
- Se registran en el log el estado HTTP y el código de error, nunca tokens ni datos personales.

## Síncrona o diferida (ADR-015)

- **Síncrona:** el usuario espera la respuesta para continuar (inicio de sesión, consulta en línea). El Service llama a la integración dentro de la solicitud.
- **Diferida:** el resultado no se necesita en la misma solicitud (envío de correos, sincronizaciones, reportes). El Service despacha un Job; el Job delega en un Service, que usa la integración. Ver `ai/workflows/backend/create-job.md`.

## Dónde ubicar el código en el monorepo

| Ubicación | Para qué | Cuándo |
|---|---|---|
| `integrations/` (dentro de `apps/backend` o `apps/frontend`) | Hablar con un proveedor externo | Siempre que haya un proveedor externo. Es el caso por defecto |
| `packages/` | Código que comparten **varias apps de este monorepo** (como `@monorepo/ts-config`) | Solo si hay un segundo consumidor dentro del monorepo. En Docker, el servicio que lo use necesita copiarlo en su Dockerfile (hoy el frontend solo copia `packages/ts-config`, que no se usa en tiempo de ejecución) |
| `apps/` | Algo que **se despliega** por separado (servicio propio, puerto, contenedor) | Solo si varios sistemas comparten el servicio, por ejemplo un login central para varios sistemas |
| Registro de paquetes de GitLab (Composer / npm) | Librerías que comparten **varios proyectos** | Cuando la librería tiene dueño y versiones publicadas. Se consume como dependencia detrás del mismo contrato |

No copies una librería de otro proyecto a `packages/`: crea una tercera versión que hay que sincronizar a mano. Si la librería oficial no está publicada, se porta como implementación del contrato en `integrations/` y se reemplaza cuando se publique.
