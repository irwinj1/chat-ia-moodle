import pluginVue from "eslint-plugin-vue";
import pluginVuejsAccessibility from "eslint-plugin-vuejs-accessibility";
import { defineConfigWithVueTs, vueTsConfigs } from "@vue/eslint-config-typescript";
import skipFormatting from "@vue/eslint-config-prettier/skip-formatting";

export default defineConfigWithVueTs(
  {
    name: "app/files-to-lint",
    files: ["**/*.{ts,mts,tsx,vue}"],
  },
  {
    name: "app/files-to-ignore",
    ignores: ["dist/**", "node_modules/**", ".vite/**", "eslint.config.js", "lint-staged.config.cjs"],
  },
  ...pluginVuejsAccessibility.configs["flat/recommended"],
  ...pluginVue.configs["flat/recommended"],
  vueTsConfigs.recommended,
  skipFormatting,
  {
    rules: {
      "no-console": "error",
      "no-unused-vars": ["error", { argsIgnorePattern: "^_|^file$|^id$" }],
      "@typescript-eslint/no-unused-vars": ["error", { argsIgnorePattern: "^_|^file$|^id$" }],
      "no-tabs": ["error", { allowIndentationTabs: true }],
      "max-len": ["error", 200],
      semi: ["error", "always"],
      "linebreak-style": 0,
      "no-restricted-syntax": "off",
      "no-undef": "off",
      "vue/no-mutating-props": "error",
      "vue/require-default-prop": "off",
      "vue/no-required-prop-with-default": "off",
      "vue/attribute-hyphenation": "off",
      "vue/attributes-order": "off",
      "vue/v-on-event-hyphenation": "off",
      "vue/v-slot-style": "off",
      "@typescript-eslint/no-explicit-any": "error",
      "@typescript-eslint/consistent-type-assertions": "error",
    },
  },
  {
    name: "app/imports-absolutos",
    files: ["src/**/*.{ts,mts,tsx,vue}"],
    rules: {
      "no-restricted-imports": [
        "error",
        {
          patterns: [
            {
              group: ["./*", "../*"],
              message: 'Usa imports absolutos con @/ (ai/context/architecture/frontend.md, "Reglas Generales")',
            },
          ],
        },
      ],
    },
  },
);
