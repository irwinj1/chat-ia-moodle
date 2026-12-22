import type { ThemeDefinition } from "vuetify";

/**
 * Tema institucional de chat-innovacion.
 *
 * La paleta es la de **HubGOES** (hubgoes.egob.sv), leída de sus variables
 * CSS en producción, que a su vez la toma de simple.sv / login.gob.sv. No es
 * una aproximación: son los mismos valores.
 *
 *   gob-50  #E9EFFA   gob-400 #3069CD   gob-900 #051C47
 *   gob-100 #D6E2F6   gob-500 #0B4FC4   gris    #475067
 *   gob-200 #BBCEEE   gob-600 #093F9D
 *   gob-300 #6D95DC   gob-700 #072F76
 *
 * Vive aparte de `vuetify.ts` a propósito: ese archivo importa los estilos de
 * Vuetify, y un test que solo necesita los colores no debería arrastrar CSS.
 *
 * Todas las combinaciones de uso real cumplen WCAG 2.1 AA (4.5:1 para texto
 * normal, 3:1 para texto grande y elementos no textuales). Los contrastes se
 * verifican en `__tests__/tema.spec.ts`, que falla si alguien baja un color
 * por debajo del mínimo.
 *
 * Los nombres siguen la nomenclatura Material 3 que usa Vuetify. No se usan
 * nombres como `textColor` ni `text-primary`: Vuetify genera una clase
 * `text-<color>` y `bg-<color>` por cada entrada del tema, así que un token
 * llamado `text-primary` produciría la clase absurda `text-text-primary`.
 * Los estados (hover) van como variables CSS, no como colores del tema.
 */
export const lightTheme: ThemeDefinition = {
  dark: false,
  colors: {
    // Marca: el azul institucional gob-500
    primary: "#0B4FC4",
    onPrimary: "#FFFFFF",
    "on-primary": "#FFFFFF",
    primaryContainer: "#E9EFFA",
    onPrimaryContainer: "#072F76",
    "on-primaryContainer": "#072F76",
    primarySoft: "#3069CD",
    onPrimarySoft: "#FFFFFF",
    "on-primarySoft": "#FFFFFF",
    primarySoftBorder: "#BBCEEE",

    // Superficies. El fondo suave es el inicio del degradado de HubGOES.
    surface: "#FFFFFF",
    onSurface: "#051C47",
    "on-surface": "#051C47",
    surfaceVariant: "#F7F9FE",
    "surface-variant": "#F7F9FE",
    onSurfaceVariant: "#475067",
    "on-surface-variant": "#475067",
    "on-surfaceVariant": "#475067",
    background: "#F7F9FE",
    onBackground: "#051C47",
    "on-background": "#051C47",

    // Bordes y texto auxiliar
    outline: "#7C8BA8",
    outlineVariant: "#D6E2F6",
    // #626F88 y no #6B7A94: el placeholder se lee sobre el campo relleno
    // (#F7F9FE), donde el anterior daba 4,12:1. Lo cazó el test.
    placeholder: "#626F88",

    // Estados
    error: "#B3261E",
    onError: "#FFFFFF",
    "on-error": "#FFFFFF",
    success: "#146C43",
    onSuccess: "#FFFFFF",
    "on-success": "#FFFFFF",
    warning: "#8A5300",
    onWarning: "#FFFFFF",
    "on-warning": "#FFFFFF",
    info: "#0B4FC4",
    onInfo: "#FFFFFF",
    "on-info": "#FFFFFF",
  },
  variables: {
    // Un estado no es un color del tema: es una variación de uno
    "primary-hover": "#093F9D",
    "border-color": "#7C8BA8",
    "border-opacity": 1,

    // Panel lateral de conversaciones: el gob-900, el azul más profundo de
    // la escala. Es oscuro en los dos temas.
    "chat-panel": "#051C47",
    "chat-panel-texto": "#E3EAF8",
    "chat-panel-apagado": "#A8BBDD",
    // gob-400: 3,19:1 contra el panel y 5,21:1 con el texto blanco. Los
    // azules más oscuros de la escala no llegaban a 3:1.
    "chat-panel-activo": "#3069CD",
    "chat-panel-marca": "#6D95DC",
    // El panel es oscuro en ambos temas, así que su botón usa el azul claro
    // también en el claro: el gob-500 sobre el gob-900 da 1,75:1.
    "chat-panel-boton": "#6D95DC",
    "chat-panel-boton-hover": "#8FB0E6",
    "chat-panel-boton-texto": "#041025",

    // Sombras de HubGOES, derivadas del gob-900
    "sombra-suave": "0 1px 2px rgba(5, 28, 71, .04), 0 8px 24px -8px rgba(5, 28, 71, .12)",
    "sombra-media": "0 2px 4px rgba(5, 28, 71, .06), 0 16px 40px -12px rgba(5, 28, 71, .18)",
    "borde-tarjeta": "#D6E2F6",
  },
};

