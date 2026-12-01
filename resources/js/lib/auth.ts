import { usePage } from "@inertiajs/react";
import type { SharedProps } from "@/types";

export const brl = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" });
export const money = (v: number | string | null | undefined) => brl.format(Number(v ?? 0));
export const dateTime = (iso: string) => new Date(iso).toLocaleString("pt-BR");

export function useAuth() {
  return usePage<SharedProps>().props.auth?.user ?? null;
}

/** Apenas para exibir/ocultar elementos. A autorização real é sempre feita no servidor. */
export function useCan() {
  const user = useAuth();
  const perms = new Set(user?.permissions ?? []);
  return (...keys: string[]) => keys.some((k) => perms.has(k));
}
