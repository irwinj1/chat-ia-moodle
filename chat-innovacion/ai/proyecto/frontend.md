# Frontend — chat-innovacion

Lo propio de este proyecto en `apps/frontend`. Amplía `ai/context/architecture/frontend.md`.

---

## Módulo chat

### Modo oscuro

Dos temas en `core/plugins/tema.ts`, un store `stores/tema.ts` con tres estados —`claro`, `oscuro` y `sistema` (el de por defecto)— y el cambio aplicado en `App.vue`, que es donde `useTheme()` puede usarse con Vuetify y Pinia ya instalados.

**El oscuro no es el claro invertido.** El azul institucional `#1214A8` da 1,4:1 sobre fondo oscuro: ilegible. La marca sube a `#8A8FF5` (6,24:1) conservando el tono. Dos trampas que costaron una medición cada una:

- `primarySoftBorder` copiado del claro daba **1:1** contra el `primary` nuevo — el borde del chip no existía. En oscuro ese borde **oscurece** en vez de aclarar: `#2E3396`.
- El panel lateral del chat estaba fijado a `#0F1535`, que contra el `surface` oscuro `#131629` da **1,00:1**: desaparecía. Por eso sus cinco colores salen de variables `--v-chat-panel-*` que cada tema define.

Los 15 pares de uso real se verifican **en los dos temas** con `describe.each` en `tema.spec.ts`. El test cazó el fallo de `primarySoftBorder` antes de que se viera en pantalla.

### Una columna de lectura, una sola variable

`--ancho-columna` y `--margen-columna` se declaran en `.pantalla-chat` y las heredan el selector, los mensajes y el compositor. Antes cada componente tenía su propio `780px` **y su propio padding**, unos por dentro y otros por fuera, así que los tres acababan en ejes distintos y el selector quedaba descuadrado respecto a la conversación.

### El chat ocupa la pantalla: `meta.pantallaCompleta`

`DashboardLayout` envuelve el contenido en un `v-container` con padding. Para el chat eso dejaba **un canalón blanco a la izquierda de la barra oscura y una franja al pie**, porque ese padding se sumaba a la altura que la vista ya había calculado.

Una ruta con `meta: { pantallaCompleta: true }` recibe un `div` en vez del contenedor, y `v-main` pasa a `height: 100vh` con `box-sizing: border-box` para que el `height: 100%` del hijo mida algo. Las demás pantallas traen su propio padding, así que no las afecta.

La altura del chat es `100%`, **no `calc(100vh - 112px)`**: ese 112 era un número adivinado y dejaba franja en cuanto la app-bar medía otra cosa.

### Con una sola entrada no se muestra `AppSidebar`

Un usuario normal solo tiene `chat`, y la barra de navegación se quedaba casi vacía ocupando ~245 px justo al lado del panel oscuro de conversaciones: dos columnas apiladas para un único enlace. `AppSidebar` se renderiza solo si `menuRoutes.length > 1`, y el botón de hamburguesa desaparece con ella — sin barra no hay nada que plegar.

Un ADMIN, con sus cuatro rutas, la conserva.

### Los botones «Inicio» y «Final» viven fuera de `.my-custom-pagination`

Son botones sueltos **junto** al componente de paginación, no dentro. La regla que les subía la opacidad nunca los alcanzó y se quedaban con el `0.26` de Vuetify: **1,30:1**, invisibles en los dos temas. Ahora el contenedor lleva la clase `.paginacion-tabla` y la regla cuelga de ahí.

Antes de dar por buena una regla CSS sobre un componente de Vuetify, conviene comprobar en el navegador que el selector alcanza el nodo: la opacidad declarada era `0.6` y la medida `0.26`.

### Los campos son `solo-filled`, no `outlined`

El `outlined` de Vuetify dibuja un rectángulo de radio 4px con la etiqueta flotante recortando su borde superior. En el login se veía como dos cajas de esquinas rectas con el texto superpuesto, junto a un botón redondeado.

El cambio está en los **defaults de Vuetify** (`VTextField`, `VTextarea`, `VSelect`), no vista por vista, y el aspecto en `src/assets/estilos.css`: radio `0.75rem`, relleno `surfaceVariant`, borde interior sutil y foco con halo. Esa hoja se importa **después** de `vuetify` en `main.ts`; antes perdería por orden de aparición.

Con `solo-filled` la etiqueta flotante estorba, así que los campos usan `placeholder` + `aria-label`.

