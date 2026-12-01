import { Link } from "@inertiajs/react";
import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { money, useAuth } from "@/lib/auth";

const CARDS: Record<string, { label: string; href?: string; money?: boolean }> = {
  orders_pending: { label: "Aguardando confirmação", href: "/admin/pedidos?status=pending" },
  orders_open: { label: "Pedidos em andamento", href: "/admin/pedidos" },
  orders_today: { label: "Pedidos hoje", href: "/admin/pedidos" },
  revenue_today: { label: "Faturamento hoje", money: true, href: "/admin/relatorios" },
  kitchen_queue: { label: "Fila de pedidos", href: "/admin/cozinha" },
  my_deliveries: { label: "Minhas entregas abertas", href: "/admin/entregas" },
  products: { label: "Produtos cadastrados", href: "/admin/produtos" },
  low_stock: { label: "Estoque baixo (≤ 3)", href: "/admin/produtos" },
  unread_messages: { label: "Mensagens não lidas", href: "/admin/mensagens" },
  security_events: { label: "Eventos de segurança hoje", href: "/admin/auditoria?result=denied" },
};

export default function Dashboard({ cards }: { cards: Record<string, number> }) {
  const user = useAuth();
  const keys = Object.keys(CARDS).filter((k) => k in cards);
  return (
    <>
      <PageTitle title={`Olá, ${user?.name?.split(" ")[0] ?? ""}`} />
      <p className="-mt-4 mb-6 text-sm text-muted-foreground">{user?.store?.name} · {user?.role}</p>
      {keys.length ? (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {keys.map((k) => {
            const c = CARDS[k]!;
            const body = (
              <div className="glass h-full rounded-2xl border border-border p-5 transition hover:border-gold/50">
                <p className="text-xs uppercase tracking-[0.15em] text-muted-foreground">{c.label}</p>
                <p className="mt-2 text-3xl text-gold-gradient">{c.money ? money(cards[k]) : cards[k]}</p>
              </div>
            );
            return c.href ? <Link key={k} href={c.href}>{body}</Link> : <div key={k}>{body}</div>;
          })}
        </div>
      ) : (
        <p className="text-muted-foreground">Seu perfil ainda não possui módulos liberados nesta loja.</p>
      )}
    </>
  );
}
Dashboard.layout = adminLayout;
