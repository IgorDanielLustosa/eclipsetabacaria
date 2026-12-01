import { Link, router, useForm, usePoll } from "@inertiajs/react";
import { ArrowLeft, Star } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { OrderDetails } from "@/components/shop/OrderDetails";
import type { OrderView } from "@/types";

export default function OrderShow({ order }: { order: OrderView }) {
  const finished = ["delivered", "picked_up", "cancelled"].includes(order.status);
  usePoll(30000, { only: ["order"] }, { autoStart: !finished });
  const review = useForm({ rating: 5, comment: "" });
  const canReview = ["delivered", "picked_up"].includes(order.status) && !order.review;

  return (
    <section className="px-5 pb-10 pt-32 sm:pt-40">
      <div className="mx-auto max-w-5xl">
        <Link href="/meus-pedidos" className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.2em] text-muted-foreground hover:text-gold-bright"><ArrowLeft className="h-4 w-4" /> Meus pedidos</Link>
        <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
          <h1 className="text-3xl text-gold-gradient">Pedido #{order.number}</h1>
          <span className="rounded-full border border-gold/40 px-4 py-1.5 text-sm text-gold-bright">{order.status_label}</span>
        </div>
        {order.cancellable && (
          <Button variant="ghost" className="mt-4 text-destructive" onClick={() => confirm("Cancelar este pedido?") && router.post(`/meus-pedidos/${order.public_id}/cancelar`, {}, { preserveScroll: true })}>
            Cancelar pedido
          </Button>
        )}
        <div className="mt-6"><OrderDetails order={order} /></div>
        {order.review && <p className="mt-6 text-sm text-muted-foreground">Sua avaliação: {"★".repeat(order.review.rating)} {order.review.comment}</p>}
        {canReview && (
          <form onSubmit={(e) => { e.preventDefault(); review.post(`/meus-pedidos/${order.public_id}/avaliar`, { preserveScroll: true }); }} className="glass mt-6 space-y-3 rounded-2xl border border-border p-5">
            <p className="eyebrow">Avalie seu pedido</p>
            <div className="flex gap-1" role="radiogroup" aria-label="Nota">
              {[1, 2, 3, 4, 5].map((n) => (
                <button key={n} type="button" role="radio" aria-checked={review.data.rating === n} aria-label={`${n} estrelas`} onClick={() => review.setData("rating", n)}>
                  <Star className={`h-6 w-6 ${n <= review.data.rating ? "fill-gold text-gold" : "text-muted-foreground"}`} />
                </button>
              ))}
            </div>
            <Textarea rows={3} maxLength={500} placeholder="Comentário (opcional)" value={review.data.comment} onChange={(e) => review.setData("comment", e.target.value)} />
            <Button type="submit" variant="gold" disabled={review.processing}>Enviar avaliação</Button>
          </form>
        )}
      </div>
    </section>
  );
}
