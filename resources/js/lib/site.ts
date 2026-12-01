import { usePage } from "@inertiajs/react";
import type { HourRow, SharedProps, SiteSettings } from "@/types";

export const BUSINESS = {
  name: "ECLIPSE Tabacaria e Acessórios",
  city: "Cidade Ocidental",
  state: "Goiás",
  uf: "GO",
  country: "Brasil",
} as const;

export const PENDING = "A ser informado pelo estabelecimento";

export const ASSETS = {
  emblem: "/images/eclipse-emblem.webp",
  logo: "/images/eclipse-logo.webp",
} as const;

/** Dados institucionais compartilhados pelo servidor (site_settings). */
export function useSettings(): SiteSettings | undefined {
  return usePage<SharedProps>().props.settings;
}

export function onlyDigits(v?: string | null) {
  return (v ?? "").replace(/\D/g, "");
}

export function whatsappLink(number?: string | null, text?: string) {
  const d = onlyDigits(number);
  if (!d) return null;
  const full = d.startsWith("55") ? d : `55${d}`;
  return `https://wa.me/${full}${text ? `?text=${encodeURIComponent(text)}` : ""}`;
}

export function parseHours(h: unknown): HourRow[] {
  if (!Array.isArray(h)) return [];
  return h.filter((r): r is HourRow => !!r && typeof r === "object" && "day" in r && "open" in r);
}

export function mapsEmbedUrl(s?: SiteSettings | null) {
  const q =
    s?.maps_query?.trim() ||
    [s?.address, s?.neighborhood, `${BUSINESS.city} - ${BUSINESS.uf}`, BUSINESS.country]
      .filter(Boolean)
      .join(", ");
  return `https://www.google.com/maps?q=${encodeURIComponent(q)}&output=embed`;
}

export function slugify(v: string) {
  return v
    .normalize("NFD")
    .replace(/[̀-ͯ]/g, "")
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 80);
}

/** Caminho atual (sem query string), para destacar o menu ativo. */
export function useCurrentPath() {
  return usePage().url.split("?")[0] || "/";
}
