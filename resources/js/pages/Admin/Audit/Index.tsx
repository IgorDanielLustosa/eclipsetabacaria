import { Link, router } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { ShieldCheck } from "lucide-react";
import { adminLayout, PageTitle, Pagination } from "@/layouts/AdminLayout";
import { submit } from "@/components/admin/Panel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { dateTime } from "@/lib/auth";
import { cn } from "@/lib/utils";
import type { Paginated } from "@/types";

type Log = { id: number; created_at: string; user: string; role: string | null; store: string | null; action: string; module: string; entity: string; result: string; critical: boolean; ip: string | null };
type Filters = { user: string | null; role: string | null; store_id: number | null; module: string | null; action: string | null; result: string | null; from: string | null; to: string | null; ip: string | null; entity: string | null; critical: boolean };
type Stats = { total: number; last_24h: number; failed_logins_24h: number; denied_24h: number; critical_24h: number; permission_changes: number;
  finance_changes: number; active_users_24h: number; suspicious: { id: number; ip: string | null; created_at: string; description: string | null }[] };

export default function AuditIndex({ logs, stats, filters, modules, stores, abilities }: { logs: Paginated<Log>; stats: Stats; filters: Filters; modules: string[];
  stores: { id: number; name: string }[]; abilities: { export: boolean; verify: boolean } }) {
  const [f, setF] = useState<Record<string, string>>(() => Object.fromEntries(Object.entries(filters).map(([k, v]) => [k, v === null || v === false ? "" : String(v === true ? 1 : v)])));
  const clean = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ""));
  const apply = (e?: FormEvent) => { e?.preventDefault(); router.get("/admin/auditoria", clean(), { preserveState: true }); };
  const exportUrl = (format: string) => `/admin/auditoria/exportar?${new URLSearchParams({ ...clean(), format }).toString()}`;
  const input = (k: string, label: string, type = "text") => (
    <label className="text-xs text-muted-foreground">{label}<Input type={type} value={f[k] ?? ""} onChange={(e) => setF({ ...f, [k]: e.target.value })} className="mt-1 h-8" /></label>
  );

  return (
    <>
      <PageTitle title="Auditoria e histórico de atividades">
        <div className="flex flex-wrap gap-2">
          {abilities.verify && <Button size="sm" variant="goldOutline" onClick={() => submit("post", "/admin/auditoria/verificar")}><ShieldCheck /> Verificar integridade</Button>}
          {abilities.export && ["csv", "xls"].map((x) => <Button key={x} asChild size="sm" variant="goldOutline"><a href={exportUrl(x)}>{x === "csv" ? "CSV" : "Excel"}</a></Button>)}
          {abilities.export && <Button asChild size="sm" variant="goldOutline"><a href={exportUrl("print")} target="_blank" rel="noopener">PDF / imprimir</a></Button>}
        </div>
      </PageTitle>

      <div className="mb-6 grid gap-3 sm:grid-cols-4 xl:grid-cols-8">
        {([["Total de registros", stats.total], ["Últimas 24 h", stats.last_24h], ["Usuários ativos 24 h", stats.active_users_24h],
          ["Logins falhos 24 h", stats.failed_logins_24h], ["Acessos negados 24 h", stats.denied_24h], ["Ações críticas 24 h", stats.critical_24h],
          ["Alterações de permissões", stats.permission_changes], ["Alterações financeiras", stats.finance_changes]] as const).map(([l, v]) => (
          <div key={l} className="glass rounded-2xl border border-border p-3"><p className="text-[0.65rem] uppercase tracking-wide text-muted-foreground">{l}</p><p className="mt-1 text-xl text-gold-bright">{v}</p></div>
        ))}
      </div>
      {stats.suspicious.length > 0 && (
        <div className="mb-6 rounded-2xl border border-destructive/50 bg-destructive/10 p-4 text-sm">
          <p className="mb-1 text-destructive">Atividades suspeitas detectadas</p>
          {stats.suspicious.map((s) => <p key={s.id} className="text-xs">#{s.id} · {dateTime(s.created_at)} · IP {s.ip} · {s.description}</p>)}
        </div>
      )}

      <form onSubmit={apply} className="glass mb-4 grid gap-2 rounded-2xl border border-border p-4 sm:grid-cols-3 lg:grid-cols-6">
        {input("user", "Usuário (nome, e-mail ou ID)")}
        {input("role", "Perfil")}
        {stores.length > 0 && (
          <label className="text-xs text-muted-foreground">Loja
            <select value={f.store_id ?? ""} onChange={(e) => setF({ ...f, store_id: e.target.value })} className="mt-1 h-8 w-full rounded-md border border-input bg-card px-2 text-sm">
              <option value="">Todas</option>{stores.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </select></label>
        )}
        <label className="text-xs text-muted-foreground">Módulo
          <select value={f.module ?? ""} onChange={(e) => setF({ ...f, module: e.target.value })} className="mt-1 h-8 w-full rounded-md border border-input bg-card px-2 text-sm">
            <option value="">Todos</option>{modules.map((m) => <option key={m} value={m}>{m}</option>)}
          </select></label>
        {input("action", "Ação")}
        <label className="text-xs text-muted-foreground">Resultado
          <select value={f.result ?? ""} onChange={(e) => setF({ ...f, result: e.target.value })} className="mt-1 h-8 w-full rounded-md border border-input bg-card px-2 text-sm">
            <option value="">Todos</option><option value="success">Sucesso</option><option value="failure">Falha</option><option value="denied">Negado</option>
          </select></label>
        {input("from", "Data inicial", "date")}
        {input("to", "Data final", "date")}
        {input("ip", "IP")}
        {input("entity", "ID do registro/entidade")}
        <label className="flex items-end gap-2 pb-1 text-xs text-muted-foreground">
          <input type="checkbox" className="accent-[var(--gold)]" checked={f.critical === "1"} onChange={(e) => setF({ ...f, critical: e.target.checked ? "1" : "" })} /> Só críticas
        </label>
        <div className="flex items-end gap-2">
          <Button type="submit" size="sm" variant="gold">Filtrar</Button>
          <Button type="button" size="sm" variant="ghost" onClick={() => router.get("/admin/auditoria")}>Limpar</Button>
        </div>
      </form>

      <div className="glass overflow-x-auto rounded-2xl border border-border">
        <table className="w-full min-w-[980px] text-left text-xs">
          <thead className="uppercase tracking-[0.1em] text-gold">
            <tr><th className="p-2">Data/hora</th><th>Usuário</th><th>Perfil</th><th>Loja</th><th>Ação</th><th>Módulo</th><th>Entidade</th><th>Resultado</th><th>IP</th><th /></tr>
          </thead>
          <tbody className="divide-y divide-border">
            {logs.data.map((l) => (
              <tr key={l.id} className={cn(l.critical && "bg-gold/5")}>
                <td className="p-2 whitespace-nowrap">{dateTime(l.created_at)}</td>
                <td className="max-w-[180px] truncate" title={l.user}>{l.user}</td>
                <td className="max-w-[140px] truncate" title={l.role ?? ""}>{l.role ?? "—"}</td>
                <td>{l.store ?? "—"}</td>
                <td className="font-mono">{l.action}{l.critical && <span className="ml-1 text-gold">★</span>}</td>
                <td>{l.module}</td>
                <td className="max-w-[160px] truncate font-mono" title={l.entity}>{l.entity || "—"}</td>
                <td className={cn(l.result === "success" ? "text-foreground" : "text-destructive")}>{{ success: "sucesso", failure: "falha", denied: "negado" }[l.result] ?? l.result}</td>
                <td className="font-mono">{l.ip ?? "—"}</td>
                <td className="pr-2"><Link href={`/admin/auditoria/${l.id}`} className="text-gold-bright underline">detalhes</Link></td>
              </tr>
            ))}
          </tbody>
        </table>
        {!logs.data.length && <p className="p-6 text-sm text-muted-foreground">Nenhum registro encontrado.</p>}
      </div>
      <Pagination links={logs.links} />
    </>
  );
}
AuditIndex.layout = adminLayout;
