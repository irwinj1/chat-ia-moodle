# Documentación del proyecto

Esta carpeta guarda lo que es propio de un proyecto creado desde la plantilla: sus módulos, integraciones, endpoints, roles, términos del dominio y excepciones a las reglas de la plantilla.

La plantilla solo trae este README y nunca cambia nada más aquí. Por eso las actualizaciones de la plantilla (`ai/workflows/actualizar-plantilla.md`) no chocan con lo que el proyecto escriba en esta carpeta. El resto de `ai/` viene de la plantilla y no se edita en el proyecto.

## Archivos

Se crean cuando hacen falta; ninguno es obligatorio.

| Archivo          | Contenido |
|------------------|-----------|
| `backend.md`     | Módulos propios (carpetas, Services, endpoints), endpoints y reglas nuevas en módulos que vienen de la plantilla (por ejemplo, usuarios), integraciones, roles y permisos, traits y enums nuevos, convenciones propias que amplían la plantilla sin contradecirla. |
| `frontend.md`    | Módulos propios, pantallas nuevas en módulos que vienen de la plantilla, integraciones del navegador, rutas y pantallas que no siguen el módulo de referencia, convenciones propias que amplían la plantilla sin contradecirla. |
| `glosario.md`    | Términos del dominio del proyecto. Complementa `ai/context/glossary.md`. |
| `excepciones.md` | Reglas de la plantilla que el proyecto aplica distinto. |

Cada excepción de `excepciones.md` lleva tres datos:

```markdown
## Tope de paginación de la proyección

- **Regla:** `ai/context/architecture/backend.md`, "Validación (Form Requests)": `per_page` entre 1 y 100.
- **Excepción:** el listado de la proyección acepta hasta 500.
- **Motivo:** el asistente carga todas las líneas de una solicitud en una sola página.
```

## Cuándo se documenta

Solo cuando el cambio deja algo que otro desarrollador o agente necesita saber y no se deduce del código ni de las reglas de la plantilla.

| Se documenta | No se documenta |
|---|---|
| Un módulo, endpoint, pantalla o regla de negocio nuevos | Una corrección de un error |
| Un trait, enum o componente compartido nuevo | Un cambio que sigue lo ya documentado |
| Un término nuevo del dominio | Ajustes de validación, mensajes o estilos que no cambian una regla de la plantilla |
| Una excepción a una regla de la plantilla | Un refactor sin cambio de comportamiento |

- Si un caso de la derecha deja desactualizado algo documentado, se corrige igual.
- Un módulo nuevo siempre se documenta, aunque siga al de referencia.
- Lo que se documenta es breve: qué hace, dónde está y qué decisión no es obvia. No se describe el código línea por línea.

## Precedencia

- Las reglas de `ai/` y de `AGENTS.md` rigen; esta carpeta las complementa.
- Solo `excepciones.md` cambia una regla, y solo en lo que dice. Si otro archivo de esta carpeta contradice una regla, se señala antes de continuar.
- Cuando el proyecto reemplazó una parte del código base (por ejemplo, el login con email y contraseña por un proveedor de identidad), se documenta aquí (`Reemplaza "Módulos implementados → Auth" de ai/context/architecture/backend.md`) y la sección de la plantilla no se edita. Si solo lo amplía (un endpoint o una regla nueva en usuarios), se indica igual: `Amplía "Módulos implementados → Usuarios" de ai/context/architecture/backend.md`.
- No se copian reglas de la plantilla en esta carpeta: se enlazan con su archivo y sección.
