import { useState } from "react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Panel, destroy, submit } from "@/components/admin/Panel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { money } from "@/lib/auth";

type Coupon = { id: number; code: string; type: "percent" | "fixed"; value: number; min_subtotal: number; max_uses: number | null;
  used_count: number; active: boolean; global: boolean; starts_at: string | null; ends_at: string | null };
type Draft = { id?: number; code: string; type: "percent" | "fixed"; value: string; min_subtotal: string; max_uses: string; starts_at: string; ends_at: string; active: boolean; global: boolean };
const empty: Draft = { code: "", type: "percent", value: "", min_subtotal: "", max_uses: "", starts_at: "", ends_at: "", active: true, global: false };

export default function Coupons({ coupons, abilities }: { coupons: Coupon[]; abilities: { create: boolean; update: boolean; delete: boolean; global: boolean } }) {
  const [d, setD] = useState<Draft | null>(null);
  function save() {
    if (!d) return;
    const data = { ...d, max_uses: d.max_uses || null, starts_at: d.starts_at || null, ends_at: d.ends_at || null };
    submit(d.id ? "put" : "post", d.id ? `/admin/cupons/${d.id}` : "/admin/cupons", data, { onSuccess: () => setD(null) });
  }
  return (
    <>
      <PageTitle title="Cupons" />
      <Panel title="Cupons de desconto" action={abilities.create && <Button variant="gold" size="sm" onClick={() => setD({ ...empty })}><Plus /> Novo cupom</Button>}>
        {d && (
          <div className="mb-6 grid gap-3 rounded-xl border border-gold/30 p-4 sm:grid-cols-3">
            <div><Label>Código</Label><Input className="mt-1" value={d.code} maxLength={40} onChange={(e) => setD({ ...d, code: e.target.value.toUpperCase() })} /></div>
            <div><Label>Tipo</Label>
              <select className="mt-1 h-9 w-full rounded-md border border-input bg-card px-2 text-sm" value={d.type} onChange={(e) => setD({ ...d, type: e.target.value as Draft["type"] })}>
                <option value="percent">Percentual (%)</option><option value="fixed">Valor fixo (R$)</option>
              </select></div>
            <div><Label>Valor</Label><Input className="mt-1" inputMode="decimal" value={d.value} onChange={(e) => setD({ ...d, value: e.target.value })} /></div>
            <div><Label>Subtotal mínimo (R$)</Label><Input className="mt-1" inputMode="decimal" value={d.min_subtotal} onChange={(e) => setD({ ...d, min_subtotal: e.target.value })} /></div>
            <div><Label>Limite de usos</Label><Input className="mt-1" inputMode="numeric" value={d.max_uses} onChange={(e) => setD({ ...d, max_uses: e.target.value.replace(/\D/g, "") })} /></div>
            <div className="flex items-end gap-4 text-sm">
              <label className="flex items-center gap-2"><Switch checked={d.active} onCheckedChange={(v) => setD({ ...d, active: v })} /> Ativo</label>
              {abilities.global && !d.id && <label className="flex items-center gap-2"><Switch checked={d.global} onCheckedChange={(v) => setD({ ...d, global: v })} /> Global</label>}
            </div>
            <div><Label>Início</Label><Input className="mt-1" type="date" value={d.starts_at} onChange={(e) => setD({ ...d, starts_at: e.target.value })} /></div>
            <div><Label>Fim</Label><Input className="mt-1" type="date" value={d.ends_at} onChange={(e) => setD({ ...d, ends_at: e.target.value })} /></div>
            <div className="flex items-end justify-end gap-2"><Button variant="ghost" onClick={() => setD(null)}>Cancelar</Button><Button variant="gold" onClick={save}>Salvar</Button></div>
          </div>
        )}
        <ul className="divide-y divide-border text-sm">
          {coupons.map((c) => (
            <li key={c.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
              <div>
                <p className="font-mono text-gold-bright">{c.code} {c.global && <span className="ml-1 text-xs text-muted-foreground">(global)</span>}</p>
                <p className="text-xs text-muted-foreground">{c.type === "percent" ? `${c.value}%` : money(c.value)} · mín. {money(c.min_subtotal)} · usos {c.used_count}/{c.max_uses ?? "∞"} · {c.active ? "ativo" : "inativo"}{c.ends_at ? ` · até ${c.ends_at}` : ""}</p>
              </div>
              <div className="flex gap-1">
                {abilities.update && <Button variant="ghost" size="icon" aria-label="Editar" onClick={() => setD({ id: c.id, code: c.code, type: c.type, value: String(c.value), min_subtotal: String(c.min_subtotal), max_uses: c.max_uses ? String(c.max_uses) : "", starts_at: c.starts_at ?? "", ends_at: c.ends_at ?? "", active: c.active, global: c.global })}><Pencil /></Button>}
                {abilities.delete && <Button variant="ghost" size="icon" aria-label="Excluir" onClick={() => destroy(`/admin/cupons/${c.id}`, `Excluir o cupom ${c.code}?`)}><Trash2 /></Button>}
              </div>
            </li>
          ))}
          {!coupons.length && <li className="py-3 text-muted-foreground">Nenhum cupom.</li>}
        </ul>
      </Panel>
    </>
  );
}
Coupons.layout = adminLayout;
