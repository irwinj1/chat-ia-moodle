import http from "@/core/api/defaultAxiosConfig";

export const fetchWithPagination = async <T>(url: string, params: Record<string, unknown>) => {
  const response = await http.get<{ data: T[]; total: number }>(url, { params });
  return response.data;
};
