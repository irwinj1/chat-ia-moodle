import { describe, it, expect } from "vitest";
import type { ThemeDefinition } from "vuetify";
import { lightTheme, darkTheme } from "@/core/plugins/tema";

/**
 * El tema institucional debe cumplir WCAG 2.1 AA.
 *
 * Este test existe para que un cambio de color no rompa la accesibilidad sin
 * que nadie se entere: si alguien baja un contraste por debajo del mínimo,
 * la suite falla con el par exacto y el ratio obtenido.
 */

const luminancia = (hex: string): number => {
  const limpio = hex.replace("#", "");
  const canales = [0, 2, 4].map((i) => parseInt(limpio.slice(i, i + 2), 16) / 255);
  const lineal = canales.map((c) => (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)));
  return 0.2126 * lineal[0] + 0.7152 * lineal[1] + 0.0722 * lineal[2];
};

const contraste = (a: string, b: string): number => {
  const [claro, oscuro] = [luminancia(a), luminancia(b)].sort((x, y) => y - x);
  return Math.round(((claro + 0.05) / (oscuro + 0.05)) * 100) / 100;
};

const colorDe = (tema: ThemeDefinition, nombre: string): string => {
  const valor = tema.colors?.[nombre];
  if (typeof valor !== "string") throw new Error(`El tema no define el color "${nombre}"`);
  return valor;
};

/** Los dos temas se someten a las mismas reglas */
const temas: [string, ThemeDefinition][] = [
  ["claro", lightTheme],
  ["oscuro", darkTheme],
];

/** [frente, fondo, mínimo, para qué] */
const combinaciones: [string, string, number, string][] = [
  ["onPrimary", "primary", 4.5, "texto del botón primario"],
  ["onPrimaryContainer", "primaryContainer", 4.5, "conversación activa en la barra lateral"],
  ["onPrimarySoft", "primarySoft", 4.5, "texto del chip sobre el panel azul"],
  ["primarySoftBorder", "primary", 3.0, "borde del chip sobre el panel azul"],
  ["onSurface", "surface", 4.5, "texto principal"],
  ["onSurface", "surfaceVariant", 4.5, "texto de la respuesta del asistente"],
  ["onSurfaceVariant", "surface", 4.5, "metadatos: hora y modelo"],
  ["onSurfaceVariant", "surfaceVariant", 4.5, "metadatos dentro de la burbuja"],
  ["placeholder", "surface", 4.5, "placeholder de los inputs"],
  // Los campos son `solo-filled`: el placeholder se lee sobre el relleno
  // del campo (surfaceVariant), no sobre el fondo de la página.
  ["placeholder", "surfaceVariant", 4.5, "placeholder dentro del campo relleno"],
  ["onSurface", "surfaceVariant", 4.5, "texto escrito dentro del campo"],
  ["outline", "surface", 3.0, "borde de input y de la burbuja del asistente"],
  ["onError", "error", 4.5, "mensaje de error"],
  ["onSuccess", "success", 4.5, "mensaje de éxito"],
  ["onWarning", "warning", 4.5, "mensaje de advertencia"],
  ["onInfo", "info", 4.5, "mensaje informativo"],
  ["error", "surface", 4.5, "texto de error en un formulario"],
];

describe.each(temas)("tema %s", (nombreTema, tema) => {
  const color = (nombre: string) => colorDe(tema, nombre);

  it.each(combinaciones)("%s sobre %s cumple AA (%s:1) — %s", (frente, fondo, minimo, uso) => {
    const ratio = contraste(color(frente), color(fondo));

    expect(ratio, `${frente} sobre ${fondo} da ${ratio}:1 y necesita ${minimo}:1 para ${uso}`).toBeGreaterThanOrEqual(
      minimo,
    );
  });

  it("el estado hover del botón primario también cumple AA", () => {
    const hover = tema.variables?.["primary-hover"];
    expect(typeof hover).toBe("string");
    expect(contraste(color("onPrimary"), hover as string)).toBeGreaterThanOrEqual(4.5);
  });

  it("no usa nombres de color que choquen con las clases de Vuetify", () => {
    // Vuetify genera text-<color> y bg-<color>: un token llamado "text-primary"
    // produciría la clase "text-text-primary"
    const prohibidos = Object.keys(tema.colors ?? {}).filter(
      (n) => n.startsWith("text") || n.startsWith("bg") || n.includes("-hover"),
    );

    expect(prohibidos, `Renombra estos colores: ${prohibidos.join(", ")}`).toEqual([]);
  });

  it("el panel lateral del chat se distingue del fondo de la página", () => {
    // En oscuro el panel fijo #0F1535 daba 1,00:1 contra la página y
    // desaparecía: por eso el color sale de una variable por tema.
    const panel = tema.variables?.["chat-panel"];
    expect(typeof panel, `el tema ${nombreTema} no define chat-panel`).toBe("string");

    const texto = tema.variables?.["chat-panel-texto"] as string;
    const activo = tema.variables?.["chat-panel-activo"] as string;

    // El texto del panel se lee
    expect(contraste(texto, panel as string)).toBeGreaterThanOrEqual(4.5);
    // Y la conversación activa se distingue sin depender solo del color
    expect(contraste(activo, panel as string)).toBeGreaterThanOrEqual(1.3);
    expect(contraste("#FFFFFF", activo)).toBeGreaterThanOrEqual(4.5);
  });

  it("el botón «Nueva conversación» se ve dentro del panel oscuro", () => {
    // El panel es oscuro en AMBOS temas: usar el primary del tema claro
    // (#1214A8) daba 1,43:1 y el botón se perdía dentro de la barra.
    const boton = tema.variables?.["chat-panel-boton"] as string;
    const panel = tema.variables?.["chat-panel"] as string;
    const textoBoton = tema.variables?.["chat-panel-boton-texto"] as string;

    expect(contraste(boton, panel), `el botón del panel en ${nombreTema} no destaca`).toBeGreaterThanOrEqual(3);
    expect(contraste(textoBoton, boton)).toBeGreaterThanOrEqual(4.5);
  });

  it("mantiene sincronizados los tokens on-* que usa Vuetify internamente", () => {
    const pares: [string, string][] = [
      ["onPrimary", "on-primary"],
      ["onSurface", "on-surface"],
      ["onBackground", "on-background"],
      ["surfaceVariant", "surface-variant"],
      ["onSurfaceVariant", "on-surface-variant"],
      ["onError", "on-error"],
      ["onSuccess", "on-success"],
      ["onWarning", "on-warning"],
      ["onInfo", "on-info"],
    ];

    for (const [camel, kebab] of pares) {
      expect(color(kebab), `${kebab} debe coincidir con ${camel} en ${nombreTema}`).toBe(color(camel));
    }
  });
});

describe("tema claro", () => {
  const color = (nombre: string) => colorDe(lightTheme, nombre);

  it("la burbuja del asistente no se distingue solo por el color de fondo", () => {
    // surfaceVariant contra surface da ~1.05:1: ningún gris lo bastante claro
    // llega a 3:1 contra blanco, así que la burbuja necesita borde visible
    const soloFondo = contraste(color("surfaceVariant"), color("surface"));
    expect(soloFondo).toBeLessThan(3);

    // Por eso el borde debe cumplir por sí solo
    expect(contraste(color("outline"), color("surface"))).toBeGreaterThanOrEqual(3);
  });
});
