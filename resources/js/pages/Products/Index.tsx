import { useMemo, useState } from "react";
import { Search } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { ProductCard } from "@/components/site/ProductCard";
import { Reveal } from "@/components/site/Reveal";
import { Input } from "@/components/ui/input";
import { cn } from "@/lib/utils";
import type { Category, ProductCardData } from "@/types";

export default function Products({ products, categories }: { products: ProductCardData[]; categories: Category[] }) {
  const [q, setQ] = useState("");
  const [cat, setCat] = useState<string | null>(null);
  const filtered = useMemo(() => {
    const term = q.trim().toLowerCase();
    return products.filter(
      (p) =>
        (!cat || p.category_id === cat) &&
        (!term || `${p.name} ${p.short_description ?? ""}`.toLowerCase().includes(term)),
    );
  }, [products, q, cat]);
  const usedCats = categories.filter((c) => products.some((p) => p.category_id === c.id));

  return (
    <>
      <PageHero
        eyebrow="Catálogo"
        title="Acessórios"
        text="Peças selecionadas, organizadas por categoria. Consulte disponibilidade pelo atendimento."
      />
      <section className="px-5">
        <div className="mx-auto max-w-7xl">
          <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div className="relative w-full md:max-w-sm">
              <Search
                className="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden
              />
              <Input
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder="Buscar acessório"
                aria-label="Buscar acessório"
                className="h-12 rounded-full bg-card pl-11"
                maxLength={80}
              />
            </div>
            <div
              className="-mx-5 flex gap-2 overflow-x-auto px-5 pb-1 md:mx-0 md:flex-wrap md:px-0"
              role="group"
              aria-label="Filtrar por categoria"
            >
              {[{ id: null, name: "Todos" }, ...usedCats].map((c) => (
                <button
                  key={c.id ?? "all"}
                  type="button"
                  onClick={() => setCat(c.id)}
                  aria-pressed={cat === c.id}
                  className={cn(
                    "shrink-0 rounded-full border px-4 py-2 text-xs uppercase tracking-[0.15em] transition",
                    cat === c.id
                      ? "border-gold bg-gold/15 text-gold-bright"
                      : "border-border text-muted-foreground hover:border-gold/50 hover:text-foreground",
                  )}
                >
                  {c.name}
                </button>
              ))}
            </div>
          </div>
          {filtered.length ? (
            <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              {filtered.map((p, i) => (
                <Reveal key={p.id} delay={Math.min(i, 6) * 0.06}>
                  <ProductCard p={p} category={categories.find((c) => c.id === p.category_id)?.name} />
                </Reveal>
              ))}
            </div>
          ) : (
            <p className="mt-16 text-center text-muted-foreground">
              {products.length
                ? "Nenhum acessório encontrado para essa busca."
                : "Nosso catálogo de acessórios está sendo preparado. Volte em breve."}
            </p>
          )}
          <p className="mx-auto mt-16 max-w-2xl text-center text-xs text-muted-foreground">
            Este site não realiza vendas on-line nem divulga produtos fumígenos. As informações têm caráter
            institucional; disponibilidade e condições são tratadas no atendimento, exclusivamente com maiores de 18
            anos.
          </p>
        </div>
      </section>
    </>
  );
}
