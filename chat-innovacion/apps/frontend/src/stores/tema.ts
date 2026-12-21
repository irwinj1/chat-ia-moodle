import { defineStore } from "pinia";
import { ref, computed } from "vue";

export type PreferenciaTema = "claro" | "oscuro" | "sistema";

const CLAVE = "tema";

/**
 * Preferencia de tema del usuario.
 *
 * Tres estados y no dos: "sistema" sigue al sistema operativo y es el valor
 * por defecto, porque quien ya tiene el equipo en oscuro no debería tener
 * que configurarlo otra vez aquí. Elegir claro u oscuro fija la decisión.
 */
export const useTemaStore = defineStore("tema", () => {
  const preferencia = ref<PreferenciaTema>(leerGuardada());
  const sistemaEsOscuro = ref(consultarSistema());

  const esOscuro = computed(() =>
    preferencia.value === "sistema" ? sistemaEsOscuro.value : preferencia.value === "oscuro",
  );

  /** El nombre que entiende Vuetify */
  const nombreVuetify = computed(() => (esOscuro.value ? "darkTheme" : "lightTheme"));

  const establecer = (valor: PreferenciaTema) => {
    preferencia.value = valor;
    localStorage.setItem(CLAVE, valor);
  };

  /** Alterna entre claro y oscuro; deja de seguir al sistema */
  const alternar = () => establecer(esOscuro.value ? "claro" : "oscuro");

  /**
   * Mientras la preferencia sea "sistema", seguir sus cambios en vivo: el
   * usuario puede activar el modo nocturno del SO con la app abierta.
   */
  const escucharSistema = () => {
    if (typeof window === "undefined" || !window.matchMedia) return;

    const consulta = window.matchMedia("(prefers-color-scheme: dark)");
    consulta.addEventListener("change", (e) => {
      sistemaEsOscuro.value = e.matches;
    });
  };

  return { preferencia, esOscuro, nombreVuetify, establecer, alternar, escucharSistema };
});

function leerGuardada(): PreferenciaTema {
  if (typeof localStorage === "undefined") return "sistema";

  const valor = localStorage.getItem(CLAVE);
  return valor === "claro" || valor === "oscuro" ? valor : "sistema";
}

function consultarSistema(): boolean {
  if (typeof window === "undefined" || !window.matchMedia) return false;

  return window.matchMedia("(prefers-color-scheme: dark)").matches;
}
