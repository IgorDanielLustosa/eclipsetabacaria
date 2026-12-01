import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { ArrowLeft, ShoppingBag } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { ProductImage } from "@/components/site/ProductCard";
import { FieldError } from "@/components/site/AuthCard";
import { money } from "@/lib/auth";
import type { ProductCardData } from "@/types";

type Detail = ProductCardData & {
  description: string | null; category: string | null; stock: number | null;
  variations: { id: number; name: string; price: number; available: boolean }[];
  addons: { id: number; name: string; price: number }[];
};

export default function ProductPage({ product: p }: { product: Detail }) {
  const form = useForm({
    product_id: p.id, variation_id: p.variations.find((v) => v.available)?.id ?? null as number | null,
    addon_ids: [] as number[], quantity: 1, notes: "",
  });
  const base = p.variations.find((v) => v.id === form.data.variation_id)?.price ?? p.price;
  const unit = base + p.addons.filter((a) => form.data.addon_ids.includes(a.id)).reduce((s, a) => s + a.price, 0);
  const soldOut = !p.available || (p.variations.length > 0 && !p.variations.some((v) => v.available));

  function add(e: FormEvent) {
    e.preventDefault();
    form.post("/carrinho", { preserveScroll: true });
  }

  return (
    <section className="px-5 pb-10 pt-32 sm:pt-40">
      <div className="mx-auto max-w-6xl">
        <Link href="/catalogo" className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.2em] text-muted-foreground hover:text-gold-bright"><ArrowLeft className="h-4 w-4" /> Catálogo</Link>
        <div className="mt-8 grid gap-10 lg:grid-cols-2">
          <div className="overflow-hidden rounded-3xl border border-gold/25 shadow-card">
            <ProductImage src={p.image} alt={p.name} className="aspect-square w-full object-cover" />
          </div>
          <div>
            {p.category && <p className="eyebrow">{p.category}</p>}
            <h1 className="mt-3 text-3xl text-gold-gradient sm:text-4xl">{p.name}</h1>
            {p.short_description && <p className="mt-4 text-lg text-foreground/85">{p.short_description}</p>}
            <p className="mt-4 text-2xl text-gold-bright">{money(unit)}</p>
            <div className="gold-rule my-6 w-24" />
            {p.description && <div className="whitespace-pre-line leading-relaxed text-muted-foreground">{p.description}</div>}

            <form onSubmit={add} className="mt-8 space-y-5">
              {p.variations.length > 0 && (
                <fieldset>
                  <legend className="mb-2 text-sm">Escolha uma opção</legend>
                  <div className="flex flex-wrap gap-2">
                    {p.variations.map((v) => (
                      <label key={v.id} className={`cursor-pointer rounded-full border px-4 py-2 text-sm ${form.data.variation_id === v.id ? "border-gold bg-gold/15 text-gold-bright" : "border-border"} ${!v.available ? "opacity-40" : ""}`}>
                        <input type="radio" className="sr-only" name="variation" disabled={!v.available} checked={form.data.variation_id === v.id} onChange={() => form.setData("variation_id", v.id)} />
                        {v.name} · {money(v.price)}{!v.available && " (esgotado)"}
                      </label>
                    ))}
                  </div>
                  <FieldError msg={form.errors.variation_id} />
                </fieldset>
              )}
              {p.addons.length > 0 && (
                <fieldset>
                  <legend className="mb-2 text-sm">Adicionais</legend>
                  {p.addons.map((a) => (
                    <label key={a.id} className="flex items-center gap-3 py-1 text-sm">
                      <input type="checkbox" className="accent-[var(--gold)]" checked={form.data.addon_ids.includes(a.id)}
                        onChange={(e) => form.setData("addon_ids", e.target.checked ? [...form.data.addon_ids, a.id] : form.data.addon_ids.filter((x) => x !== a.id))} />
                      {a.name} <span className="text-muted-foreground">+ {money(a.price)}</span>
                    </label>
                  ))}
                </fieldset>
              )}
              <div className="grid grid-cols-[110px_1fr] gap-3">
                <div><Label htmlFor="qty">Quantidade</Label>
                  <Input id="qty" type="number" min={1} max={50} className="mt-1.5" value={form.data.quantity} onChange={(e) => form.setData("quantity", Math.max(1, Math.min(50, Number(e.target.value) || 1)))} /></div>
                <div><Label htmlFor="notes">Observação (opcional)</Label>
                  <Input id="notes" className="mt-1.5" maxLength={200} value={form.data.notes} onChange={(e) => form.setData("notes", e.target.value)} /></div>
              </div>
              <FieldError msg={form.errors.product_id ?? form.errors.quantity ?? form.errors.addon_ids} />
              <Button type="submit" variant="gold" size="lg" disabled={soldOut || form.processing}>
                <ShoppingBag /> {soldOut ? "Esgotado" : "Adicionar ao carrinho"}
              </Button>
              <p className="text-xs text-muted-foreground">Preços e disponibilidade são confirmados no fechamento do pedido. Venda exclusiva para maiores de 18 anos.</p>
            </form>
          </div>
        </div>
      </div>
    </section>
  );
}
