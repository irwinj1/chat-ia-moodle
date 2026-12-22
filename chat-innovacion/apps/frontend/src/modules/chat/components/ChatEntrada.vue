<template>
  <div class="zona-entrada">
    <div class="contenedor">
      <div v-if="generando" class="d-flex justify-center mb-3">
        <v-btn
          variant="outlined"
          color="onSurface"
          size="small"
          rounded="lg"
          prepend-icon="mdi-stop"
          @click="emit('detener')"
        >
          Detener generación
        </v-btn>
      </div>

      <!-- Lista de archivos adjuntos antes de enviar -->
      <div v-if="archivos.length > 0" class="adjuntos-previos mb-2">
        <v-chip
          v-for="(archivo, indice) in archivos"
          :key="`${archivo.name}-${archivo.size}-${indice}`"
          size="small"
          variant="tonal"
          color="primary"
          closable
          @click:close="quitarArchivo(indice)"
        >
          <v-icon start size="15">{{ iconoArchivo(archivo.name) }}</v-icon>
          <span class="nombre-archivo">{{ archivo.name }}</span>
          <span class="ml-1 text-caption" style="opacity: 0.78">({{ formatearTamano(archivo.size) }})</span>
        </v-chip>
      </div>

      <p v-if="errorArchivo" class="text-caption text-error mb-2 px-1" role="alert">
        {{ errorArchivo }}
      </p>

      <!-- El compositor es un bloque único: el botón va dentro del borde,
           como en ChatGPT, en vez de ser un control aparte al lado -->
      <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -->
      <div
        class="compositor"
        :class="{
          'compositor--deshabilitado': deshabilitado,
          'compositor--arrastrando': arrastrando,
        }"
        @dragover.prevent="alArrastrarSobre"
        @dragleave.prevent="arrastrando = false"
        @drop.prevent="alSoltar"
      >
        <input
          ref="inputArchivo"
          type="file"
          multiple
          :accept="acceptAttr"
          aria-label="Adjuntar archivos para analizar"
          class="d-none"
          @change="alSeleccionarArchivos"
        />

        <v-btn
          class="adjuntar"
          variant="text"
          color="onSurfaceVariant"
          size="small"
          icon="mdi-paperclip"
          :disabled="deshabilitado || generando || archivos.length >= maxArchivos"
          title="Adjuntar archivos (PDF, Word, Excel, CSV, TXT, código…)"
          aria-label="Adjuntar archivos"
          @click="abrirSelectorArchivo"
        />

        <!-- El campo va DENTRO de su label: `for` por sí solo no basta para
             vuejs-accessibility/label-has-for. El texto queda oculto en
             pantalla (lo dice el placeholder) pero lo lee un lector. -->
        <label for="mensaje-chat" class="etiqueta-campo">
          <span class="etiqueta-oculta">Escribe tu mensaje</span>
          <textarea
            id="mensaje-chat"
            ref="area"
            v-model="texto"
            :placeholder="placeholder"
            :disabled="deshabilitado"
            :maxlength="maxCaracteres"
            rows="1"
            class="area"
            @input="ajustarAlto"
            @keydown.enter.exact.prevent="enviar"
          ></textarea>
        </label>

        <v-btn
          class="enviar"
          color="primary"
          size="small"
          icon="mdi-arrow-up"
          :disabled="!puedeEnviar || generando"
          aria-label="Enviar mensaje"
          @click="enviar"
        />
      </div>

      <div class="d-flex justify-space-between align-center flex-wrap ga-2 mt-2 px-1">
        <div class="d-flex align-center flex-wrap ga-2">
          <v-btn
            size="small"
            rounded="pill"
            :variant="buscarWeb ? 'flat' : 'tonal'"
            :color="buscarWeb ? 'primary' : 'onSurfaceVariant'"
            prepend-icon="mdi-web"
            :disabled="deshabilitado || generando"
            :aria-pressed="buscarWeb"
            aria-label="Activar o desactivar búsqueda en internet"
            class="boton-web"
            @click="emit('update:buscarWeb', !buscarWeb)"
          >
            {{ buscarWeb ? "Búsqueda web activa" : "Buscar en internet" }}
          </v-btn>

          <span class="text-caption text-onSurfaceVariant d-none d-sm-inline">
            Enter envía · Shift + Enter salta de línea
          </span>
        </div>

        <span v-if="cercaDelLimite" class="text-caption" :class="pasado ? 'text-error' : 'text-onSurfaceVariant'">
          {{ texto.length }} / {{ maxCaracteres }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, ref } from "vue";