**Dos trampas medidas en el navegador:**

- `rgba(var(--v-theme-primary), .14)` **es la forma correcta**. La variable contiene `18,20,168` (los tres componentes sueltos), y aun así `rgb(var(--…) / .14)` computa `none` en Chrome. Comprobado con las cuatro variantes antes de elegir.
- Vuetify añade `.v-field--focused` por JavaScript. La regla de foco lleva **también** `:focus-within`, o hay vías por las que el campo recibe foco sin ninguna señal visible.

- **Autofill de Chrome:** pinta su propio fondo ignorando el tema (era el gris sucio del login real). No se puede desactivar; se tapa con `-webkit-box-shadow: 0 0 0 1000px <fondo> inset`.

### El placeholder se lee sobre el campo, no sobre la página

Con campos rellenos el placeholder vive sobre `surfaceVariant`. En oscuro, `#8891B4` daba 4,33:1 ahí aunque cumpliera sobre el fondo de página; subido a `#929BBE` (4,91:1). `tema.spec.ts` comprueba ahora ambas superficies.

### La paleta es la de HubGOES, no una aproximación

Leída de sus variables CSS en producción. HubGOES la toma a su vez de simple.sv / login.gob.sv, así que es el azul institucional del Gobierno de El Salvador:

```
gob-50  #E9EFFA   gob-400 #3069CD   gob-900 #051C47
gob-100 #D6E2F6   gob-500 #0B4FC4   gris    #475067
gob-200 #BBCEEE   gob-600 #093F9D
gob-300 #6D95DC   gob-700 #072F76
```

El azul anterior (`#1214A8`) era **índigo-violeta**, de otra familia: se parecía al de una app SaaS, no al de un sitio de gobierno. `primary` es ahora `gob-500`, el panel lateral `gob-900` y el degradado del acceso admin `gob-700 → gob-900`.

**El modo oscuro se deriva de esa misma escala**, no de una paleta nueva: fondos del `gob-900` oscurecido y marca subida al `gob-300`. El `gob-500` sobre fondo oscuro da 2,5:1 y sería ilegible.

Dos valores no salen directos de la escala porque ninguno cumplía:

- **Activo del panel**: `gob-400` (`#3069CD`) es el único que da ≥3:1 contra el `gob-900` y ≥4,5:1 con texto blanco a la vez.
- **Placeholder claro**: `#626F88`. El primero que elegí daba 4,12:1 sobre el campo relleno y lo cazó el test.

### Valores tomados de hubgoes.egob.sv en producción

Medidos del sitio en vivo, no estimados de una captura:

- Tipografía **Sora** (`400;500;600;700`). Vuetify fija Roboto en sus propias reglas, así que hay que declararla sobre `.v-application` **y** sobre `.v-btn`, `.v-field`, `input`, `textarea`, `button`, que la redeclaran.
- Botones y chips en **píldora** (`999px`); los de icono siguen circulares.
- Tarjetas de radio **20px** con sombra en dos capas y `translateY(-3px)` al apuntar.
- Borde de tarjeta `#D6E2F6`.

**La sombra de HubGOES no sirve en modo oscuro.** Es `rgba(5,28,71,…)`, azul casi negro: sobre `#131629` da **1,08:1** y la tarjeta se ve plana. Cada tema define `--v-sombra-suave`, `--v-sombra-media` y `--v-borde-tarjeta`; en oscuro la separación la hace el borde, no la sombra.

**Las variables de `variables` se convierten a componentes RGB.** Un hex en `tema.ts` llega al CSS como `62, 70, 104`, así que hay que envolverlo: `1px solid rgb(var(--v-borde-tarjeta))`. Sin el `rgb()` el borde cae a blanco — pasó y se vio midiendo, no en el diff.

### El lenguaje visual viene de HubGOES

Decisión del usuario: el chat sigue la línea de HubGOES (`~/proyectos/plugins-innovacion`, `src/estilos.css`). Lo que se tomó de ahí:

- **Sin contornos duros.** Allí la información se separa por cambios de fondo y sombras suaves, no por marcos. El `outlined` de Vuetify dibujaba el único borde brillante de la pantalla y atraía la vista por encima de la conversación.
- **Radio de `0.75rem`** en los campos (`.campo`) y `999px` en los botones de acción.
- **Foco con halo**, no con borde: `box-shadow: 0 0 0 4px rgba(primary, .12)`.
- **Rótulo fuera del campo** (`.etiqueta-campo`), nunca la etiqueta flotante de Material, que recorta el borde superior y es un lenguaje que no se usa en ningún otro sitio del chat.

