<template>
  <article class="fila-mensaje" :class="esUsuario ? 'fila-mensaje--usuario' : 'fila-mensaje--asistente'">
    <div class="contenido-fila">
      <!-- Colores distintos por rol: con los dos en primary había que leer
           la etiqueta para saber quién hablaba -->
      <v-avatar size="30" class="flex-shrink-0" :class="esUsuario ? 'avatar-usuario' : 'avatar-asistente'">
        <span v-if="esUsuario" class="text-caption font-weight-bold">{{ iniciales }}</span>
        <v-icon v-else size="17" color="onPrimary">mdi-message-text-outline</v-icon>
      </v-avatar>

      <div class="cuerpo">
        <p class="rol mb-1">{{ esUsuario ? "Tú" : "Asistente" }}</p>

        <!-- El contenido del modelo pasa siempre por renderizarMarkdown:
             markdown-it con html:false + DOMPurify (ai/proyecto/excepciones.md) -->
        <!-- eslint-disable-next-line vue/no-v-html -->
        <div v-if="!esUsuario" class="markdown" v-html="htmlSeguro"></div>
        <template v-else>
          <div v-if="adjuntos.length > 0" class="adjuntos-mensaje mb-2">
            <v-chip
              v-for="(archivo, indice) in adjuntos"
              :key="`${archivo.nombre}-${indice}`"
              size="small"
              variant="tonal"
              color="primary"
            >
              <v-icon start size="15">{{ iconoArchivo(archivo.extension) }}</v-icon>
              <span class="adjunto-nombre">{{ archivo.nombre }}</span>
              <span class="ml-1 text-caption" style="opacity: 0.78">({{ formatearTamano(archivo.tamano_bytes) }})</span>
              <span v-if="archivo.truncado" class="ml-1 text-caption" title="Se analizó un extracto del archivo">
                · extracto
              </span>
            </v-chip>
          </div>
          <p class="mb-0 texto-usuario">{{ mensaje.contenido }}</p>
        </template>

        <div v-if="generando" class="d-flex align-center ga-2 mt-2">
          <span class="cursor-escritura"></span>
          <span class="text-caption text-onSurfaceVariant">{{ estadoGeneracion || "Generando…" }}</span>
        </div>

        <div v-if="!esUsuario && fuentesSeguras.length > 0" class="fuentes-web mt-3">
          <p class="fuentes-titulo mb-1">
            <v-icon size="14" class="mr-1">mdi-web</v-icon>
            Fuentes consultadas ({{ fuentesSeguras.length }})
          </p>
          <ul class="fuentes-lista">
            <li v-for="(fuente, indice) in fuentesSeguras" :key="fuente.url">
              <a :href="fuente.url" target="_blank" rel="noopener noreferrer" class="fuente-enlace">
                <span class="fuente-indice">[{{ indice + 1 }}]</span>
                <span class="fuente-nombre">{{ fuente.titulo }}</span>
                <span v-if="fuente.dominio" class="fuente-dominio"> · {{ fuente.dominio }}</span>
              </a>
            </li>
          </ul>
        </div>

        <div v-if="!esUsuario && !generando" class="d-flex align-center ga-3 mt-2 pie">
          <v-btn
            size="x-small"
            variant="text"
            :icon="copiado ? 'mdi-check' : 'mdi-content-copy'"
            :aria-label="copiado ? 'Copiado' : 'Copiar respuesta'"
            @click="copiar"
          />
          <span v-if="mensaje.estado === 'cancelado'" class="text-caption text-onSurfaceVariant">
            <v-icon size="12">mdi-stop-circle-outline</v-icon> Respuesta detenida
          </span>
          <span v-if="mensaje.estado === 'error'" class="text-caption text-error">
            <v-icon size="12">mdi-alert-circle-outline</v-icon> La respuesta quedó incompleta
          </span>
          <span v-if="mensaje.tokens_respuesta" class="text-caption text-onSurfaceVariant">
            {{ mensaje.tokens_respuesta }} tokens
          </span>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";
import { renderizarMarkdown } from "@/shared/utils/functions/markdown";
import type { IMensaje } from "@/modules/chat/types/IMensaje";

