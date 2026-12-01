import { Link, router } from "@inertiajs/react";
import { useState } from "react";
import { Minus, Plus, Trash2 } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { ProductImage } from "@/components/site/ProductCard";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { money } from "@/lib/auth";
import type { CartSummary } from "@/types";

const opts = { preserveScroll: true } as const;

export default function Cart({ cart }: { cart: CartSummary }) {
  const [code, setCode] = useState(cart.coupon ?? "");
  const total = Math.max(0, cart.subtotal - cart.discount);
  return (
    <>
      <PageHero eyebrow="Seu pedido" title="Carrinho" />
      <section className="px-5">
        <div className="mx-auto grid max-w-6xl gap-8 lg:grid-cols-[1.6fr_1fr]">
          <div className="glass rounded-2xl border border-border p-5">
            {cart.items.length ? (
              <ul className="divide-y divide-border">
                {cart.items.map((i) => (
                  <li key={i.id} className="grid grid-cols-[64px_minmax(0,1fr)_auto] gap-4 py-4">
                    <ProductImage src={i.image} alt="" className="h-16 w-16 rounded-lg object-cover" />
                    <div className="min-w-0">
                      <p className="text-foreground">{i.name}{i.variation ? ` — ${i.variation}` : ""}</p>
                      {i.addons.length > 0 && <p className="text-xs text-muted-foreground">+ {i.addons.map((a) => a.name).join(", ")}</p>}
                      {i.notes && <p className="text-xs italic text-muted-foreground">Obs.: {i.notes}</p>}
                      {i.error && <p className="mt-1 text-xs text-destructive">{i.error}</p>}
                      <div className="mt-2 flex items-center gap-2">
                        <Button variant="ghost" size="icon" aria-label="Diminuir" onClick={() => router.patch(`/carrinho/${i.id}`, { quantity: i.quantity - 1 }, opts)}><Minus /></Button>
                        <span className="w-6 text-center text-sm">{i.quantity}</span>
                        <Button variant="ghost" size="icon" aria-label="Aumentar" onClick={() => router.patch(`/carrinho/${i.id}`, { quantity: i.quantity + 1 }, opts)}><Plus /></Button>
                        <Button variant="ghost" size="icon" aria-label="Remover" onClick={() => router.delete(`/carrinho/${i.id}`, opts)}><Trash2 /></Button>
                      </div>
                    </div>
                    <span className="text-right text-sm">{money(i.line_total)}<br /><span className="text-xs text-muted-foreground">{money(i.unit_price)} un.</span></span>
                  </li>
                ))}
              </ul>
            ) : (
              <div className="py-10 text-center text-muted-foreground">
                Seu carrinho está vazio.
                <div className="mt-6"><Button asChild variant="gold"><Link href="/catalogo">Ver catálogo</Link></Button></div>
              </div>
            )}
          </div>
          {cart.items.length > 0 && (
            <aside className="glass h-fit space-y-4 rounded-2xl border border-border p-5">
              <div className="flex gap-2">
                <Input placeholder="Cupom" value={code} maxLength={40} onChange={(e) => setCode(e.target.value.toUpperCase())} aria-label="Cupom" />
                <Button variant="goldOutline" onClick={() => router.post("/carrinho/cupom", { code: code || null }, opts)}>{cart.coupon ? "Trocar" : "Aplicar"}</Button>
              </div>
              {cart.coupon_error && <p className="text-xs text-destructive">{cart.coupon_error}</p>}
              <dl className="space-y-1 text-sm">
                <div className="flex justify-between"><dt className="text-muted-foreground">Subtotal</dt><dd>{money(cart.subtotal)}</dd></div>
                {cart.discount > 0 && <div className="flex justify-between"><dt className="text-muted-foreground">Desconto ({cart.coupon})</dt><dd>− {money(cart.discount)}</dd></div>}
                <div className="flex justify-between text-xs text-muted-foreground"><dt>Taxa de entrega</dt><dd>calculada no próximo passo</dd></div>
                <div className="flex justify-between border-t border-border pt-2 text-base text-gold-bright"><dt>Total parcial</dt><dd>{money(total)}</dd></div>
              </dl>
              <Button asChild variant="gold" size="lg" className="w-full" disabled={cart.has_errors}>
                <Link href="/finalizar" disabled={cart.has_errors}>Continuar</Link>
              </Button>
              {cart.has_errors && <p className="text-xs text-destructive">Remova ou ajuste os itens indisponíveis para continuar.</p>}
            </aside>
          )}
        </div>
      </section>
    </>
  );
}
