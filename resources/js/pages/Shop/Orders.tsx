import { Link } from "@inertiajs/react";
import { PageHero } from "@/components/site/PageHero";
import { Button } from "@/components/ui/button";
import { Pagination } from "@/layouts/AdminLayout";
import { dateTime, money } from "@/lib/auth";
import type { Paginated } from "@/types";

type Row = { public_id: string; number: number; status: string; status_label: string; total: number; fulfillment: string; created_at: string };

export default function Orders({ orders }: { orders: Paginated<Row> }) {
  return (
    <>
      <PageHero eyebrow="Histórico" title="Meus pedidos" />
      <section className="px-5">
        <div className="mx-auto max-w-4xl">
          {orders.data.length ? (
            <ul className="glass divide-y divide-border rounded-2xl border border-border">
              {orders.data.map((o) => (
                <li key={o.public_id}>
                  <Link href={`/meus-pedidos/${o.public_id}`} className="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-card">
                    <span><span className="text-gold-bright">#{o.number}</span> <span className="text-xs text-muted-foreground">· {dateTime(o.created_at)} · {o.fulfillment}</span></span>
                    <span className="text-sm">{o.status_label} · {money(o.total)}</span>
                  </Link>
                </li>
              ))}
            </ul>
          ) : (
            <div className="text-center text-muted-foreground">Você ainda não fez pedidos.<div className="mt-6"><Button asChild variant="gold"><Link href="/catalogo">Ver catálogo</Link></Button></div></div>
          )}
          <Pagination links={orders.links} />
        </div>
      </section>
    </>
  );
}