const props = defineProps<{
  mensaje: IMensaje;
  generando?: boolean;
  estadoGeneracion?: string | null;
  /** Para las iniciales del avatar; sin él se usa un icono */
  nombreUsuario?: string;
}>();

const esUsuario = computed(() => props.mensaje.rol === "usuario");
const htmlSeguro = computed(() => renderizarMarkdown(props.mensaje.contenido));
const adjuntos = computed(() => props.mensaje.archivos_adjuntos ?? []);

const iconoArchivo = (extension: string): string => {
  const ext = extension.toLowerCase();
  if (ext === "pdf") return "mdi-file-pdf-box";
  if (ext === "docx") return "mdi-file-word-outline";
  if (ext === "xlsx" || ext === "csv" || ext === "tsv") return "mdi-file-excel-outline";
  if (ext === "pptx") return "mdi-file-powerpoint-outline";
  if (["json", "xml", "yaml", "yml", "sql", "php", "js", "ts", "py", "java", "css", "html"].includes(ext)) {
    return "mdi-file-code-outline";
  }
  return "mdi-file-document-outline";
};

const formatearTamano = (bytes: number): string => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const fuentesSeguras = computed(() =>
  (props.mensaje.fuentes_web ?? [])
    .filter((f) => typeof f.url === "string" && /^https?:\/\//i.test(f.url.trim()))
    .map((f) => {
      let dominio = "";
      try {
        dominio = new URL(f.url).hostname.replace(/^www\./, "");
      } catch {
        dominio = "";
      }

      return {
        titulo: f.titulo || f.url,
        url: f.url.trim(),
        dominio,
      };
    }),
);

const iniciales = computed(() => {
  const partes = (props.nombreUsuario ?? "").trim().split(/\s+/).filter(Boolean);
  if (partes.length === 0) return "TÚ";

  return partes
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase() ?? "")
    .join("");
});

const copiado = ref(false);

const copiar = async () => {
  try {
    await navigator.clipboard.writeText(props.mensaje.contenido);
    copiado.value = true;
    setTimeout(() => (copiado.value = false), 2000);
  } catch {
    // Sin permiso de portapapeles (http, o el usuario lo negó): no se avisa,
    // el botón simplemente no confirma
  }
};
</script>

<style scoped>
/*
 * Patrón de ChatGPT: filas a ancho completo que alternan fondo, en lugar de
 * burbujas. Da más sitio al texto, que es lo que importa cuando la respuesta
 * trae código o tablas, y hace innecesario el contraste entre dos burbujas
 * casi del mismo color.
 */
.fila-mensaje {
  width: 100%;
  /* Simétrico: antes el pie de las filas del asistente era 3x el del
     usuario y el ritmo vertical cojeaba */
  padding: 18px 0;
}

/*
 * Los bordes solo entre filas contiguas, no arriba y abajo de cada una:
 * dos filas seguidas dibujaban una línea doble con un hueco en medio.
 */
.fila-mensaje--asistente {
  background-color: rgb(var(--v-theme-surfaceVariant));
  border-top: 1px solid rgb(var(--v-theme-outlineVariant));
}

.fila-mensaje--asistente + .fila-mensaje--usuario {
  border-top: 1px solid rgb(var(--v-theme-outlineVariant));
}

.rol {
  font-size: 0.8125rem;
  font-weight: 600;
  color: rgb(var(--v-theme-onSurface));
}

/*
 * Los dos avatares se distinguen por FORMA, no solo por color: ningún gris
 * conseguía a la vez 4,5:1 con sus iniciales, 3:1 contra el azul del
 * asistente y 3:1 contra el fondo. El usuario lleva cuadrado redondeado y
 * el asistente círculo, que se reconoce sin depender de la visión del color.
 */
.avatar-usuario {
  background-color: rgb(var(--v-theme-onSurfaceVariant));
  color: #ffffff;
  border-radius: 8px;
}

.avatar-asistente {
  background-color: rgb(var(--v-theme-primary));
}

.contenido-fila {
  display: flex;
  gap: 14px;
  max-width: var(--ancho-columna, 768px);
  margin: 0 auto;
  padding: 0 var(--margen-columna, 24px);
}

.cuerpo {
  min-width: 0;
  flex-grow: 1;
}