Ese rótulo es un `<span aria-hidden>` y no un `<label for>`: Vuetify no pone el `id` en el `<input>` real, así que el `for` apuntaría a un wrapper y el lector de pantalla no anunciaría nada. La etiqueta accesible va en el control con `aria-label`. El ESLint del repo lo detecta (`vuejs-accessibility/label-has-for`).

### `border: none` es tan necesario como el fondo en un `<button>`

El reset de la barra de conversaciones declaraba el fondo pero no el borde, y el navegador pintaba su borde 3D por defecto —`2px outset white`—, que sobre la barra oscura parecía un anillo de foco pegado. Era el único contorno duro de toda la barra. **Un `<button>` rediseñado necesita las dos declaraciones.**

### El botón del panel no puede usar el `primary` del tema claro

El panel lateral es oscuro en los **dos** temas, así que el azul institucional `#1214A8` sobre `#0F1535` da **1,43:1** y el botón desaparece dentro de la barra. Usa `--v-chat-panel-boton` (`#8A8FF5`) en ambos: 6,22:1 en claro y 6,60:1 en oscuro. Verificado en `tema.spec.ts`.

### Un `<button>` sin `background` hereda el gris del navegador

Chrome le da `#efefef`. En la barra oscura, con el texto claro encima, eso daba **1,05:1** y la conversación quedaba ilegible — texto casi blanco sobre gris casi blanco. El fondo nunca se deja implícito ahí.

El reset va con `:where(button)` para que tenga **especificidad 0**: declarado como selector normal ganaba a `.item--activo` por orden de aparición y dejaba el seleccionado sin su fondo. Se arregló un defecto creando otro, y solo se vio midiendo en el navegador.

### Los `v-icon` de Vuetify traen `opacity: .87`

Sobre la barra oscura eso basta para que el botón y los títulos se lean apagados. `ChatBarraConversaciones` los fuerza a `opacity: 1` con `:deep(.v-icon)`: esos colores ya están calculados contra `#0f1535` y atenuarlos los saca del contraste verificado.

### El diseño sigue el patrón de ChatGPT

Tres decisiones, y el motivo de cada una:

- **Mensajes en filas a ancho completo que alternan fondo**, no burbujas enfrentadas. Da más sitio al texto, que es lo que importa cuando la respuesta trae código o tablas, y elimina de raíz el problema de contraste entre dos burbujas casi del mismo color (`surfaceVariant` contra `surface` da 1,05:1).
- **Barra lateral oscura** (`#0f1535`), como HubGOES. Separa el historial del área de lectura sin una línea divisoria y baja el peso visual de una lista que se consulta de reojo. Es la única superficie oscura de la aplicación, así que sus colores van literales y no por tokens del tema.
  La conversación activa usa `#65697e` (**3,29:1** contra el fondo) más una barra de acento: `rgba(255,255,255,.16)` daba 1,60:1 y era imperceptible.
- **El botón de enviar va dentro del borde del compositor**, no al lado. El `textarea` crece hasta 200 px y entonces hace scroll.

La pantalla vacía ofrece tres sugerencias: en blanco no dice qué se le puede pedir.



`src/modules/chat/`, con la pantalla principal de la plataforma (`/chat`, nombre de ruta `chat`).

```
modules/chat/
├── api/
│   ├── chat.ts      peticiones Axios normales
│   └── stream.ts    consumo del SSE (no usa Axios; ver abajo)
├── components/
│   ├── ChatBarraConversaciones.vue
│   ├── ChatSelectores.vue
│   ├── ChatMensaje.vue
│   └── ChatEntrada.vue
├── composables/
│   ├── query/       useConversaciones, useMensajes, useModelos, useAgentes
│   ├── mutation/    useAddConversacion, useDeleteConversacion
│   └── useChatStream.ts
├── types/
└── views/ChatView.vue
```

### `api/stream.ts` no usa Axios

Es la única excepción a "toda comunicación HTTP pasa por `defaultAxiosConfig`". Motivo: hay que leer el cuerpo **a medida que llega**, y Axios en el navegador no expone el stream. Se usa `fetch` + `ReadableStream`.

