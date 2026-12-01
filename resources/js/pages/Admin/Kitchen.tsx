import { usePoll } from "@inertiajs/react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { submit } from "@/components/admin/Panel";
import { dateTime } from "@/lib/auth";
import type { OrderView } from "@/types";

/** Fila de produção (sem valores nem dados pessoais). Atualiza a cada 20 s. */
export default function Kitchen({ orders }: { orders: OrderView[] }) {
  usePoll(20000, { only: ["orders"] });
  return (
    <>
      <PageTitle title="Produtos — fila de pedidos" />
      {orders.length ? (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {orders.map((o) => (
            <div key={o.public_id} className="glass rounded-2xl border border-border p-5">
              <div className="flex items-center justify-between">
                <p className="text-lg text-gold-bright">#{o.number}</p>
                <span className="text-xs text-muted-foreground">{o.status_label} · {o.fulfillment_label}</span>
              </div>
              <p className="text-xs text-muted-foreground">{dateTime(o.created_at)}</p>
              <ul className="mt-3 space-y-1 text-sm">
                {o.items.map((i, k) => (
                  <li key={k}>{i.quantity}× {i.name}{i.variation ? ` — ${i.variation}` : ""}
                    {i.addons.length > 0 && <span className="block text-xs text-muted-foreground">+ {i.addons.join(", ")}</span>}
                    {i.notes && <span className="block text-xs italic text-gold">Obs.: {i.notes}</span>}</li>
                ))}
              </ul>
              {o.notes && <p className="mt-3 rounded-lg border border-gold/30 p-2 text-xs">{o.notes}</p>}
              <div className="mt-4">
                {o.status === "confirmed" && <Button size="sm" variant="gold" onClick={() => submit("post", `/admin/cozinha/${o.public_id}`, { status: "preparing" })}>Iniciar preparo</Button>}
                {o.status === "preparing" && (
                  <Button size="sm" variant="gold" onClick={() => submit("post", `/admin/cozinha/${o.public_id}`, { status: o.fulfillment === "pickup" ? "ready_for_pickup" : "awaiting_courier" })}>
                    Marcar como pronto
                  </Button>
                )}
              </div>
            </div>
          ))}
        </div>
      ) : <p className="text-muted-foreground">Nenhum pedido na fila.</p>}
    </>
  );
}
Kitchen.layout = adminLayout;
