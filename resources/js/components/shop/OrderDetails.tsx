import { dateTime, money } from "@/lib/auth";
import type { OrderView } from "@/types";

/** Itens, valores, endereço e histórico de um pedido (reutilizado por cliente e equipe). */
export function OrderDetails({ order }: { order: OrderView }) {
  return (
    <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
      <div className="glass rounded-2xl border border-border p-5">
        <h2 className="eyebrow mb-4">Itens</h2>
        <ul className="divide-y divide-border text-sm">
          {order.items.map((i, k) => (
            <li key={k} className="flex justify-between gap-4 py-3">
              <div>
                <p className="text-foreground">{i.quantity}× {i.name}{i.variation ? ` — ${i.variation}` : ""}</p>
                {i.addons.length > 0 && <p className="text-xs text-muted-foreground">+ {i.addons.join(", ")}</p>}
                {i.notes && <p className="text-xs italic text-muted-foreground">Obs.: {i.notes}</p>}
              </div>
              {i.line_total !== undefined && <span className="shrink-0">{money(i.line_total)}</span>}
            </li>
          ))}
        </ul>
        {order.total !== undefined && (
          <dl className="mt-4 space-y-1 border-t border-border pt-4 text-sm">
            {order.subtotal !== undefined && <div className="flex justify-between"><dt className="text-muted-foreground">Subtotal</dt><dd>{money(order.subtotal)}</dd></div>}
            {!!order.discount && <div className="flex justify-between"><dt className="text-muted-foreground">Desconto {order.coupon_code && `(${order.coupon_code})`}</dt><dd>− {money(order.discount)}</dd></div>}
            {order.delivery_fee !== undefined && order.fulfillment === "delivery" && (
              <div className="flex justify-between"><dt className="text-muted-foreground">Taxa de entrega</dt><dd>{money(order.delivery_fee)}</dd></div>
            )}
            <div className="flex justify-between text-base text-gold-bright"><dt>Total</dt><dd>{money(order.total)}</dd></div>
            {order.payment_method && <p className="pt-2 text-xs text-muted-foreground">Pagamento: {order.payment_method}{order.change_for ? ` · troco para ${money(order.change_for)}` : ""}{order.payment_status ? ` · ${{ pending: "pendente", paid: "pago", refunded: "reembolsado" }[order.payment_status] ?? order.payment_status}` : ""}</p>}
          </dl>
        )}
        {order.notes && <p className="mt-4 rounded-xl border border-border p-3 text-sm">Observações: {order.notes}</p>}
      </div>
      <div className="space-y-6">
        <div className="glass rounded-2xl border border-border p-5 text-sm">
          <h2 className="eyebrow mb-3">{order.fulfillment_label}</h2>
          {order.fulfillment === "delivery" && order.address ? (
            <address className="not-italic leading-relaxed">
              {order.address.street}, {order.address.number}{order.address.complement ? ` — ${order.address.complement}` : ""}<br />
              {order.address.neighborhood}{order.address.zip ? ` · CEP ${order.address.zip}` : ""}
              {order.address.reference && <><br /><span className="text-muted-foreground">Ref.: {order.address.reference}</span></>}
            </address>
          ) : order.store ? (
            <p className="leading-relaxed">Retirar em: {order.store.address ?? "endereço da loja"}<br />
              <span className="text-muted-foreground">{order.store.opening_hours} · preparo ~{order.store.prep_time_minutes} min</span></p>
          ) : null}
          {order.customer && <p className="mt-3 text-muted-foreground">Cliente: {order.customer.name}{order.customer.phone ? ` · ${order.customer.phone}` : ""}{order.customer.email ? ` · ${order.customer.email}` : ""}</p>}
        </div>
        {order.history && (
          <div className="glass rounded-2xl border border-border p-5 text-sm">
            <h2 className="eyebrow mb-3">Histórico</h2>
            <ol className="space-y-2">
              {order.history.map((h, k) => (
                <li key={k}><span className="text-foreground">{h.to}</span> <span className="text-xs text-muted-foreground">· {dateTime(h.at)}</span>
                  {h.note && <span className="block text-xs text-muted-foreground">{h.note}</span>}</li>
              ))}
            </ol>
            {order.cancel_reason && <p className="mt-3 text-xs text-destructive">Motivo do cancelamento: {order.cancel_reason}</p>}
          </div>
        )}
      </div>
    </div>
  );
}
