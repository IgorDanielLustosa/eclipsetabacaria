import { useState } from "react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Panel, submit } from "@/components/admin/Panel";
import { SettingsPanel } from "@/components/admin/SettingsPanel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import type { SiteSettings } from "@/types";

type StoreCfg = {
  id: number; name: string; is_primary: boolean; accepts_delivery: boolean; accepts_pickup: boolean; is_open: boolean;
  address: string | null; phone: string | null; opening_hours: string | null; prep_time_minutes: number; delivery_time_text: string | null; min_order_value: string;
};

export default function Settings({ store, site, canEdit }: { store: StoreCfg; site: SiteSettings | null; canEdit: boolean }) {
  const [f, setF] = useState({ ...store, address: store.address ?? "", phone: store.phone ?? "", opening_hours: store.opening_hours ?? "", delivery_time_text: store.delivery_time_text ?? "" });
  const text = (k: "address" | "phone" | "opening_hours" | "delivery_time_text", label: string, max: number) => (
    <div><Label htmlFor={`st-${k}`}>{label}</Label><Input id={`st-${k}`} className="mt-1.5" maxLength={max} disabled={!canEdit} value={f[k]} onChange={(e) => setF({ ...f, [k]: e.target.value })} /></div>
  );
  return (
    <>
      <PageTitle title={`Configurações — ${store.name}`} />
      <Panel title="Operação da loja" action={canEdit && <Button variant="gold" size="sm" onClick={() => submit("put", "/admin/configuracoes/loja", f)}>Salvar</Button>}>
        <div className="mb-6 flex flex-wrap gap-6 text-sm">
          {([["is_open", "Recebendo pedidos"], ["accepts_delivery", "Entrega"], ["accepts_pickup", "Retirada no local"]] as const).map(([k, l]) => (
            <label key={k} className="flex items-center gap-2"><Switch disabled={!canEdit} checked={f[k]} onCheckedChange={(v) => setF({ ...f, [k]: v })} /> {l}</label>
          ))}
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          {text("address", "Endereço para retirada", 255)}
          {text("phone", "Telefone da loja", 20)}
          {text("opening_hours", "Horário de funcionamento", 255)}
          {text("delivery_time_text", "Previsão de entrega (ex.: 40 a 60 min)", 80)}
          <div><Label htmlFor="st-prep">Tempo de preparo (min)</Label><Input id="st-prep" type="number" min={0} max={600} className="mt-1.5" disabled={!canEdit} value={f.prep_time_minutes} onChange={(e) => setF({ ...f, prep_time_minutes: Number(e.target.value) })} /></div>
          <div><Label htmlFor="st-min">Pedido mínimo (R$)</Label><Input id="st-min" inputMode="decimal" className="mt-1.5" disabled={!canEdit} value={f.min_order_value} onChange={(e) => setF({ ...f, min_order_value: e.target.value })} /></div>
        </div>
      </Panel>
      {site && canEdit && <SettingsPanel data={site} />}
    </>
  );
}
Settings.layout = adminLayout;
