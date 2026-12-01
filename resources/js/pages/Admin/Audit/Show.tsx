import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { dateTime } from "@/lib/auth";
import { cn } from "@/lib/utils";

type Values = Record<string, unknown> | null;
type Log = {
  id: number; created_at: string; user_id: number | null; user_name: string | null; user_role: string | null; store: string | null; on_behalf_of: string | null;
  action: string; module: string; entity_type: string | null; entity_id: string | null; description: string | null; old_values: Values; new_values: Values;
  result: string; critical: boolean; reason: string | null; ip: string | null; user_agent: string | null; metadata: Values; prev_hash: string | null; hash: string;
};

const show = (v: unknown) => (v === null || v === undefined ? "—" : typeof v === "object" ? JSON.stringify(v) : String(v));

export default function AuditShow({ log }: { log: Log }) {
  const keys = [...new Set([...Object.keys(log.old_values ?? {}), ...Object.keys(log.new_values ?? {})])];
  const rows: [string, string | null][] = [
    ["Data/hora", dateTime(log.created_at)], ["Responsável", log.user_name ?? "Sistema / visitante"], ["ID do usuário", log.user_id ? String(log.user_id) : null],
    ["Perfil no momento", log.user_role], ["Em nome de", log.on_behalf_of], ["Loja", log.store], ["Ação", log.action], ["Módulo", log.module],
    ["Entidade", log.entity_type ? `${log.entity_type} ${log.entity_id ?? ""}` : null], ["Descrição", log.description],
    ["Resultado", log.result], ["Crítica", log.critical ? "sim" : "não"], ["Motivo", log.reason], ["IP", log.ip], ["User-Agent", log.user_agent],
  ];
  return (
    <>
      <Link href="/admin/auditoria" className="mb-3 inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-gold-bright"><ArrowLeft className="h-3 w-3" /> Auditoria</Link>
      <PageTitle title={`Registro de auditoria #${log.id}`} />
      <div className="grid gap-6 lg:grid-cols-2">
        <dl className="glass rounded-2xl border border-border p-5 text-sm">
          {rows.filter(([, v]) => v).map(([k, v]) => <div key={k} className="grid grid-cols-[150px_1fr] gap-2 py-1"><dt className="text-muted-foreground">{k}</dt><dd className="break-all">{v}</dd></div>)}
        </dl>
        <div className="glass rounded-2xl border border-border p-5">
          <h2 className="eyebrow mb-3">Valores anteriores × posteriores</h2>
          {keys.length ? (
            <table className="w-full text-left text-xs">
              <thead className="text-gold"><tr><th className="py-1">Campo</th><th>Antes</th><th>Depois</th></tr></thead>
              <tbody className="divide-y divide-border">
                {keys.map((k) => {
                  const a = show(log.old_values?.[k]); const b = show(log.new_values?.[k]);
                  return (
                    <tr key={k}>
                      <td className="py-1.5 font-mono">{k}</td>
                      <td className={cn("break-all", a !== b && "text-destructive line-through decoration-destructive/50")}>{a}</td>
                      <td className={cn("break-all", a !== b && "text-gold-bright")}>{b}</td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          ) : <p className="text-sm text-muted-foreground">Sem alteração de valores.</p>}
          {log.metadata && <pre className="mt-4 overflow-x-auto rounded-lg bg-card p-3 text-xs">{JSON.stringify(log.metadata, null, 2)}</pre>}
        </div>
      </div>
      <p className="mt-6 break-all font-mono text-[0.65rem] text-muted-foreground">hash {log.hash}<br />anterior {log.prev_hash ?? "—"}</p>
    </>
  );
}
AuditShow.layout = adminLayout;