const props = withDefaults(
  defineProps<{
    generando?: boolean;
    deshabilitado?: boolean;
    maxCaracteres?: number;
    buscarWeb?: boolean;
  }>(),
  { generando: false, deshabilitado: false, maxCaracteres: 8000, buscarWeb: false },
);

const emit = defineEmits<{
  (_e: "enviar", _texto: string, _archivos: File[]): void;
  (_e: "detener"): void;
  (_e: "update:buscarWeb", _valor: boolean): void;
}>();

const EXTENSIONES_PERMITIDAS = new Set([
  "txt",
  "md",
  "csv",
  "tsv",
  "json",
  "xml",
  "yaml",
  "yml",
  "log",
  "html",
  "htm",
  "sql",
  "php",
  "js",
  "ts",
  "py",
  "java",
  "css",
  "c",
  "cpp",
  "cs",
  "pdf",
  "docx",
  "xlsx",
  "pptx",
]);
const maxArchivos = 5;
const maxBytes = 5 * 1024 * 1024;
const acceptAttr = Array.from(EXTENSIONES_PERMITIDAS)
  .map((ext) => `.${ext}`)
  .join(",");

const texto = ref("");
const archivos = ref<File[]>([]);
const errorArchivo = ref("");
const arrastrando = ref(false);
const area = ref<HTMLTextAreaElement | null>(null);
const inputArchivo = ref<HTMLInputElement | null>(null);

const placeholder = computed(() => {
  if (props.deshabilitado) return "Elige un modelo para empezar";
  if (archivos.value.length > 0) return "Indica qué deseas analizar de los archivos (o presiona Enter)…";
  if (props.buscarWeb) return "Pregunta algo para buscar información actualizada en internet…";

  return "Escribe tu mensaje o adjunta archivos…";
});

const puedeEnviar = computed(
  () =>
    !props.deshabilitado &&
    texto.value.length <= props.maxCaracteres &&
    (texto.value.trim().length > 0 || archivos.value.length > 0),
);

// Solo se avisa cerca del tope: un contador siempre visible es ruido
const cercaDelLimite = computed(() => texto.value.length > props.maxCaracteres * 0.8);
const pasado = computed(() => texto.value.length >= props.maxCaracteres);

const abrirSelectorArchivo = () => {
  errorArchivo.value = "";
  inputArchivo.value?.click();
};

const agregarArchivos = (lista: File[]) => {
  errorArchivo.value = "";
  if (lista.length === 0) return;

  for (const archivo of lista) {
    if (archivos.value.length >= maxArchivos) {
      errorArchivo.value = `Puedes adjuntar como máximo ${maxArchivos} archivos por mensaje.`;
      break;
    }

    const ext = archivo.name.split(".").pop()?.toLowerCase() ?? "";
    if (!EXTENSIONES_PERMITIDAS.has(ext)) {
      errorArchivo.value = `Formato no compatible: «${archivo.name}». Usa PDF, Word, Excel, PowerPoint, CSV, TXT o código.`;
      continue;
    }

    if (archivo.size === 0) {
      errorArchivo.value = `El archivo «${archivo.name}» está vacío.`;
      continue;
    }

    if (archivo.size > maxBytes) {
      errorArchivo.value = `«${archivo.name}» supera el límite de 5 MB por archivo.`;
      continue;
    }

    const yaExiste = archivos.value.some((a) => a.name === archivo.name && a.size === archivo.size);
    if (!yaExiste) {
      archivos.value.push(archivo);
    }
  }
};