.texto-usuario {
  white-space: pre-wrap;
  word-break: break-word;
}

.adjuntos-mensaje {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.adjunto-nombre {
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* El pie solo aparece al pasar por encima: no compite con la lectura */
.pie {
  opacity: 0;
  transition: opacity 0.15s ease;
}

.fila-mensaje:hover .pie,
.fila-mensaje:focus-within .pie {
  opacity: 1;
}

/* Un cursor que parpadea comunica "sigue escribiendo" mejor que un spinner */
.cursor-escritura {
  display: inline-block;
  width: 8px;
  height: 16px;
  background-color: rgb(var(--v-theme-primary));
  animation: parpadeo 1s steps(2, start) infinite;
}

@keyframes parpadeo {
  to {
    visibility: hidden;
  }
}

@media (prefers-reduced-motion: reduce) {
  .cursor-escritura {
    animation: none;
  }
}

.markdown :deep(h1),
.markdown :deep(h2),
.markdown :deep(h3),
.markdown :deep(h4) {
  line-height: 1.3;
  font-weight: 600;
  margin: 0.9rem 0 0.45rem;
  overflow-wrap: break-word;
}

.markdown :deep(h1) {
  font-size: clamp(1.2rem, 1.05rem + 0.65vw, 1.45rem);
}

.markdown :deep(h2) {
  font-size: clamp(1.1rem, 1rem + 0.45vw, 1.25rem);
}

.markdown :deep(h3),
.markdown :deep(h4) {
  font-size: clamp(1rem, 0.95rem + 0.25vw, 1.1rem);
}

.markdown :deep(p) {
  margin-bottom: 0.75rem;
}

.markdown :deep(p:last-child) {
  margin-bottom: 0;
}

.markdown :deep(pre) {
  background-color: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-outlineVariant));
  border-radius: 8px;
  padding: 12px 14px;
  overflow-x: auto;
  margin-bottom: 0.75rem;
}

.markdown :deep(code) {
  font-family: ui-monospace, "SFMono-Regular", Menlo, monospace;
  font-size: 0.875em;
}

.markdown :deep(:not(pre) > code) {
  background-color: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-outlineVariant));
  border-radius: 4px;
  padding: 1px 5px;
}

.markdown :deep(ul),
.markdown :deep(ol) {
  margin: 0 0 0.75rem 1.25rem;
}

.markdown :deep(li) {
  margin-bottom: 0.25rem;
}

.markdown :deep(table) {
  display: block;
  overflow-x: auto;
  max-width: 100%;
  border-collapse: collapse;
  margin-bottom: 0.75rem;
  width: 100%;
}

.markdown :deep(th),
.markdown :deep(td) {
  border: 1px solid rgb(var(--v-theme-outlineVariant));
  padding: 6px 10px;
  text-align: left;
}

.markdown :deep(th) {
  background-color: rgb(var(--v-theme-surface));
  font-weight: 600;
}

.markdown :deep(blockquote) {
  border-left: 3px solid rgb(var(--v-theme-outline));
  margin: 0 0 0.75rem;
  padding-left: 12px;
  color: rgb(var(--v-theme-onSurfaceVariant));
}

.markdown :deep(a) {
  color: rgb(var(--v-theme-primary));
}

.fuentes-web {
  padding: 10px 12px;
  border-radius: 12px;
  background-color: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-outlineVariant));
}

.fuentes-titulo {
  font-size: 0.75rem;
  font-weight: 600;
  color: rgb(var(--v-theme-onSurfaceVariant));
  display: flex;
  align-items: center;
}

.fuentes-lista {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.fuente-enlace {
  font-size: 0.8125rem;
  color: rgb(var(--v-theme-primary));
  text-decoration: none;
  word-break: break-word;
}

.fuente-enlace:hover {
  text-decoration: underline;
}

.fuente-indice {
  font-weight: 600;
  margin-right: 4px;
}

.fuente-dominio {
  color: rgb(var(--v-theme-onSurfaceVariant));
  font-size: 0.75rem;
}

@media (hover: none) {
  .pie {
    opacity: 1;
  }
}

@media screen and (max-width: 600px) {
  .fila-mensaje {
    padding: 14px 0;
  }

  .contenido-fila {
    gap: 10px;
  }
}
</style>
