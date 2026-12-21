import type { AxiosError } from "axios";
import { useAppStore } from "@/stores/app";
import type { IApiMessagesResponsesErrorWarning } from "@/shared/types/IApiResponses";

type AlertType = "success" | "error" | "warning";

export const customMessagesAlert = (type: AlertType | string, message: string) => {
  const appStore = useAppStore();
  appStore.showAlert(type as AlertType, message);
};

export const apiMessagesResponsesSuccess = (message: string) => {
  customMessagesAlert("success", message);
};

export const apiMessagesResponsesErrorWarning = (error: unknown, defaultMessage = "Algo salió mal") => {
  const axiosError = error as AxiosError<Partial<IApiMessagesResponsesErrorWarning>>;
  const status = axiosError.response?.status ?? 0;
  const data = axiosError.response?.data;

  const apiMessage = String(data?.message || defaultMessage);

  if (status >= 400 && status < 500) {
    customMessagesAlert("warning", apiMessage);
  } else if (status >= 500) {
    customMessagesAlert("error", apiMessage || "Intenta de nuevo más tarde");
  } else {
    customMessagesAlert("error", apiMessage);
  }
};