Tampoco se usa `EventSource`, que es la API estándar de SSE: solo admite GET y no permite enviar cabeceras, así que no serviría ni para mandar el mensaje en el cuerpo ni para el `Authorization: Bearer`.

El `AbortController` que devuelve `consumirStreamDeChat()` **es** la cancelación: cerrar la conexión es la señal que el backend detecta para guardar el texto parcial. No hay endpoint de "detener".

Un error de validación o permisos (403, 404, 422, 429) llega como JSON con su status y **no** como stream: el backend valida antes de abrir el event stream.

### El selector de modelo necesita 420 px

Una clave como `gemini/gemini-3.1-pro-preview` mide **247 px** a 16 px de tipografía. Con `max-width: 340px` la zona de texto se quedaba en 264 px menos la flecha: justo al límite, y los nombres de modelo solo se alargan con el tiempo. Lleva además `text-overflow: ellipsis` sobre `.v-select__selection-text`, para que lo que no quepa se recorte en vez de empujar el campo.

### Un modelo retirado no desaparece de la conversación

El modelo con el que se abrió una conversación puede haber sido deshabilitado o desasignado después, y entonces no viene en `GET /api/modelos`. Un `v-select` cuyo `model-value` no figura entre sus `items` **muestra el valor crudo**: en pantalla aparecía el id (`36`) en lugar del nombre.

`ChatSelectores` añade ese modelo como una opción deshabilitada, con el nombre que trae `modelo_nombre` de la conversación, y avisa con un chip. Se lee qué modelo era sin dejar que se siga usando — el backend lo rechazaría igual.

### Estado de la respuesta en curso

`useChatStream` acumula el texto en memoria mientras llega. Al terminar invalida `["mensajes", id]` y `["conversaciones"]`, y la respuesta definitiva (con su id, estado y tokens) viene del backend. Así no hay dos fuentes de verdad sobre el mismo mensaje.

### La primera pregunta crea la conversación

`ChatView` no obliga a un paso previo: si no hay conversación abierta, al enviar el primer mensaje se crea una y después se envía. Por eso `useAddConversacion` no muestra mensaje de éxito.

### El asistente es opcional, y no se preselecciona

Lo único obligatorio para escribir es el modelo. El selector de asistente **no preselecciona nada** y trae una opción explícita "Sin asistente": por defecto esto es un chat general, y elegir un asistente especializado es la excepción. Si no hay agentes configurados, el selector no se muestra.

Es deliberado y distinto del modelo, que sí se preselecciona: sin modelo no se puede chatear, sin asistente sí.

---

## Módulo configuración

`src/modules/configuracion/`, en `/configuracion`. **Solo la ve un ADMIN**: la ruta la emite `AuthService::rutasPermitidas()` únicamente para ese rol, y el backend la protege aparte con el middleware `EsAdministrador`. El menú no es la autorización, solo su reflejo.

Tres pestañas, en el orden en que se usan:

1. **Modelos disponibles** — qué modelos existen y cuáles están habilitados. El interruptor llama a `PATCH /api/modelos/{id}`. Botón para sincronizar con el proxy.
2. **Modelos por rol** — la base que recibe todo usuario de un rol, incluidas las cuentas que se registren después. `PUT /api/roles/{rol}/modelos`.
3. **Permisos por usuario** — excepciones que se **suman** a lo que da el rol. `PUT /api/usuarios/{id}/modelos`.

El orden no es casual: lo normal es habilitar modelos, dárselos al rol, y solo entonces hacer excepciones. La tercera pestaña dice "además de los que da su rol" para que nadie crea que esa lista es el acceso total de la persona.

Con el rol `ADMIN` elegido se avisa de que la lista no añade nada: un administrador ya usa todos los modelos habilitados.

Decisiones:

- **Solo se pueden asignar modelos habilitados.** Asignar uno deshabilitado no tendría efecto: `GET /api/modelos` filtra por `activo`. La lista de la segunda pestaña ya viene filtrada, y si no hay ninguno habilitado se avisa y se remite a la primera pestaña.
- **Guardar es explícito**, no al marcar cada casilla: el endpoint reemplaza el conjunto entero, así que una petición por clic dispararía una ráfaga de escrituras. El botón se habilita solo cuando lo elegido difiere de lo guardado.
- **Se avisa cuando el usuario es ADMIN**, porque sus asignaciones no cambian nada: ya usa todos los modelos habilitados. Para eso `UsuarioResource` expone `rol`.
- **Habilitar un modelo invalida también `["modelos"]`**, no solo el catálogo: el selector del chat debe reflejarlo sin recargar.

