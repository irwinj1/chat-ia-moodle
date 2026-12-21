import type AppDataTable from "@/shared/components/AppDataTable.vue";
import type AppDialog from "@/shared/components/AppDialog.vue";
import type AppFormDialog from "@/shared/components/AppFormDialog.vue";
import type AppInputWrapper from "@/shared/components/AppInputWrapper.vue";
import type { globalFunctions } from "@/shared/utils/functions/globalFunctions";

/**
 * Funciones de `globalFunctions` registradas con el prefijo `$`
 * en `app.config.globalProperties`.
 */
type GlobalValidationFunctions = {
  [K in keyof typeof globalFunctions as `$${K}`]: (typeof globalFunctions)[K];
};

/** Manejador de un evento nativo que pasa al elemento raíz del componente. */
type Manejador = ((..._args: unknown[]) => unknown) | undefined;

/**
 * Los componentes de `shared/components/` se registran en tiempo de ejecución
 * (`core/plugins/globalComponents.ts`) y no se importan en los archivos `.vue`,
 * por lo que hay que declararlos aquí para que `vue-tsc` valide sus props,
 * eventos y slots.
 */
declare module "vue" {
  export interface GlobalComponents {
    AppDataTable: typeof AppDataTable;
    AppDialog: typeof AppDialog;
    AppFormDialog: typeof AppFormDialog;
    AppInputWrapper: typeof AppInputWrapper;
  }

  // eslint-disable-next-line @typescript-eslint/no-empty-object-type
  export interface ComponentCustomProperties extends GlobalValidationFunctions {}

  /**
   * Atributos HTML que un componente no declara como prop pero que Vue pasa a su elemento raíz
   * (fallthrough). `checkUnknownProps` los rechazaría; se permiten solo los de uso común.
   * Una prop inventada o mal escrita (`accept-text`, `@submit` en un componente sin ese evento)
   * sigue fallando en el type-check.
   */
  export interface ComponentCustomProps {
    // Identificación y accesibilidad
    id?: string | undefined;
    role?: string | undefined;
    title?: string | undefined;
    tabindex?: number | string | undefined;
    [atributoAria: `aria-${string}`]: string | number | boolean | undefined;
    // Datos para pruebas y selectores (`data-test` llega como `dataTest`)
    [atributoData: `data-${string}`]: string | number | boolean | undefined;
    [atributoDataCamel: `data${Capitalize<string>}`]: string | number | boolean | undefined;
    // Campos de formulario
    type?: string | undefined;
    name?: string | undefined;
    autocomplete?: string | undefined;
    inputmode?: string | undefined;
    min?: number | string | undefined;
    max?: number | string | undefined;
    step?: number | string | undefined;
    minlength?: number | string | undefined;
    maxlength?: number | string | undefined;
    pattern?: string | undefined;
    // Eventos nativos
    onClick?: Manejador;
    onBlur?: Manejador;
    onFocus?: Manejador;
    onKeydown?: Manejador;
    onKeyup?: Manejador;
    onInput?: Manejador;
    onChange?: Manejador;
  }
}

export {};
