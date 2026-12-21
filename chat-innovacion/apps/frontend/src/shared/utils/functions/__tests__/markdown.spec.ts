import { describe, it, expect } from "vitest";
import { renderizarMarkdown } from "@/shared/utils/functions/markdown";

/**
 * El Markdown del modelo se renderiza con v-html, que es una excepción a
 * AGENTS.md. Estos tests son la contrapartida: si la sanitización se rompe,
 * la suite falla antes de que llegue a producción.
 */
describe("renderizarMarkdown", () => {
  it("renderiza el markdown básico", () => {
    const html = renderizarMarkdown("Un **texto** con `código`");

    expect(html).toContain("<strong>texto</strong>");
    expect(html).toContain("<code>código</code>");
  });

  it("renderiza bloques de código y listas", () => {
    const html = renderizarMarkdown("```\nconst a = 1;\n```\n\n- uno\n- dos");

    expect(html).toContain("<pre>");
    expect(html).toContain("<li>uno</li>");
  });

  // ── Sanitización ────────────────────────────────────────────
  //
  // Con `html: false`, markdown-it escapa el HTML crudo antes de que llegue a
  // DOMPurify: el resultado es texto visible, no markup ejecutable. Por eso se
  // comprueba que quede escapado (`&lt;script&gt;`) y no que desaparezca.

  it("escapa las etiquetas script en vez de ejecutarlas", () => {
    const html = renderizarMarkdown('Texto <script>alert("xss")</script> más texto');

    expect(html).not.toContain("<script");
    expect(html).toContain("&lt;script&gt;");
  });

  it("neutraliza los manejadores de eventos en línea", () => {
    const html = renderizarMarkdown('<img src="x" onerror="fetch(\'//malo\')">');

    expect(html).not.toContain("<img");
    expect(html).toContain("&lt;img");
  });

  it("no genera un enlace con protocolo javascript", () => {
    const html = renderizarMarkdown("[pincha aquí](javascript:alert(1))");

    // markdown-it rechaza el protocolo y no produce <a>: queda texto plano
    expect(html).not.toContain("<a ");
    expect(html).not.toContain("href");
  });

  it("descarta un href peligroso aunque llegue como HTML", () => {
    const html = renderizarMarkdown('<a href="javascript:alert(1)">x</a>');

    expect(html).not.toContain("<a ");
  });

  it("neutraliza los iframes", () => {
    const html = renderizarMarkdown('<iframe src="//sitio-malo"></iframe>');

    expect(html).not.toContain("<iframe");
    expect(html).toContain("&lt;iframe");
  });

  it("escapa el HTML crudo en vez de interpretarlo", () => {
    const html = renderizarMarkdown("<b>negrita cruda</b>");

    expect(html).toContain("&lt;b&gt;");
  });

  it("abre los enlaces externos de forma segura", () => {
    const html = renderizarMarkdown("[sitio](https://example.com)");

    expect(html).toContain('target="_blank"');
    expect(html).toContain("noopener");
    expect(html).toContain("noreferrer");
  });

  it("devuelve cadena vacía para texto vacío", () => {
    expect(renderizarMarkdown("")).toBe("");
  });
});
