import { useState } from "react";
import { Plus, Trash2 } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { submit } from "@/components/admin/Panel";
import { money } from "@/lib/auth";

type P = { id: string; name: string; price: number; variations: { id: number; name: string; price: number }[] };
type Line = { product_id: string; variation_id: string; quantity: number };

/** Pedido de atendimento (retirada). Valores exibidos são estimativas: o servidor recalcula tudo. */
export default function CreateOrder({ products, paymentMethods }: { products: P[]; paymentMethods: Record<string, string> }) {
  const [email, setEmail] = useState("");
  const [lines, setLines] = useState<Line[]>([{ product_id: "", variation_id: "", quantity: 1 }]);
  const [payment, setPayment] = useState(Object.keys(paymentMethods)[0] ?? "pix");
  const [notes, setNotes] = useState("");
  const price = (l: Line) => {
    const p = products.find((x) => x.id === l.product_id);
    const v = p?.variations.find((x) => String(x.id) === l.variation_id);
    return (v?.price ?? p?.price ?? 0) * l.quantity;
  };
  const set = (i: number, patch: Partial<Line>) => setLines(lines.map((l, j) => (j === i ? { ...l, ...patch } : l)));

  return (
    <>
      <PageTitle title="Pedido manual (retirada)" />
      <div className="glass max-w-3xl space-y-5 rounded-2xl border border-border p-5">
        <p className="text-xs text-muted-foreground">O cliente precisa ter cadastro verificado e 18 anos ou mais. O pedido fica registrado em nome dele e a auditoria registra você como responsável.</p>
        <div>
          <Label htmlFor="o-email">E-mail do cliente</Label>
          <Input id="o-email" type="email" className="mt-1.5" value={email} maxLength={255} onChange={(e) => setEmail(e.target.value)} />
        </div>
        <div className="space-y-2">
          {lines.map((l, i) => {
            const p = products.find((x) => x.id === l.product_id);
            return (
              <div key={i} className="grid grid-cols-[1fr_1fr_80px_auto] gap-2">
                <select aria-label="Produto" value={l.product_id} onChange={(e) => set(i, { product_id: e.target.value, variation_id: "" })} className="rounded-md border border-input bg-card px-2 text-sm">
                  <option value="">Produto</option>
                  {products.map((x) => <option key={x.id} value={x.id}>{x.name}</option>)}
                </select>
                <select aria-label="Variação" value={l.variation_id} disabled={!p?.variations.length} onChange={(e) => set(i, { variation_id: e.target.value })} className="rounded-md border border-input bg-card px-2 text-sm">
                  <option value="">{p?.variations.length ? "Variação" : "—"}</option>
                  {p?.variations.map((v) => <option key={v.id} value={v.id}>{v.name} ({money(v.price)})</option>)}
                </select>
                <Input type="number" min={1} max={50} value={l.quantity} aria-label="Quantidade" onChange={(e) => set(i, { quantity: Math.max(1, Number(e.target.value)) })} />
                <Button variant="ghost" size="icon" aria-label="Remover" onClick={() => setLines(lines.filter((_, j) => j !== i))}><Trash2 /></Button>
              </div>
            );
          })}
          <Button variant="goldOutline" size="sm" onClick={() => setLines([...lines, { product_id: "", variation_id: "", quantity: 1 }])}><Plus /> Item</Button>
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <Label>Pagamento</Label>
            <select value={payment} onChange={(e) => setPayment(e.target.value)} className="mt-1.5 h-9 w-full rounded-md border border-input bg-card px-2 text-sm">
              {Object.entries(paymentMethods).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
            </select>
          </div>
          <div>
            <Label htmlFor="o-notes">Observações</Label>
            <Input id="o-notes" className="mt-1.5" value={notes} maxLength={500} onChange={(e) => setNotes(e.target.value)} />
          </div>
        </div>
        <div className="flex items-center justify-between">
          <span className="text-sm text-muted-foreground">Estimativa: {money(lines.reduce((s, l) => s + price(l), 0))}</span>
          <Button variant="gold" onClick={() => submit("post", "/admin/pedidos", {
            customer_email: email, payment_method: payment, notes,
            items: lines.filter((l) => l.product_id).map((l) => ({ product_id: l.product_id, variation_id: l.variation_id || null, quantity: l.quantity })),
          })}>Registrar pedido</Button>
        </div>
      </div>
    </>
  );
}
CreateOrder.layout = adminLayout;