const alSeleccionarArchivos = (event: Event) => {
  const input = event.target as HTMLInputElement;
  agregarArchivos(Array.from(input.files ?? []));
  input.value = "";
};

const alArrastrarSobre = () => {
  if (!props.deshabilitado && !props.generando) {
    arrastrando.value = true;
  }
};

const alSoltar = (event: DragEvent) => {
  arrastrando.value = false;
  if (props.deshabilitado || props.generando) return;
  agregarArchivos(Array.from(event.dataTransfer?.files ?? []));
};

const quitarArchivo = (indice: number) => {
  archivos.value.splice(indice, 1);
  errorArchivo.value = "";
};

const iconoArchivo = (nombre: string): string => {
  const ext = nombre.split(".").pop()?.toLowerCase() ?? "";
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

/** Crece con el contenido hasta 200px y entonces hace scroll */
const ajustarAlto = async () => {
  await nextTick();
  const el = area.value;
  if (!el) return;

  el.style.height = "auto";
  el.style.height = `${Math.min(el.scrollHeight, 200)}px`;
};

const enviar = async () => {
  if (!puedeEnviar.value || props.generando) return;

  const adjuntos = [...archivos.value];
  emit("enviar", texto.value.trim(), adjuntos);
  texto.value = "";
  archivos.value = [];
  errorArchivo.value = "";
  await ajustarAlto();
};
</script>

<style scoped>
.zona-entrada {
  padding: 12px 0 20px;
  background-color: rgb(var(--v-theme-surface));
  border-top: 1px solid rgb(var(--v-theme-outlineVariant));
}

/* Visible para lectores de pantalla, no en pantalla. No se usa
   display:none ni visibility:hidden: eso también la oculta a ellos. */
.etiqueta-oculta {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.contenedor {
  max-width: var(--ancho-columna, 768px);
  margin: 0 auto;
  padding: 0 var(--margen-columna, 24px);
}

/*
 * Mismo patrón que el buscador del hero de HubGOES: una sola pieza con el
 * botón dentro, muy redondeada, con profundidad por sombra difusa en dos
 * capas y no por un borde marcado.
 *
 * El radio es 24px y no 999px: con varias líneas de texto una píldora
 * completa curva demasiado los extremos y el texto se despega del borde.
 */
.compositor {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  padding: 8px 8px 8px 18px;
  border: 1px solid rgb(var(--v-borde-tarjeta));
  border-radius: 24px;
  background-color: rgb(var(--v-theme-surface));
  box-shadow: var(--v-sombra-suave);
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.compositor:focus-within {
  border-color: rgb(var(--v-theme-primary));
  box-shadow:
    var(--v-sombra-media),
    0 0 0 4px rgba(var(--v-theme-primary), 0.12);
}

.compositor--deshabilitado {
  background-color: rgb(var(--v-theme-surfaceVariant));
}

.compositor--arrastrando {
  border-color: rgb(var(--v-theme-primary));
  border-style: dashed;
  background-color: rgb(var(--v-theme-primaryContainer));
}

.adjuntos-previos {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.nombre-archivo {
  max-width: 190px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.adjuntar {
  margin-bottom: 2px;
}

/* El label ocupa el sitio que tenía el textarea en la fila flex */
.etiqueta-campo {
  display: block;
  flex-grow: 1;
  min-width: 0;
}

.area {
  width: 100%;
  border: none;
  outline: none;
  resize: none;
  background: transparent;
  color: rgb(var(--v-theme-onSurface));
  font-family: inherit;
  font-size: 0.9375rem;
  line-height: 1.5;
  max-height: 200px;
  padding: 6px 0;
}

.area::placeholder {
  color: rgb(var(--v-theme-placeholder));
}

.enviar {
  margin-bottom: 2px;
}

.boton-web {
  text-transform: none;
  font-weight: 500;
  letter-spacing: 0;
}

@media screen and (max-width: 600px) {
  .zona-entrada {
    padding: 10px 0 14px;
  }

  .compositor {
    padding: 6px 6px 6px 14px;
    border-radius: 20px;
  }
}
</style>
