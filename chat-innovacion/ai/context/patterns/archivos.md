# Archivos subidos (Backend)

Criterio para endpoints que reciben un archivo y lo procesan (importar una plantilla, cargar un Excel o un CSV). Aplica ADR-016: la validación de entrada es una barrera previa al negocio.

---

## Validación en el FormRequest

```php
public function rules(): array
{
    return [
        'archivo' => ['required', 'file', 'extensions:xlsx,ods,csv', 'max:2048'],
    ];
}

public function messages(): array
{
    return [
        'archivo.extensions' => 'El archivo debe ser .xlsx, .ods o .csv',
        'archivo.max'        => 'El archivo no puede superar 2 MB',
    ];
}
```

- Siempre `extensions` (o `mimes`) y `max`. Solo `file` y `max` aceptan cualquier archivo.
- Mensajes sin punto final.
- El tamaño máximo sigue los umbrales de `ai/workflows/backend/create-job.md`.

---

## Lectura del archivo

- **Librería antes que parser propio:** `openspout/openspout` (lee en streaming, usa poca memoria) o `phpoffice/phpspreadsheet`. Un parser propio de ZIP, XLSX u ODS tiende a fallar con archivos reales o maliciosos.
- Si aun así se escribe un lector propio, va en su propia clase (no mezclado con las reglas de negocio del Service) y con tests unitarios.
- **Límites de procesamiento:** tamaño máximo descomprimido, número de filas y número de columnas. Al superarlos, `ReglaNegocioException` (422). Un archivo comprimido de pocos KB puede ocupar cientos de MB en memoria.
- El Controller lee el contenido del archivo y se lo pasa al Service; el Service no usa `Illuminate\Http`.

---

## Contenido

- **Encabezados:** las columnas se buscan por nombre. Si falta una obligatoria, 422. Nunca usar posiciones fijas como respaldo: un archivo con otro orden modificaría datos equivocados sin avisar.
- **Codificación:** aceptar UTF-8 y Windows-1252/ISO-8859-1, que es como Excel guarda los CSV. Convertir a UTF-8 antes de leer los encabezados.
- **Números:** documentar el formato aceptado. Si se aceptan CSV separados por `;`, la coma suele ser el separador decimal (`1,5`) y el punto el de miles (`1.234,56`).
- **Resultado:** informar las filas que no se aplicaron y por qué, o responder 422 si ninguna aplica. Un 200 que no cambió nada confunde al usuario.

---

## Tests

- Archivo de otro tipo (422).
- Archivo sin encabezado obligatorio (422).
- Archivo que supera los límites (422).
- CSV en Windows-1252 con tildes en los encabezados.
- Formato numérico aceptado y rechazado.
- Ninguna fila coincide (422).
