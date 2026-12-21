# Create Job (Backend)

## Objetivo

Mover una operación costosa fuera del flujo de la petición HTTP siguiendo el procesamiento diferido desacoplado (ADR-015): la petición solo registra la intención y un worker la ejecuta después.

Contexto obligatorio: `context/architecture/backend.md` (sección "Procesamiento diferido").

---

## ¿Debe ser un Job?

Sí, si la operación cumple al menos una:

- Envía correos o notificaciones.
- Llama a un servicio externo (API de terceros, integración).
- Genera reportes, exportaciones o archivos que superan los umbrales de abajo.
- Procesa lotes de registros que superan los umbrales de abajo.
- Puede tardar más de ~2 segundos o su falla no debe romper la respuesta al usuario.

No, si el usuario necesita el resultado en la misma respuesta (p. ej. validar stock antes de confirmar una salida) y la operación queda dentro de los umbrales.

### Umbrales

| Operación | Síncrona si… | Si no, Job |
|---|---|---|
| Importar un archivo | Pesa ≤ 2 MB y tiene ≤ 1 000 filas de datos (sin contar el encabezado) | Job que procesa el archivo y deja el resultado consultable (estado y filas no aplicadas) |
| Generar un archivo (exportación o reporte) | ≤ 1 000 filas | Job que genera el archivo, lo guarda en `storage` y avisa cuando está listo |
| Escribir un lote de registros | ≤ 500 registros en una sola transacción | Job que procesa en bloques de 500 |
| Cualquier operación | Tiempo esperado < 2 s | Job, aunque cumpla los límites de tamaño |

Los umbrales se combinan: una importación síncrona de hasta 1 000 filas escribe en transacciones de hasta 500 registros. Si cada fila es costosa (por ejemplo, hashear una contraseña), el tiempo manda: con más de 2 s esperados va a un Job aunque tenga pocas filas.

Los límites se eligieron por el `memory_limit` de 128 MB de la imagen y para no mantener transacciones largas en PostgreSQL. Se ajustan con mediciones reales. Para archivos, ver también `context/patterns/archivos.md`.

---

## Proceso

1. Crear la clase en `app/Jobs/` con nombre en español, verbo + objeto + sufijo `Job` (`EnviarCorreoAprobacionJob`, `GenerarReporteInventarioJob`).
2. Implementar `ShouldQueue` y usar el trait `Queueable`.
3. El constructor recibe solo lo necesario: identificadores o modelos (los modelos se vuelven a consultar al ejecutarse).
4. `handle()` es delgado: delega la lógica al Service correspondiente (ADR-010). El Job no contiene reglas de negocio.
5. Despachar desde el Service, no desde el Controller: `EnviarCorreoAprobacionJob::dispatch($franquicia->id);`. Si el Service guarda datos en una transacción, despachar después de que se confirme, para que el worker no lea datos que todavía pueden revertirse.
6. El Job debe ser **idempotente**: el worker lo reintenta hasta 3 veces si falla. Si hace falta una marca para saber que ya se ejecutó (p. ej. una columna `*_at`), se guarda en la tabla del módulo dueño.
7. Si es una tarea periódica, registrarla en `routes/console.php` (ver "Tareas programadas" en `context/architecture/backend.md`).
8. Si envía correos: Mailable en `app/Mail/` y plantilla en `resources/views/mail/`, sin integración propia (ver "Correo" en `context/architecture/integraciones.md`).

---

## Resultado esperado

```php
class GenerarReporteInventarioJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $idAlmacen) {}

    public function handle(ReporteService $reporteService): void
    {
        $reporteService->generarInventario($this->idAlmacen);
    }
}
```

Para probarlo localmente: `docker compose --profile queue up -d` (worker y scheduler).
