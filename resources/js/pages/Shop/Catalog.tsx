import { router } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { Search } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { ProductCard } from "@/components/site/ProductCard";
import { Input } from "@/components/ui/input";
import { Pagination } from "@/layouts/AdminLayout";
import { cn } from "@/lib/utils";
import type { Category, Paginated, ProductCardData } from "@/types";

type Props = { products: Paginated<ProductCardData>; categories: Category[]; filters: { q: string; categoria: string | null } };

export default function Catalog({ products, categories, filters }: Props) {
  const [q, setQ] = useState(filters.q);
  const go = (patch: Record<string, string | null>) =>
    router.get("/catalogo", Object.fromEntries(Object.entries({ q, categoria: filters.categoria, ...patch }).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });
  const search = (e: FormEvent) => { e.preventDefault(); go({ q }); };

  return (
    <>
      <PageHero eyebrow="Catálogo exclusivo" title="Acessórios" text="Escolha seus produtos e receba em casa ou retire na loja." />
      <section className="px-5">
        <div className="mx-auto max-w-7xl">
          <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <form onSubmit={search} className="relative w-full md:max-w-sm">
              <Search className="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" aria-hidden />
              <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Buscar acessório" aria-label="Buscar acessório" className="h-12 rounded-full bg-card pl-11" maxLength={80} />
            </form>
            <div className="-mx-5 flex gap-2 overflow-x-auto px-5 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="Filtrar por categoria">
              {[{ id: null, name: "Todos" }, ...categories].map((c) => (
                <button key={c.id ?? "all"} type="button" onClick={() => go({ categoria: c.id })} aria-pressed={filters.categoria === c.id}
                  className={cn("shrink-0 rounded-full border px-4 py-2 text-xs uppercase tracking-[0.15em] transition",
                    filters.categoria === c.id ? "border-gold bg-gold/15 text-gold-bright" : "border-border text-muted-foreground hover:border-gold/50 hover:text-foreground")}>
                  {c.name}
                </button>
              ))}
            </div>
          </div>
          {products.data.length ? (
            <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              {products.data.map((p) => <ProductCard key={p.id} p={p} category={categories.find((c) => c.id === p.category_id)?.name} />)}
            </div>
          ) : (
            <p className="mt-16 text-center text-muted-foreground">Nenhum produto encontrado.</p>
          )}
          <Pagination links={products.links} />
        </div>
      </section>
    </>
  );
}
