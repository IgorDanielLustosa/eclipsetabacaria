import { usePoll } from "@inertiajs/react";
import { MapPin, Phone } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { submit } from "@/components/admin/Panel";
import { dateTime, money } from "@/lib/auth";
import type { OrderView } from "@/types";

const NEXT: Record<string, { to: string; label: string }> = {
  courier_assigned: { to: "collected", label: "Pedido coletado" },
  collected: { to: "in_transit", label: "Saiu para entrega" },
  in_transit: { to: "delivered", label: "Confirmar entrega" },
};

export default function Deliveries({ active, history, manage }: { active: OrderView[]; history: OrderView[]; manage: boolean }) {
  usePoll(30000, { only: ["active"] });
  return (
    <>
      <PageTitle title={manage ? "Entregas da loja" : "Minhas entregas"} />
      <div className="grid gap-4 md:grid-cols-2">
        {active.map((o) => {
          const n = NEXT[o.status];
          const a = o.address;
          const maps = a ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${a.street}, ${a.number}, ${a.neighborhood ?? ""}, Cidade Ocidental - GO`)}` : null;
          return (
            <div key={o.public_id} className="glass rounded-2xl border border-border p-5 text-sm">
              <div className="flex items-center justify-between"><p className="text-lg text-gold-bright">#{o.number}</p><span className="text-xs text-muted-foreground">{o.status_label}</span></div>
              {typeof o.courier === "string" && <p className="text-xs text-muted-foreground">Entregador: {o.courier}</p>}
              {a && (
                <p className="mt-3 flex gap-2"><MapPin className="h-4 w-4 shrink-0 text-gold" />
                  <span>{a.street}, {a.number}{a.complement ? ` — ${a.complement}` : ""}<br /><span className="text-muted-foreground">{a.neighborhood}{a.reference ? ` · Ref.: ${a.reference}` : ""}</span></span></p>
              )}
              {o.customer && <p className="mt-2 flex gap-2"><Phone className="h-4 w-4 text-gold" />{o.customer.name}{o.customer.phone && <a className="text-gold-bright" href={`tel:${o.customer.phone.replace(/\D/g, "")}`}>{o.customer.phone}</a>}</p>}
              <p className="mt-2 text-muted-foreground">Cobrar: {money(o.total)} · {o.payment_method}{o.change_for ? ` · troco p/ ${money(o.change_for)}` : ""}</p>
              <p className="mt-1 text-xs text-gold">Confira documento com foto: entrega somente para maiores de 18 anos.</p>
              <div className="mt-4 flex flex-wrap gap-2">
                {n && <Button size="sm" variant="gold" onClick={() => submit("post", `/admin/entregas/${o.public_id}`, { status: n.to })}>{n.label}</Button>}
                {maps && <Button asChild size="sm" variant="goldOutline"><a href={maps} target="_blank" rel="noopener noreferrer">Navegar</a></Button>}
                <Button size="sm" variant="ghost" onClick={() => {
                  const t = prompt("Descreva a ocorrência:");
                  if (t?.trim()) submit("post", `/admin/entregas/${o.public_id}/ocorrencia`, { occurrence: t.trim() });
                }}>Registrar ocorrência</Button>
              </div>
            </div>
          );
        })}
      </div>
      {!active.length && <p className="text-muted-foreground">Nenhuma entrega em aberto.</p>}
      <h2 className="mb-3 mt-10 text-lg text-gold-gradient">Entregas concluídas</h2>
      <ul className="glass divide-y divide-border rounded-2xl border border-border text-sm">
        {history.map((o) => <li key={o.public_id} className="flex justify-between p-3"><span>#{o.number} · {o.address?.neighborhood}</span><span className="text-muted-foreground">{dateTime(o.created_at)}</span></li>)}
        {!history.length && <li className="p-3 text-muted-foreground">Nenhuma entrega concluída.</li>}
      </ul>
    </>
  );
}
Deliveries.layout = adminLayout;
