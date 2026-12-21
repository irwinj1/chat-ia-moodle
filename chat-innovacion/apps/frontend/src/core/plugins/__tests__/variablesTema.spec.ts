import { describe, it, expect } from "vitest";
import { readFileSync, readdirSync, statSync } from "node:fs";
import { join, relative } from "node:path";
import lightTheme from "@/core/plugins/tema";

// process.cwd() es la raíz de apps/frontend al correr vitest; import.meta.url
// no sirve porque el entorno jsdom no lo expone como una URL file://
const SRC = join(process.cwd(), "src");

const archivosDe = (dir: string, exts: string[]): string[] => {
  const salida: string[] = [];

  for (const entrada of readdirSync(dir)) {
    const ruta = join(dir, entrada);

    if (statSync(ruta).isDirectory()) {
      salida.push(...archivosDe(ruta, exts));
      continue;
    }

    if (exts.some((ext) => entrada.endsWith(ext))) salida.push(ruta);
  }

  return salida;
};

/** Quita comentarios CSS y JS: un nombre citado en una explicación no es un uso */
const sinComentarios = (texto: string): string => texto.replace(/\/\*[\s\S]*?\*\//g, "").replace(/^\s*\/\/.*$/gm, "");

describe("variables CSS del tema", () => {
  const tokens = new Set([
    ...Object.keys(lightTheme.colors ?? {}),
    // Las que genera Vuetify por su cuenta
    "background",
    "on-background",
    "surface-light",
    "surface-bright",
  ]);

  const archivos = archivosDe(SRC, [".vue", ".ts", ".css"]);

  it("encuentra archivos que revisar", () => {
    // Si la ruta estuviera mal, los dos tests siguientes pasarían en vacío
    expect(archivos.length).toBeGreaterThan(20);
  });

  /**
   * Vuetify genera una variable por entrada del tema con el nombre TAL CUAL:
   * onPrimary produce --v-theme-onPrimary, no --v-theme-on-primary. Escribirlo
   * con guion apunta a una variable inexistente y el color cae a negro, que es
   * como el número de la página activa quedó invisible sobre el fondo azul.
   */
  it("toda --v-theme-* existe en el tema", () => {
    const invalidas: string[] = [];

    for (const archivo of archivos) {
      const contenido = sinComentarios(readFileSync(archivo, "utf8"));

      for (const uso of contenido.match(/--v-theme-[a-zA-Z-]+/g) ?? []) {
        const nombre = uso.replace("--v-theme-", "");
        if (!tokens.has(nombre)) invalidas.push(`${relative(SRC, archivo)}: ${uso}`);
      }
    }

    expect(invalidas).toEqual([]);
  });

  /**
   * La tercera vía, y la que se me escapó la primera vez: los props de color
   * de los componentes (color="…", active-color="…", bg-color="…"). El CSS
   * estaba bien y aun así la paginación se veía mal, porque v-pagination
   * llevaba color="surface-variant", que no existe en el tema.
   */
  it("todo prop de color apunta a un token del tema", () => {
    // Vuetify también acepta colores literales y utilidades que no son tokens
    const literales = new Set(["white", "black", "transparent", "inherit", "currentColor"]);
    const propColor = /\b(?:active-|bg-|base-)?color="([a-zA-Z][\w-]*)"/g;
    const invalidas: string[] = [];

    for (const archivo of archivos.filter((a) => a.endsWith(".vue"))) {
      const contenido = sinComentarios(readFileSync(archivo, "utf8"));

      for (const coincidencia of contenido.matchAll(propColor)) {
        const valor = coincidencia[1];
        if (literales.has(valor) || valor.startsWith("#")) continue;
        if (!tokens.has(valor)) invalidas.push(`${relative(SRC, archivo)}: ${coincidencia[0]}`);
      }
    }

    expect(invalidas).toEqual([]);
  });

  /**
   * Mismo problema por la otra vía: Vuetify genera una clase text-<color> y
   * bg-<color> por entrada del tema. Una clase que no corresponde a ningún
   * token simplemente no pinta nada.
   */
  it("toda clase text-/bg- de color existe en el tema", () => {
    // Solo lo que parece un token del tema, no las utilidades de Vuetify
    // (text-h5, text-center, bg-white, text-medium-emphasis…)
    const sospechosas = /\b(?:text|bg)-(on[A-Z]\w*|surface[A-Z]\w*|primary[A-Z]\w*|outline[A-Z]\w*)\b/g;
    const invalidas: string[] = [];

    for (const archivo of archivos.filter((a) => a.endsWith(".vue"))) {
      const contenido = sinComentarios(readFileSync(archivo, "utf8"));

      for (const uso of contenido.match(sospechosas) ?? []) {
        const nombre = uso.replace(/^(?:text|bg)-/, "");
        if (!tokens.has(nombre)) invalidas.push(`${relative(SRC, archivo)}: ${uso}`);
      }
    }

    expect(invalidas).toEqual([]);
  });
});
