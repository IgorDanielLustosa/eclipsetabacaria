import { useState } from "react";
import { Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Switch } from "@/components/ui/switch";
import type { DeliveryZone } from "@/types";
import { Panel, destroy, submit } from "./Panel";

const blank = { name: "", fee: "", eta: "", notes: "" };

export function ZonesPanel({ zones }: { zones: DeliveryZone[] }) {
  const [f, setF] = useState(blank);

  function add() {
    submit("post", "/admin/zones", f, ["zones"], { onSuccess: () => setF(blank) });
  }
  function patch(z: DeliveryZone, p: Partial<Record<keyof DeliveryZone, unknown>>) {
    const row = { name: z.name, fee: z.fee ?? "", eta: z.eta ?? "", notes: z.notes ?? "", active: z.active ?? true };
    submit("put", `/admin/zones/${z.id}`, { ...row, ...p }, ["zones"]);
  }

  return (
    <Panel title="Bairros, taxas e prazos — Cidade Ocidental e região">
      <p className="mb-4 text-xs text-muted-foreground">
        Taxa vazia = “Consultar”. Use 0 para “Sem taxa”. Aplica-se apenas a produtos permitidos.
      </p>
      <div className="grid gap-2 md:grid-cols-[2fr_1fr_1fr_2fr_auto]">
        <Input placeholder="Bairro / região" maxLength={120} value={f.name} onChange={(e) => setF({ ...f, name: e.target.value })} aria-label="Bairro" />
        <Input placeholder="Taxa (R$)" inputMode="decimal" value={f.fee} onChange={(e) => setF({ ...f, fee: e.target.value })} aria-label="Taxa" />
        <Input placeholder="Prazo" maxLength={80} value={f.eta} onChange={(e) => setF({ ...f, eta: e.target.value })} aria-label="Prazo" />
        <Input placeholder="Observação" maxLength={300} value={f.notes} onChange={(e) => setF({ ...f, notes: e.target.value })} aria-label="Observação" />
        <Button variant="gold" onClick={add}>Adicionar</Button>
      </div>
      <ul className="mt-6 divide-y divide-border">
        {zones.map((z) => (
          <li key={z.id} className="grid items-center gap-2 py-3 md:grid-cols-[2fr_1fr_1fr_2fr_auto_auto]">
            <Input defaultValue={z.name} maxLength={120} aria-label="Bairro"
              onBlur={(e) => e.target.value.trim() && e.target.value !== z.name && patch(z, { name: e.target.value.trim() })} />
            <Input defaultValue={z.fee ?? ""} inputMode="decimal" aria-label="Taxa"
              onBlur={(e) => e.target.value !== String(z.fee ?? "") && patch(z, { fee: e.target.value })} />
            <Input defaultValue={z.eta ?? ""} maxLength={80} aria-label="Prazo"
              onBlur={(e) => e.target.value !== (z.eta ?? "") && patch(z, { eta: e.target.value })} />
            <Input defaultValue={z.notes ?? ""} maxLength={300} aria-label="Observação"
              onBlur={(e) => e.target.value !== (z.notes ?? "") && patch(z, { notes: e.target.value })} />
            <label className="flex items-center gap-2 text-xs text-muted-foreground">
              <Switch checked={!!z.active} onCheckedChange={(v) => patch(z, { active: v })} /> Ativo
            </label>
            <Button variant="ghost" size="icon" aria-label="Excluir"
              onClick={() => destroy(`/admin/zones/${z.id}`, "Excluir esta região?", ["zones"])}>
              <Trash2 />
            </Button>
          </li>
        ))}
        {!zones.length && <li className="py-4 text-sm text-muted-foreground">Nenhuma região cadastrada.</li>}
      </ul>
    </Panel>
  );
}
