import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { MapPin, Store, Truck } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { FieldError } from "@/components/site/AuthCard";
import { money } from "@/lib/auth";
import { cn } from "@/lib/utils";
import type { CartSummary } from "@/types";

type Addr = { id: number; label: string | null; line: string; neighborhood: string | null; fee: number | null; eta: string | null; served: boolean };
type StoreInfo = { name: string; address: string | null; phone: string | null; opening_hours: string | null; prep_time_minutes: number;
  delivery_time_text: string | null; accepts_delivery: boolean; accepts_pickup: boolean; is_open: boolean; min_order_value: string };

export default function Checkout({ cart, store, addresses, paymentMethods }: { cart: CartSummary; store: StoreInfo | null; addresses: Addr[]; paymentMethods: Record<string, string> }) {
  const served = addresses.filter((a) => a.served);
  const form = useForm({
    fulfillment: store?.accepts_delivery ? "delivery" : "pickup",
    address_id: served[0]?.id ?? null as number | null,
    payment_method: Object.keys(paymentMethods)[0] ?? "pix",
    change_for: "",
    notes: "",
  });
  const err = form.errors as Record<string, string | undefined>;
  const address = addresses.find((a) => a.id === form.data.address_id);
  const fee = form.data.fulfillment === "delivery" ? Number(address?.fee ?? 0) : 0;
  const total = Math.max(0, cart.subtotal - cart.discount) + fee;

  function submit(e: FormEvent) {
    e.preventDefault();
    form.transform((d) => ({ ...d, change_for: d.change_for ? Number(d.change_for.replace(",", ".")) : null }));
    form.post("/finalizar");
  }

  const mode = (value: "delivery" | "pickup", label: string, Icon: typeof Truck, enabled: boolean) => (
    <label className={cn("flex flex-1 cursor-pointer items-center gap-3 rounded-2xl border p-4", form.data.fulfillment === value ? "border-gold bg-gold/10" : "border-border", !enabled && "pointer-events-none opacity-40")}>
      <input type="radio" name="fulfillment" className="sr-only" disabled={!enabled} checked={form.data.fulfillment === value} onChange={() => form.setData("fulfillment", value)} />
      <Icon className="h-5 w-5 text-gold" /><span className="text-sm uppercase tracking-[0.12em]">{label}</span>
    </label>
  );

  return (
    <>
      <PageHero eyebrow="Finalizar" title="Entrega ou retirada" />
      <section className="px-5">
        <form onSubmit={submit} className="mx-auto grid max-w-6xl gap-8 lg:grid-cols-[1.5fr_1fr]">
          <div className="space-y-6">
            {store && !store.is_open && <p className="rounded-2xl border border-destructive/50 p-4 text-sm text-destructive">A loja não está recebendo pedidos no momento.</p>}
            <div className="flex flex-col gap-3 sm:flex-row">
              {mode("delivery", "Entrega", Truck, !!store?.accepts_delivery)}
              {mode("pickup", "Retirada no local", Store, !!store?.accepts_pickup)}
            </div>
            <FieldError msg={err.fulfillment} />

            {form.data.fulfillment === "delivery" ? (
              <div className="glass rounded-2xl border border-border p-5">
                <p className="eyebrow mb-3">Endereço de entrega</p>
                {addresses.length ? (
                  <div className="space-y-2">
                    {addresses.map((a) => (
                      <label key={a.id} className={cn("flex cursor-pointer gap-3 rounded-xl border p-3 text-sm", form.data.address_id === a.id ? "border-gold" : "border-border", !a.served && "opacity-50")}>
                        <input type="radio" name="address" disabled={!a.served} checked={form.data.address_id === a.id} onChange={() => form.setData("address_id", a.id)} className="accent-[var(--gold)]" />
                        <span><span className="text-foreground">{a.label ? `${a.label}: ` : ""}{a.line}</span><br />
                          <span className="text-xs text-muted-foreground">{a.neighborhood} · {a.served ? `taxa ${a.fee == null ? "a consultar" : money(a.fee)}${a.eta ? ` · ${a.eta}` : ""}` : "fora da região atendida"}</span></span>
                      </label>
                    ))}
                  </div>
                ) : <p className="text-sm text-muted-foreground">Você ainda não cadastrou endereços.</p>}
                <Link href="/conta#enderecos" className="mt-3 inline-block text-sm text-gold-bright underline">Cadastrar novo endereço</Link>
                <FieldError msg={err.address_id} />
                {store?.delivery_time_text && <p className="mt-3 text-xs text-muted-foreground">Previsão de entrega: {store.delivery_time_text}</p>}
              </div>
            ) : (
              <div className="glass rounded-2xl border border-border p-5 text-sm">
                <p className="eyebrow mb-3">Retirar em</p>
                <p className="flex gap-2"><MapPin className="h-4 w-4 shrink-0 text-gold" />{store?.address ?? "Endereço informado pela loja"}</p>
                <p className="mt-2 text-muted-foreground">{store?.opening_hours ?? ""} · Previsão de preparo: ~{store?.prep_time_minutes} min · Sem taxa de entrega.</p>
                <p className="mt-2 text-xs text-gold">Apresente documento com foto na retirada (venda exclusiva para maiores de 18 anos).</p>
              </div>
            )}

            <div className="glass space-y-4 rounded-2xl border border-border p-5">
              <p className="eyebrow">Pagamento (na entrega ou retirada)</p>
              <div className="flex flex-wrap gap-2">
                {Object.entries(paymentMethods).map(([k, v]) => (
                  <label key={k} className={cn("cursor-pointer rounded-full border px-4 py-2 text-sm", form.data.payment_method === k ? "border-gold bg-gold/15 text-gold-bright" : "border-border")}>
                    <input type="radio" className="sr-only" checked={form.data.payment_method === k} onChange={() => form.setData("payment_method", k)} />{v}
                  </label>
                ))}
              </div>
              {form.data.payment_method === "cash" && (
                <div className="max-w-xs"><Label htmlFor="change">Troco para (opcional)</Label><Input id="change" inputMode="decimal" className="mt-1.5" value={form.data.change_for} onChange={(e) => form.setData("change_for", e.target.value)} /></div>
              )}
              <div><Label htmlFor="notes">Observações do pedido</Label><Textarea id="notes" rows={3} maxLength={500} className="mt-1.5" value={form.data.notes} onChange={(e) => form.setData("notes", e.target.value)} /></div>
            </div>
          </div>

          <aside className="glass h-fit space-y-3 rounded-2xl border border-border p-5 text-sm">
            <p className="eyebrow">Revisão</p>
            <ul className="divide-y divide-border">
              {cart.items.map((i) => <li key={i.id} className="flex justify-between gap-2 py-2"><span>{i.quantity}× {i.name}{i.variation ? ` — ${i.variation}` : ""}</span><span>{money(i.line_total)}</span></li>)}
            </ul>
            <dl className="space-y-1 border-t border-border pt-3">
              <div className="flex justify-between"><dt className="text-muted-foreground">Subtotal</dt><dd>{money(cart.subtotal)}</dd></div>
              {cart.discount > 0 && <div className="flex justify-between"><dt className="text-muted-foreground">Desconto</dt><dd>− {money(cart.discount)}</dd></div>}
              {form.data.fulfillment === "delivery" && <div className="flex justify-between"><dt className="text-muted-foreground">Taxa de entrega</dt><dd>{money(fee)}</dd></div>}
              <div className="flex justify-between text-base text-gold-bright"><dt>Total</dt><dd>{money(total)}</dd></div>
            </dl>
            <FieldError msg={err.cart ?? err.coupon ?? err.payment_method} />
            <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing || !store?.is_open || (form.data.fulfillment === "delivery" && !form.data.address_id)}>
              {form.processing ? "Enviando..." : "Confirmar pedido"}
            </Button>
            <p className="text-xs text-muted-foreground">O valor final é calculado pela loja no momento da confirmação.</p>
          </aside>
        </form>
      </section>
    </>
  );
}
