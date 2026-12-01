import { useState } from "react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Panel, submit } from "@/components/admin/Panel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Switch } from "@/components/ui/switch";
import { slugify } from "@/lib/site";

type S = { id: number; name: string; slug: string; active: boolean; is_primary: boolean; products_count: number; zones_count: number };

export default function Stores({ stores, canManage }: { stores: S[]; canManage: boolean }) {
  const [name, setName] = useState("");
  return (
    <>
      <PageTitle title="Lojas" />
      <Panel title="Lojas da plataforma">
        {canManage && (
          <div className="mb-6 flex flex-wrap gap-2">
            <Input placeholder="Nome da nova loja" value={name} maxLength={120} onChange={(e) => setName(e.target.value)} className="max-w-sm" aria-label="Nome" />
            <Button variant="gold" disabled={!name.trim()} onClick={() => submit("post", "/admin/lojas", { name, slug: slugify(name), active: true }, { onSuccess: () => setName("") })}>Criar loja</Button>
          </div>
        )}
        <ul className="divide-y divide-border text-sm">
          {stores.map((s) => (
            <li key={s.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
              <div><p className="text-foreground">{s.name} {s.is_primary && <span className="text-xs text-gold">(principal)</span>}</p>
                <p className="text-xs text-muted-foreground">/{s.slug} · {s.products_count} produtos · {s.zones_count} regiões</p></div>
              {canManage && (
                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                  <Switch checked={s.active} disabled={s.is_primary} onCheckedChange={(v) => submit("put", `/admin/lojas/${s.id}`, { name: s.name, slug: s.slug, active: v })} /> Ativa
                </label>
              )}
            </li>
          ))}
        </ul>
        <p className="mt-4 text-xs text-muted-foreground">Para vincular um proprietário: selecione a loja no topo do painel e crie o usuário em Usuários com o perfil Proprietário.</p>
      </Panel>
    </>
  );
}
Stores.layout = adminLayout;
