import { useQuery } from "@tanstack/vue-query";
import { fetchPermisos, fetchRoles } from "@/modules/users/api/users";

export const useRoles = () =>
  useQuery({
    queryKey: ["roles"],
    queryFn: fetchRoles,
    staleTime: 10000,
  });

export const usePermisos = () =>
  useQuery({
    queryKey: ["permisos"],
    queryFn: fetchPermisos,
    staleTime: 30000,
  });
