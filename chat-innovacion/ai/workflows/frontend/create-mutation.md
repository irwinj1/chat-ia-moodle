# Create Mutation

## Objetivo

Generar o modificar un composable utilizando TanStack Query Mutation siguiendo los estándares definidos por el proyecto.

---

## Entradas

El usuario debe proporcionar:

- nombre de la Mutation
- módulo al que pertenece
- operación a realizar (Create, Update o Delete)
- función de la capa API que debe consumir
- queries que deben invalidarse (si aplica)

---

## Proceso

1. Buscar si ya existe una Mutation equivalente.

2. Si existe:
- reutilizarla
- extenderla
- refactorizarla si es necesario

3. Si no existe, ANTES de generar código:
- Analiza los requerimientos y el tipado de los datos (Create, Update o Delete).
- Revisa mentalmente que tu diseño cumple exactamente con context/patterns/mutation.md.

4. Generar la nueva Mutation de forma definitiva, asegurando que esté correcta y bien tipada desde el primer intento, evitando reescribir el archivo posteriormente.

---

## Resultado esperado

Entregar únicamente el composable solicitado.