import type { App } from "vue";

type AllowedExtensions = string;

export const isDui = (dui: string) => {
  if (dui === null) return false;
  let valido = false;

  if (dui.length === 10) {
    if (dui !== "00000000-0") {
      const [digitosStr, validadorStr] = dui.split("-");
      if (digitosStr && validadorStr) {
        if (validadorStr.length === 1) {
          const digitos = digitosStr.split("").map((digito) => parseInt(digito, 10));
          const validador = parseInt(validadorStr, 10);

          const suma = digitos.reduce((total, digito, index) => (total += digito * (9 - index)), 0);
          let mod = suma % 10;
          mod = validador === 0 && mod === 0 ? 10 : mod;
          const resta = 10 - mod;
          if (resta === validador) {
            valido = true;
          }
        }
      }
    }
  }
  return valido;
};

export const isNit = (nit: string) => {
  if (!nit) return false;
  let valido = false;

  if (nit.length === 17) {
    if (nit !== "0000-000000-000-0" && /^[0-9]{4}-[0-9]{6}-[0-9]{3}-[0-9]$/.test(nit)) {
      const [ubicacion, fecha, correlativoStr, validadorStr] = nit.split("-");
      const digitos = (ubicacion + fecha + correlativoStr).split("").map((digito) => parseInt(digito, 10));
      const validador = parseInt(validadorStr, 10);
      const correlativo = parseInt(correlativoStr, 10);
      let suma = 0;
      let mod = 0;

      if (correlativo <= 100) {
        suma = digitos.reduce((total, digito, index) => total + digito * (14 - index), 0);
        mod = suma % 11;
        mod = mod === 10 ? 0 : mod;
      } else {
        suma = digitos.reduce(
          (total, digito, index) => total + digito * (3 + 6 * Math.floor((index + 5) / 6) - (index + 1)),
          0,
        );
        mod = suma % 11;
        mod = mod > 1 ? 11 - mod : 0;
      }

      if (mod === validador) {
        valido = true;
      }
    }
  }

  return valido;
};

export const isAlphaNumeric = (value: string) => {
  if (value === null) return false;
  return /^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ°\s]*$/.test(value);
};

export const alphaNumericWithSpecialChars = (value: string) => {
  if (value === null) return false;
  return /^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s.,\-_#@()]*$/.test(value);
};

export const alphaNumericWithPuntuationMarks = (value: string) => {
  if (value === null) return false;
  return /^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s.,-;!¡"]*$/.test(value);
};

export const fileTypeValidation = (files: FileList, allowedExtensions: AllowedExtensions[]) => {
  if (!files || files.length === 0) return false;
  const array = [...files];
  for (const file of array) {
    const extension = file.type.toLowerCase() as AllowedExtensions;
    return allowedExtensions.includes(extension);
  }
  return false;
};

export const singleFileTypeValidation = (file: File | null, allowedExtensions: AllowedExtensions[]) => {
  if (!file) return false;
  const extension = file.type.toLowerCase() as AllowedExtensions;
  return allowedExtensions.includes(extension);
};

export const fileSizeValidation = (files: FileList, maxSizeInBytes: number) => {
  if (!files || files.length === 0) return false;
  const array = [...files];
  return array.every((file) => file.size <= maxSizeInBytes);
};

export const globalFunctions = {
  isDui,
  isNit,
  isAlphaNumeric,
  alphaNumericWithSpecialChars,
  alphaNumericWithPuntuationMarks,
  fileTypeValidation,
  singleFileTypeValidation,
  fileSizeValidation,
};

// Plugin para registrar automáticamente cada función globalmente en Vue
export default {
  install(app: App) {
    Object.entries(globalFunctions).forEach(([name, func]) => {
      app.config.globalProperties[`$${name}`] = func;
    });
  },
};
