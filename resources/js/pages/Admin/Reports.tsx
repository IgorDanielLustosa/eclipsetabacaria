import { router } from "@inertiajs/react";
import { useState } from "react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { money } from "@/lib/auth";

type Props = {
  period: { from: string; to: string };
  byStatus: Record<string, number>;
  summary: { orders: number; revenue: number; discounts: number; delivery_fees: number; average_ticket: number; cancelled: number } | null;
  daily: { day: string; orders: number; revenue?: number }[];
  topProducts: { product_name: string; quantity: number; revenue?: number }[];
  canExport: boolean;
};

export default function Reports({ period, byStatus, summary, daily, topProducts, canExport }: Props) {
  const [from, setFrom] = useState(period.from);
  const [to, setTo] = useState(period.to);
  const max = Math.max(1, ...daily.map((d) => d.orders));
  return (
    <>
      <PageTitle title="Relatórios">
        {canExport && <Button asChild variant="goldOutline" size="sm"><a href={`/admin/relatorios/exportar?from=${from}&to=${to}`}>Exportar CSV</a></Button>}
      </PageTitle>
      <div className="mb-6 flex flex-wrap items-end gap-2">
        <label className="text-xs text-muted-foreground">De<Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="mt-1" /></label>
        <label className="text-xs text-muted-foreground">Até<Input type="date" value={to} onChange={(e) => setTo(e.target.value)} className="mt-1" /></label>
        <Button variant="gold" size="sm" className="h-9" onClick={() => router.get("/admin/relatorios", { from, to })}>Aplicar</Button>
      </div>
      {summary && (
        <div className="mb-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
          {[["Pedidos", summary.orders], ["Faturamento", money(summary.revenue)], ["Ticket médio", money(summary.average_ticket)],
            ["Descontos", money(summary.discounts)], ["Taxas de entrega", money(summary.delivery_fees)], ["Cancelados", summary.cancelled]].map(([l, v]) => (
            <div key={l as string} className="glass rounded-2xl border border-border p-4"><p className="text-xs text-muted-foreground">{l}</p><p className="mt-1 text-xl text-gold-bright">{v}</p></div>
          ))}
        </div>
      )}
      <div className="grid gap-6 lg:grid-cols-2">
        <div className="glass rounded-2xl border border-border p-5">
          <h2 className="eyebrow mb-4">Pedidos por dia</h2>
          <ul className="space-y-1 text-xs">
            {daily.map((d) => (
              <li key={d.day} className="grid grid-cols-[80px_1fr_auto] items-center gap-2">
                <span className="text-muted-foreground">{new Date(`${d.day}T12:00:00`).toLocaleDateString("pt-BR")}</span>
                <span className="h-3 rounded bg-gold/60" style={{ width: `${(d.orders / max) * 100}%` }} />
                <span>{d.orders}{d.revenue !== undefined ? ` · ${money(d.revenue)}` : ""}</span>
              </li>
            ))}
            {!daily.length && <li className="text-muted-foreground">Sem pedidos no período.</li>}
          </ul>
        </div>
        <div className="space-y-6">
          <div className="glass rounded-2xl border border-border p-5">
            <h2 className="eyebrow mb-3">Por status</h2>
            <ul className="text-sm">{Object.entries(byStatus).map(([k, v]) => <li key={k} className="flex justify-between py-0.5"><span>{k}</span><span>{v}</span></li>)}</ul>
          </div>
          <div className="glass rounded-2xl border border-border p-5">
            <h2 className="eyebrow mb-3">Produtos mais vendidos</h2>
            <ol className="text-sm">{topProducts.map((p) => <li key={p.product_name} className="flex justify-between py-0.5"><span>{p.product_name}</span><span>{p.quantity}{p.revenue !== undefined ? ` · ${money(p.revenue)}` : ""}</span></li>)}</ol>
          </div>
        </div>
      </div>
    </>
  );
}
Reports.layout = adminLayout;
