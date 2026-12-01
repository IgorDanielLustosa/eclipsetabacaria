import { Link } from "@inertiajs/react";
import { useState } from "react";
import { ArrowLeft } from "lucide-react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { OrderDetails } from "@/components/shop/OrderDetails";
import { submit } from "@/components/admin/Panel";
import type { OrderView } from "@/types";

/** Próximos status oferecidos na interface; o servidor revalida transição, modalidade e permissão. */
const NEXT: Record<string, { to: string; label: string; mode?: "delivery" | "pickup" }[]> = {
  pending: [{ to: "confirmed", label: "Confirmar pedido" }],
  confirmed: [{ to: "preparing", label: "Iniciar preparo" }],
  preparing: [{ to: "ready_for_pickup", label: "Pronto para retirada", mode: "pickup" }, { to: "awaiting_courier", label: "Aguardar entregador", mode: "delivery" }],
  ready_for_pickup: [{ to: "picked_up", label: "Retirado pelo cliente" }],
  courier_assigned: [{ to: "awaiting_courier", label: "Remover entregador" }],
};

type Abilities = { update: boolean; cancel: boolean; assign: boolean; pay: boolean; refund: boolean };

export default function OrderShow({ order, couriers, abilities }: { order: OrderView; couriers: { id: number; name: string }[]; abilities: Abilities }) {
  const [reason, setReason] = useState("");
  const [courier, setCourier] = useState("");
  const base = `/admin/pedidos/${order.public_id}`;
  const next = (NEXT[order.status] ?? []).filter((n) => !n.mode || n.mode === order.fulfillment);
  const finished = ["delivered", "picked_up", "cancelled"].includes(order.status);

  return (
    <>
      <Link href="/admin/pedidos" className="mb-3 inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-gold-bright"><ArrowLeft className="h-3 w-3" /> Pedidos</Link>
      <PageTitle title={`Pedido #${order.number}`}>
        <span className="rounded-full border border-gold/40 px-3 py-1 text-xs text-gold-bright">{order.status_label}</span>
      </PageTitle>

      {!finished && (
        <div className="glass mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-border p-4">
          {abilities.update && next.map((n) => (
            <Button key={n.to} variant="gold" size="sm" onClick={() => submit("post", `${base}/status`, { status: n.to })}>{n.label}</Button>
          ))}
          {abilities.assign && ["awaiting_courier", "courier_assigned"].includes(order.status) && (
            <div className="flex gap-2">
              <select aria-label="Entregador" value={courier} onChange={(e) => setCourier(e.target.value)} className="rounded-md border border-input bg-card px-3 text-sm">
                <option value="">Selecione o entregador</option>
                {couriers.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
              <Button size="sm" variant="goldOutline" disabled={!courier} onClick={() => submit("post", `${base}/entregador`, { courier_id: Number(courier) })}>Atribuir</Button>
            </div>
          )}
          {abilities.cancel && order.cancellable && (
            <div className="flex gap-2">
              <Input placeholder="Motivo do cancelamento" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} className="w-64" />
              <Button size="sm" variant="ghost" className="text-destructive" disabled={!reason.trim()}
                onClick={() => confirm("Cancelar este pedido?") && submit("post", `${base}/cancelar`, { reason })}>Cancelar pedido</Button>
            </div>
          )}
        </div>
      )}
      <div className="mb-6 flex flex-wrap gap-2">
        {abilities.pay && order.payment_status === "pending" && order.status !== "cancelled" && (
          <Button size="sm" variant="goldOutline" onClick={() => submit("post", `${base}/pagamento`)}>Registrar pagamento recebido</Button>
        )}
        {abilities.refund && order.payment_status === "paid" && (
          <Button size="sm" variant="ghost" onClick={() => {
            const r = prompt("Motivo do reembolso:");
            if (r?.trim()) submit("post", `${base}/reembolso`, { reason: r.trim() });
          }}>Registrar reembolso</Button>
        )}
        {order.courier && typeof order.courier === "object" && <span className="text-sm text-muted-foreground">Entregador: {order.courier.name}</span>}
      </div>
      <OrderDetails order={order} />
      {order.review && <p className="mt-6 text-sm text-muted-foreground">Avaliação do cliente: {"★".repeat(order.review.rating)} {order.review.comment}</p>}
    </>
  );
}
OrderShow.layout = adminLayout;
