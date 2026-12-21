<template>
  <div class="zona-entrada">
    <div class="contenedor">
      <div v-if="generando" class="d-flex justify-center mb-3">
        <v-btn variant="outlined" size="small" rounded="lg" prepend-icon="mdi-stop" @click="emit('detener')">
          Detener generación
        </v-btn>
      </div>

      <!-- El compositor es un bloque único: el botón va dentro del borde,
           como en ChatGPT, en vez de ser un control aparte al lado -->
      <div class="compositor" :class="{ 'compositor--deshabilitado': deshabilitado }">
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
            :color="buscarWeb ? 'primary' : undefined"
            prepend-icon="mdi-web"
            :disabled="deshabilitado || generando"
            :aria-pressed="buscarWeb"
            aria-label="Activar o desactivar búsqueda en internet"
            class="boton-web"
            @click="emit('update:buscarWeb', !buscarWeb)"
          >
            {{ buscarWeb ? "Búsqueda web activa" : "Buscar en internet" }}
          </v-btn>

          <span class="text-caption text-onSurfaceVariant">Enter envía · Shift + Enter salta de línea</span>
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
  (_e: "enviar", _texto: string): void;
  (_e: "detener"): void;
  (_e: "update:buscarWeb", _valor: boolean): void;
}>();

const texto = ref("");
const area = ref<HTMLTextAreaElement | null>(null);

const placeholder = computed(() => {
  if (props.deshabilitado) return "Elige un modelo para empezar";
  if (props.buscarWeb) return "Pregunta algo para buscar información actualizada en internet…";

  return "Escribe tu mensaje…";
});

const puedeEnviar = computed(
  () => !props.deshabilitado && texto.value.trim().length > 0 && texto.value.length <= props.maxCaracteres,
);

// Solo se avisa cerca del tope: un contador siempre visible es ruido
const cercaDelLimite = computed(() => texto.value.length > props.maxCaracteres * 0.8);
const pasado = computed(() => texto.value.length >= props.maxCaracteres);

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

  emit("enviar", texto.value.trim());
  texto.value = "";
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
</style>
