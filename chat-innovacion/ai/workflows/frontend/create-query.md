# Create Query

## Objetivo

Generar o modificar un composable utilizando TanStack Query siguiendo los estándares definidos por el proyecto.

---

## Entradas

El usuario debe proporcionar:

- nombre de la Query
- módulo al que pertenece
- función de la capa API que debe consumir
- parámetros de la consulta (si aplica)

---

## Proceso

1. Buscar si ya existe una Query equivalente.

2. Si existe:
- reutilizarla
- extenderla
- refactorizarla si es necesario

3. Si no existe, ANTES de generar código:
- Analiza los requerimientos y el tipado de los datos de la API.
- Revisa mentalmente que tu diseño cumple exactamente con context/patterns/query.md.

4. Generar la nueva Query de forma definitiva, asegurando que esté correcta y bien tipada desde el primer intento, evitando reescribir el archivo posteriormente.

---

## Resultado esperado

Entregar únicamente el composable solicitado.