---

## Markdown de la respuesta del modelo

`src/shared/utils/functions/markdown.ts` — **es compartido, no del módulo**: cualquier pantalla que muestre texto de un modelo debe usarlo.

`markdown-it` con `html: false` más DOMPurify con lista blanca estricta. Es una excepción a la prohibición de `v-html` de `AGENTS.md`; está registrada en `ai/proyecto/excepciones.md` y cubierta por `__tests__/markdown.spec.ts`.

Ningún componente debe llamar a `markdown-it` por su cuenta.

Detalle no obvio: DOMPurify valida contra `ALLOWED_URI_REGEXP` todo atributo que no considere seguro, y `target`/`rel` no están en su lista interna. Sin `ADD_URI_SAFE_ATTR: ["target", "rel"]`, los enlaces pierden ambos y dejan de abrirse con `noopener`.

---

## Reemplaza el tema de `core/plugins/vuetify.ts`

El tema vive ahora en `src/core/plugins/tema.ts`, separado de `vuetify.ts`. Motivo: `vuetify.ts` importa los estilos de Vuetify, y un test que solo necesita los colores no debería arrastrar CSS (vitest falla con `Unknown file extension ".css"`).

### Las variables CSS llevan el nombre TAL CUAL

Vuetify genera `--v-theme-<nombre de la entrada>`, sin convertir nada: `onPrimary` produce `--v-theme-onPrimary`, **no** `--v-theme-on-primary`.

Escribirlo con guion apunta a una variable que no existe, el navegador no hereda nada y el color cae a negro. Así es como el número de la página activa de `AppDataTable` quedó invisible sobre el fondo azul: el CSS pedía `--v-theme-on-primary`.

Lo mismo vale para los **props de color** de los componentes: `color="surface-variant"` en un `v-pagination` no pinta nada, porque ese token no existe. Esta es la vía que hay que revisar primero cuando el CSS parece correcto y aun así se ve mal.

`__tests__/variablesTema.spec.ts` recorre todos los `.vue`, `.ts` y `.css` de `src/` y **falla** si aparece una `--v-theme-*`, una clase `text-`/`bg-` o un prop `color=`/`active-color=` que no corresponda a ninguna entrada del tema. Ignora los comentarios, para poder explicar el error sin dispararlo.

### `active-color` pinta el texto, no el fondo

En `v-pagination` con `variant="outlined"`, `active-color` colorea el **número** del botón activo. Combinarlo con un CSS que pone el fondo azul da número azul sobre fondo azul. El estado activo de `AppDataTable` se resuelve solo en CSS, y hay que apagar `.v-btn__overlay` además de fijar `.v-btn__content`: Vuetify pinta ahí, no en el botón.

Los specs quedan fuera de `tsconfig.app.json` (`exclude`): usan APIs de Node y los tipa `tsconfig.vitest.json`, que sí incluye `"node"` en `types`.

### Nombres de los tokens

Siguen la nomenclatura Material 3: `primary`, `onPrimary`, `primaryContainer`, `surface`, `onSurface`, `surfaceVariant`, `onSurfaceVariant`, `outline`, `outlineVariant`, `placeholder`.

**No se usan nombres que empiecen por `text` o `bg`.** Vuetify genera una clase `text-<color>` y `bg-<color>` por cada entrada del tema: un token llamado `text-primary` produciría la clase `text-text-primary`. Los colores viejos de la plantilla (`textColor`, `captionColor`, `subtitleColor`, `tertiary`, `accent`, `neutral`, `secondary`) se eliminaron y sus 33 usos se migraron.

Los estados interactivos (`primary-hover`) van en `variables`, no en `colors`: un estado no es un color del tema.

### Accesibilidad

Las 15 combinaciones de uso real cumplen WCAG 2.1 AA. `core/plugins/__tests__/tema.spec.ts` las verifica y **falla** si alguien baja un contraste.

Cuatro valores de la propuesta original no cumplían y se reemplazaron por otros calculados:

| Token | Antes | Ratio | Ahora | Ratio |
|---|---|---|---|---|
| `placeholder` | `#9CA3AF` | 2,54 | `#6B7280` | 4,83 |
| `outline` (bordes) | `#D1D5DB` | 1,47 | `#878F9E` | 3,25 |
| borde del chip sobre el panel azul | — | 1,56 | `primarySoftBorder #8A8FF5` | 4,33 |