export default lightTheme;

/**
 * Tema oscuro.
 *
 * HubGOES no tiene modo oscuro, así que este se **deriva de su misma escala
 * azul** en vez de inventar una paleta nueva: los fondos salen del gob-900
 * oscurecido y la marca sube al gob-300 (`#6D95DC`), que es el tono claro de
 * esa misma familia.
 *
 * No es el claro invertido: el gob-500 `#0B4FC4` da 2,5:1 sobre fondo oscuro
 * y sería ilegible. Es la regla general del modo oscuro — los colores
 * saturados y oscuros tienen que subir de luminosidad.
 */
export const darkTheme: ThemeDefinition = {
  dark: true,
  colors: {
    // Marca aclarada al gob-300 para que se vea sobre fondo oscuro
    primary: "#6D95DC",
    onPrimary: "#041025",
    "on-primary": "#041025",
    primaryContainer: "#143061",
    onPrimaryContainer: "#CFDEF6",
    "on-primaryContainer": "#CFDEF6",
    primarySoft: "#3069CD",
    onPrimarySoft: "#FFFFFF",
    "on-primarySoft": "#FFFFFF",
    // En oscuro el borde del chip OSCURECE sobre el azul claro, al revés que
    // en el tema claro: copiarlo tal cual daría 1:1 y el borde no existiría.
    primarySoftBorder: "#1D3A6B",

    // Superficies. surfaceVariant tiene que separarse lo suficiente de
    // surface o las filas del asistente no se distinguen.
    surface: "#0A1630",
    onSurface: "#E3EAF8",
    "on-surface": "#E3EAF8",
    surfaceVariant: "#1A2F58",
    "surface-variant": "#1A2F58",
    onSurfaceVariant: "#A8BBDD",
    "on-surface-variant": "#A8BBDD",
    "on-surfaceVariant": "#A8BBDD",
    background: "#071023",
    onBackground: "#E3EAF8",
    "on-background": "#E3EAF8",

    // Bordes y texto auxiliar
    outline: "#5A6E96",
    outlineVariant: "#27395F",
    // El placeholder vive sobre el campo relleno (surfaceVariant), que es
    // donde se lee: ahí es donde tiene que cumplir, no sobre la página.
    placeholder: "#93A6C9",

    // Estados: los mismos tonos pero desaturados y claros
    error: "#FF8A9B",
    onError: "#3B0A12",
    "on-error": "#3B0A12",
    success: "#6BD99A",
    onSuccess: "#06301A",
    "on-success": "#06301A",
    warning: "#F5C464",
    onWarning: "#3A2600",
    "on-warning": "#3A2600",
    info: "#7FB8F5",
    onInfo: "#06233F",
    "on-info": "#06233F",
  },
  variables: {
    "primary-hover": "#8FB0E6",
    "border-color": "#5A6E96",
    "border-opacity": 1,

    "chat-panel": "#061328",
    "chat-panel-texto": "#E3EAF8",
    "chat-panel-apagado": "#A8BBDD",
    "chat-panel-activo": "#2A4F8C",
    "chat-panel-marca": "#6D95DC",
    "chat-panel-boton": "#6D95DC",
    "chat-panel-boton-hover": "#8FB0E6",
    "chat-panel-boton-texto": "#041025",

    // Sombras más profundas y un borde visible: sobre fondo oscuro la
    // sombra de HubGOES da 1,08:1 y no separa nada, así que el contorno
    // hace el trabajo.
    "sombra-suave": "0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px -8px rgba(0, 0, 0, .5)",
    "sombra-media": "0 2px 4px rgba(0, 0, 0, .4), 0 16px 40px -12px rgba(0, 0, 0, .6)",
    "borde-tarjeta": "#27395F",
  },
};
