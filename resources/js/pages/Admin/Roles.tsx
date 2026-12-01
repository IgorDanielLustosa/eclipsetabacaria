import { useState } from "react";
import { Plus } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { submit } from "@/components/admin/Panel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";

type Role = { id: number; slug: string; name: string; level: number; is_system: boolean; store_scoped: boolean; permissions: string[] };
type Perm = { key: string; module: string; description: string };
type Draft = { id?: number; name: string; level: number; permissions: string[] };

export default function Roles({ roles, permissions, canManage }: { roles: Role[]; permissions: Perm[]; canManage: boolean }) {
  const [d, setD] = useState<Draft | null>(null);
  const modules = [...new Set(permissions.map((p) => p.module))];
  const has = (r: Role, k: string) => r.permissions.includes("*") || r.permissions.includes(k);

  return (
    <>
      <PageTitle title="Funções e permissões">
        {canManage && <Button variant="gold" size="sm" onClick={() => setD({ name: "", level: 30, permissions: [] })}><Plus /> Nova função</Button>}
      </PageTitle>
      <p className="mb-4 text-xs text-muted-foreground">Funções de sistema são definidas no código (PermissionCatalog) e não podem ser alteradas pela interface. Funções personalizadas ficam entre Cliente (10) e Proprietário (80) na hierarquia.</p>

      {d && (
        <div className="glass mb-6 rounded-2xl border border-gold/30 p-5">
          <div className="grid gap-3 sm:grid-cols-[2fr_1fr_auto]">
            <Input placeholder="Nome da função" value={d.name} maxLength={80} onChange={(e) => setD({ ...d, name: e.target.value })} aria-label="Nome" />
            <Input type="number" min={11} max={79} value={d.level} onChange={(e) => setD({ ...d, level: Number(e.target.value) })} aria-label="Nível" />
            <div className="flex gap-2">
              <Button variant="ghost" onClick={() => setD(null)}>Cancelar</Button>
              <Button variant="gold" onClick={() => submit(d.id ? "put" : "post", d.id ? `/admin/funcoes/${d.id}` : "/admin/funcoes", d, { onSuccess: () => setD(null) })}>Salvar</Button>
            </div>
          </div>
          <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {modules.filter((m) => m !== "Cliente").map((m) => (
              <div key={m}>
                <p className="eyebrow mb-1">{m}</p>
                {permissions.filter((p) => p.module === m).map((p) => (
                  <label key={p.key} className="flex items-center gap-2 py-0.5 text-xs">
                    <input type="checkbox" className="accent-[var(--gold)]" checked={d.permissions.includes(p.key)}
                      onChange={(e) => setD({ ...d, permissions: e.target.checked ? [...d.permissions, p.key] : d.permissions.filter((k) => k !== p.key) })} />
                    {p.description}
                  </label>
                ))}
              </div>
            ))}
          </div>
        </div>
      )}

      <div className="glass overflow-x-auto rounded-2xl border border-border">
        <table className="w-full min-w-[900px] text-left text-xs">
          <thead>
            <tr className="text-gold">
              <th className="sticky left-0 bg-card p-2">Permissão</th>
              {roles.map((r) => (
                <th key={r.id} className="p-2 text-center">
                  {r.name}<br /><span className="text-muted-foreground">nível {r.level}{r.is_system ? "" : " · personalizada"}</span>
                  {canManage && !r.is_system && <button type="button" className="ml-1 text-gold-bright underline" onClick={() => setD({ id: r.id, name: r.name, level: r.level, permissions: r.permissions })}>editar</button>}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {permissions.map((p) => (
              <tr key={p.key}>
                <td className="sticky left-0 bg-card p-2" title={p.key}><span className="text-muted-foreground">{p.module} ·</span> {p.description}</td>
                {roles.map((r) => <td key={r.id} className="text-center">{has(r, p.key) ? <span className="text-gold-bright">●</span> : <span className="text-muted-foreground/40">·</span>}</td>)}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}
Roles.layout = adminLayout;
