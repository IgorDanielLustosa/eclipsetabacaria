import { Link, router } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { Plus } from "lucide-react";
import { adminLayout, PageTitle, Pagination } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { dateTime, money, useCan } from "@/lib/auth";
import type { Paginated } from "@/types";

type Row = { public_id: string; number: number; customer: string | null; status: string; status_label: string; fulfillment: string; total: number; created_at: string };

export default function Orders({ orders, filters, statuses }: { orders: Paginated<Row>; filters: { status: string | null; q: string }; statuses: Record<string, string> }) {
  const can = useCan();
  const [q, setQ] = useState(filters.q);
  const [status, setStatus] = useState(filters.status ?? "");
  function search(e: FormEvent) {
    e.preventDefault();
    router.get("/admin/pedidos", { q: q || undefined, status: status || undefined }, { preserveState: true });
  }
  return (
    <>
      <PageTitle title="Pedidos">
        {can("orders.create") && <Button asChild variant="gold" size="sm"><Link href="/admin/pedidos/novo"><Plus /> Pedido manual</Link></Button>}
      </PageTitle>
      <form onSubmit={search} className="mb-4 flex flex-wrap gap-2">
        <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Nº do pedido ou cliente" className="max-w-xs" maxLength={60} aria-label="Buscar" />
        <select value={status} onChange={(e) => setStatus(e.target.value)} aria-label="Status" className="rounded-md border border-input bg-card px-3 text-sm">
          <option value="">Todos os status</option>
          {Object.entries(statuses).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
        </select>
        <Button type="submit" variant="goldOutline" size="sm" className="h-9">Filtrar</Button>
      </form>
      <div className="glass overflow-x-auto rounded-2xl border border-border">
        <table className="w-full min-w-[680px] text-left text-sm">
          <thead className="text-xs uppercase tracking-[0.12em] text-gold">
            <tr><th className="p-3">Pedido</th><th>Cliente</th><th>Modalidade</th><th>Status</th><th>Total</th><th>Data</th></tr>
          </thead>
          <tbody className="divide-y divide-border">
            {orders.data.map((o) => (
              <tr key={o.public_id} className="cursor-pointer hover:bg-card" onClick={() => router.visit(`/admin/pedidos/${o.public_id}`)}>
                <td className="p-3"><Link href={`/admin/pedidos/${o.public_id}`} className="text-gold-bright">#{o.number}</Link></td>
                <td>{o.customer}</td><td>{o.fulfillment}</td><td>{o.status_label}</td><td>{money(o.total)}</td>
                <td className="text-muted-foreground">{dateTime(o.created_at)}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {!orders.data.length && <p className="p-6 text-sm text-muted-foreground">Nenhum pedido encontrado.</p>}
      </div>
      <Pagination links={orders.links} />
    </>
  );
}
Orders.layout = adminLayout;
