import MarkdownIt from "markdown-it";
import DOMPurify from "dompurify";

/**
 * Renderiza el Markdown que devuelve el modelo como HTML seguro.
 *
 * EXCEPCIÓN DOCUMENTADA a "Seguridad frontend" de AGENTS.md, que prohíbe
 * `v-html` con datos de la API. La respuesta del modelo lo es, pero mostrarla
 * con bloques de código y listas requiere HTML. La excepción está registrada
 * en ai/proyecto/excepciones.md y solo es legítima con las dos medidas juntas:
 *
 *   1. markdown-it con `html: false`, que escapa el HTML crudo del Markdown.
 *   2. DOMPurify sobre el resultado, con lista blanca estricta.
 *
 * Sin esto, basta pedirle al modelo que devuelva `<img onerror=...>` para
 * tener vía directa al JWT que vive en localStorage.
 *
 * Ningún componente debe llamar a markdown-it por su cuenta: todo pasa por aquí.
 */
const md = new MarkdownIt({
  html: false, // no interpreta HTML crudo dentro del Markdown
  linkify: true,
  breaks: true,
});

/** Los enlaces del modelo se abren fuera y sin pasar el referrer */
const reglaEnlaceOriginal =
  md.renderer.rules.link_open ?? ((tokens, idx, options, _env, self) => self.renderToken(tokens, idx, options));

md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
  tokens[idx].attrSet("target", "_blank");
  tokens[idx].attrSet("rel", "noopener noreferrer nofollow");
  return reglaEnlaceOriginal(tokens, idx, options, env, self);
};

const ETIQUETAS_PERMITIDAS = [
  "p",
  "br",
  "strong",
  "em",
  "del",
  "code",
  "pre",
  "blockquote",
  "ul",
  "ol",
  "li",
  "h1",
  "h2",
  "h3",
  "h4",
  "h5",
  "h6",
  "a",
  "table",
  "thead",
  "tbody",
  "tr",
  "th",
  "td",
  "hr",
];

const ATRIBUTOS_PERMITIDOS = ["href", "target", "rel", "class"];

export const renderizarMarkdown = (texto: string): string => {
  if (!texto) return "";

  return DOMPurify.sanitize(md.render(texto), {
    ALLOWED_TAGS: ETIQUETAS_PERMITIDAS,
    ALLOWED_ATTR: ATRIBUTOS_PERMITIDOS,
    // Sin protocolos raros en los enlaces: nada de javascript: ni data:
    ALLOWED_URI_REGEXP: /^(?:https?|mailto):/i,
    // DOMPurify valida contra ALLOWED_URI_REGEXP todo atributo que no
    // considere "seguro", y target/rel no están en su lista interna: sin
    // esto, "_blank" no cumple el patrón y los enlaces pierden ambos
    ADD_URI_SAFE_ATTR: ["target", "rel"],
  });
};

export default renderizarMarkdown;
