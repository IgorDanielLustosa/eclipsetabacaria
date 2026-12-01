import type { Activity } from "@/types";
import { Panel } from "./Panel";

const LABELS: Record<string, string> = {
  site_settings: "Informações",
  categories: "Categorias",
  products: "Produtos",
  delivery_zones: "Delivery",
  contact_messages: "Mensagens",
};
const ACTIONS: Record<string, string> = { INSERT: "Criou", UPDATE: "Editou", DELETE: "Excluiu" };

export function ActivityPanel({ data }: { data: Activity[] }) {
  return (
    <Panel title="Registro de atividades administrativas">
      <div className="overflow-x-auto">
        <table className="w-full min-w-[520px] text-left text-sm">
          <thead className="text-xs uppercase tracking-[0.15em] text-gold">
            <tr>
              <th className="py-2">Data</th>
              <th>Ação</th>
              <th>Área</th>
              <th>Usuário</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {data.map((a) => (
              <tr key={a.id}>
                <td className="py-2 text-muted-foreground">{new Date(a.created_at).toLocaleString("pt-BR")}</td>
                <td>{ACTIONS[a.action] ?? a.action}</td>
                <td>{LABELS[a.table_name] ?? a.table_name}</td>
                <td className="text-xs text-muted-foreground">{a.user?.name ?? "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {!data.length && <p className="py-4 text-sm text-muted-foreground">Nenhuma atividade registrada.</p>}
      </div>
    </Panel>
  );
}