**La burbuja del asistente no puede distinguirse solo por el color de fondo:** `surfaceVariant` contra `surface` da 1,05:1, y ningún gris lo bastante claro llega a 3:1 contra blanco. Por eso `ChatMensaje` le pone **borde `outline` y avatar del agente**. Si alguien quita el borde, la burbuja deja de ser perceptible para quien no distingue bien los colores.

---

## Ruta raíz

`/` redirige a `chat`, no a `home`: el chat es la pantalla principal de la plataforma.

---

## Las dos entradas

| Ruta | Para quién | Diseño |
|---|---|---|
| `/login` | Usuarios | Dos pasos: correo → código. Panel azul institucional |
| `/acceso-admin` | Administradores | Correo y contraseña. **Panel oscuro** |

El fondo oscuro de la entrada de administración no es decoración: son dos puertas distintas y conviene que no se confundan de un vistazo. El backend rechaza a un usuario normal en `/acceso-admin` con 403, pero mejor que ni lo intente.

Cada pantalla enlaza a la otra. El de usuario lo hace en letra pequeña: es la salida de excepción, no una alternativa equivalente.

### El login de usuario tiene dos pasos en un mismo componente

No son dos rutas: el paso 2 necesita el correo del paso 1, y una ruta aparte obligaría a pasarlo por la URL o por un store. El campo del código se enfoca en `nextTick` al cambiar de paso, **no con `autofocus`**: ese atributo mueve el foco nada más cargar la página, antes de que un lector de pantalla haya anunciado de qué va la pantalla (y ESLint lo rechaza).

La cuenta atrás para reenviar refleja `CODIGO_ESPERA_REENVIO` del backend, que responde 429 si se pide antes.

## Registro

`/registro`, en el módulo auth. **No pide contraseña y no abre sesión**: al crear la cuenta el backend envía el primer código y la vista redirige a `/login` con el correo ya puesto en la URL, para no obligar a reescribirlo. Declarada en `publicRoutes` del guard junto con `login`: sin esas dos entradas el guard redirige al login a quien no tenga token, y no habría forma de crear una cuenta.

`useAuth` concentra las cuatro mutaciones (`login`, `registro`, `solicitarCodigo`, `verificarCodigo`) y comparte `iniciarSesion()`: login y canje de código devuelven el mismo payload, así que guardar la sesión es un único sitio.

Las rutas públicas del guard son `login`, `login-admin` y `registro`. Sin esas tres entradas, quien no tenga token acaba redirigido al login incluso estando ya en él.

---

## Rol y estado en el formulario de usuarios

`UserFormDialog` tiene selector de rol e interruptor de estado. **Los dos se deshabilitan cuando el administrador se está editando a sí mismo**, y esos campos tampoco se envían: el backend lo rechaza con 422, así que ofrecerlo sería ofrecer una acción que falla.

El hint del selector dice qué implica cada rol, porque "Usuario" y "Administrador" por sí solos no explican que uno solo ve el chat.

---

## Conexión individual a Moodle

`MoodleConnectionDialog.vue` se abre desde el pie de la barra de conversaciones. Consulta las claves autorizadas y las conexiones propias; el usuario introduce su token una vez, el control es de tipo password y el formulario lo vacía tras una validación exitosa. Las mutaciones invalidan `['moodle', 'connections']`; el token nunca se guarda en Pinia ni en el frontend.

La API del módulo está en `modules/moodle/api/moodle.ts`. La lista de instancias devuelve solo claves/nombres, no URLs. El listado de cursos y categorías usa la identidad asociada a la conexión validada. Si hay una conexión activa, el diálogo permite preparar un curso: primero muestra el plan y la creación en Moodle solo ocurre tras pulsar «Confirmar creación».

---

## Centro de Agentes, Aprobaciones y Workspace

`src/modules/agentes/` (`api/motorAgente.ts`, `types/IAgenteMotor.ts`, `components/CentroAgentesDialog.vue`) se abre desde el pie de la barra de conversaciones junto al acceso a Moodle. Permite revisar y resolver aprobaciones Tipo B, aprobar/rechazar propuestas de evaluación Moodle IA, cancelar ejecuciones de agentes, gestionar archivos/memorias privadas del workspace y consultar el consumo diario y la auditoría personal.
