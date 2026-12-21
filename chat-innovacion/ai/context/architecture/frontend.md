# Frontend — Vue 3

## Stack

* Vue 3.5
* TypeScript
* Vuetify
* TanStack Query
* Pinia
* Vue Router
* Axios
* Vuelidate
* Leaflet

## Explicación de la arquitectura

La arquitectura sigue el patrón **Feature Modules + Shared + Core** para mejorar su escalabilidad y claridad. La responsabilidad de cada carpeta es la siguiente:

* **core**: Contiene únicamente la infraestructura de la aplicación. Aquí se ubican el router principal, la configuración de la API (interceptores), los plugins, los layouts y las integraciones con proveedores externos que usan varios módulos (`core/integrations/`). No debe contener componentes de UI ni lógica de negocio.
* **shared**: Contiene todos los recursos reutilizables entre múltiples módulos. Aquí se ubican componentes verdaderamente compartidos (como botones, modales), composables globales, stores de UI compartidos (como `useDataTableStore`), constantes, utilidades, tipos y assets compartidos. Ningún elemento de `shared` debe depender de módulos de negocio.
* **stores**: Contiene los stores globales de la aplicación, es decir, el estado global (como `auth.ts` o `app.ts`). Los stores específicos de un dominio de negocio no van aquí.
* **modules**: Es la ubicación principal de toda la lógica de negocio. Cada módulo representa un dominio de negocio y debe ser autocontenido. Toda la lógica (api, componentes, composables, stores, tipos, vistas y su propio router) que pertenezca a un dominio se encuentra dentro de su respectivo módulo.

## Estructura `src/`

```text
src/
├── core/
│   ├── api/
│   ├── integrations/      ← si aplica (proveedores externos compartidos entre módulos)
│   ├── layouts/
│   ├── plugins/
│   └── router/
│
├── shared/
│   ├── assets/
│   ├── components/
│   ├── composables/
│   ├── constants/         ← si aplica (constantes compartidas)
│   ├── stores/
│   ├── types/
│   └── utils/
│
├── stores/
│   ├── auth.ts
│   └── app.ts
│
├── modules/
│   ├── auth/
│   │   ├── api/
│   │   ├── components/    ← si aplica
│   │   ├── composables/
│   │   ├── integrations/  ← solo si el módulo habla con un proveedor externo
│   │   │   └── <proveedor>/
│   │   ├── types/
│   │   ├── views/
│   │   ├── router.ts
│   │   └── store.ts       ← si aplica (estado propio del módulo)
│   │
│   ├── users/
│   │   ├── api/
│   │   ├── components/
│   │   ├── composables/
│   │   ├── types/
│   │   ├── views/
│   │   ├── router.ts
│   │   └── store.ts       ← si aplica (estado propio del módulo)
│   │
│   └── ...
│
├── App.vue
└── main.ts
```

## Convenciones

### Router y Navegación

* Cada módulo debe definir su propio `router.ts` si tiene vistas asociadas.
* Al crear una nueva ruta principal para un módulo, SIEMPRE se debe agregar la propiedad `meta: { layout: 'Dashboard' }` (u otro layout correspondiente) para que la vista se renderice dentro de la estructura general de la aplicación.
* Toda ruta lleva `name`: el guard (`src/core/router/index.ts`) autoriza por nombre comparando contra `allowedRoutes`.
* El menú y el acceso salen solo de `allowedRoutes`, que manda el backend. No se agregan filtros ni interruptores paralelos en el frontend; si un módulo se apaga, se apaga en el backend.
* Ocultar una ruta en el frontend no protege su API: la autorización la hace el backend.
* La ruta inicial y los enlaces "Inicio" no repiten `"/home"` como texto fijo: usan una sola constante o la primera ruta de `allowedRoutes`.
* Excepciones y comportamiento del guard (`src/core/router/index.ts`):
  - `meta.bypassPermissions`: si está presente en la ruta, se autoriza el acceso directo sin consultar `allowedRoutes`.
  - `allowedRoutes` vacío: el guard no bloquea la navegación y deja pasar cualquier ruta. Es un punto débil conocido, no una regla a imitar: queda pendiente endurecerlo (bloquear por defecto) con su test en la siguiente versión. La API sigue protegida porque la autoriza el backend.
  - Layouts restringidos: solo se bloquean hacia `NotFound` las rutas no autorizadas cuyo layout sea `Dashboard` o `Default`.

### Reglas Generales

* Imports absolutos usando `@/`. ESLint lo hace cumplir con `no-restricted-imports`: rechaza cualquier ruta relativa (`./` o `../`) dentro de `src/`. La regla solo revisa las sentencias `import`/`export`: no cubre `vi.mock(...)`, `import.meta.glob(...)` ni el `import()` dinámico, que también se escriben con `@/` (`vi.mock('@/modules/auth/api/auth')`, `import.meta.glob('@/shared/components/**/*.vue')`).
* Componentes en PascalCase.
* Composables con prefijo `use`.
* Constantes en `UPPER_SNAKE_CASE`.
* Un módulo representa un dominio de negocio.
* Los componentes reutilizables viven en `shared`.
* Los componentes específicos viven dentro del módulo.
* Los stores globales viven en `src/stores`.
* Los stores de `src/stores` no importan routers ni código de ejecución de `modules/`; solo se permiten tipos con `import type`.
* Los stores de UI reutilizables entre módulos viven en `src/shared/stores`.
* Los stores de dominio viven dentro del módulo.
* Toda la lógica de negocio debe permanecer encapsulada dentro de `modules`.
* Evitar mover elementos a `shared` únicamente porque "podrían reutilizarse"; solo deben estar allí cuando realmente sean compartidos.

### Integraciones externas

* El código que habla con un proveedor externo desde el navegador (ventanas emergentes, `postMessage`, redirecciones a otro dominio, SDK de terceros) va en `integrations/<proveedor>/`, detrás de una interfaz definida en su `types.ts`.
* La integración es TS puro: no importa Vue, axios, Pinia ni el router. Se prueba sola, simulando `window`.
* Los composables orquestan (piden datos al backend con `api/`, guardan la sesión, navegan, muestran mensajes) y usan la integración solo a través de su interfaz; no implementan el transporte.
* Si la integración la usa un solo módulo, vive en el módulo; si la usan varios, en `core/integrations/`.
* Criterio completo (backend y frontend, `packages/` vs `apps/`): `ai/context/architecture/integraciones.md`.