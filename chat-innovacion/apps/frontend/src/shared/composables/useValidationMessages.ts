import { isRef } from "vue";
import type { ErrorObject, Validation } from "@vuelidate/core";

export function useValidationMessages(customMessages: Record<string, string> = {}) {
  const defaultMessages: Record<string, string> = {
    required: "This field is required",
    email: "Invalid email",
  };

  const validationMessages: Record<string, string> = { ...defaultMessages, ...customMessages };

  const resolveMessage = (raw: ErrorObject["$message"]): string => {
    return isRef(raw) ? raw.value : raw;
  };

  const getErrorMessages = (field: Partial<Validation>): string[] => {
    if (!field?.$dirty) return [];

    return (field.$errors ?? []).map((error) => {
      const rawMessage = resolveMessage(error.$message);
      let message = validationMessages[error.$validator] ?? rawMessage ?? `Invalid ${error.$validator}`;

      if (message.includes("{message}")) {
        message = message.replace("{message}", rawMessage);
      }

      const params = error.$params as Record<string, unknown> | undefined;
      if (params) {
        if (params.min !== undefined) message = message.replace("{min}", String(params.min));
        if (params.max !== undefined) message = message.replace("{max}", String(params.max));
      }

      return message;
    });
  };

  return { getErrorMessages };
}
