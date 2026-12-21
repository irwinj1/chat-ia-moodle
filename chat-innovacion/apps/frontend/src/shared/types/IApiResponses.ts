export interface IApiDataObjectResponse<T> {
  data: T;
}

/** Contrato de error estándar del backend (ApiExceptionHandler) */
export interface IApiMessagesResponsesErrorWarning {
  status: number;
  codigo: string;
  message: string;
  errors?: Record<string, string[]>;
  details?: {
    exception: string;
    original_message: string;
    file: string;
    line: number;
  };
}

export type IApiMessagesResponseSuccess = Pick<IApiMessagesResponsesErrorWarning, "message">;

export interface IApiMessagesResponseSuccessWithData<T> {
  message: string;
  data: T;
}
