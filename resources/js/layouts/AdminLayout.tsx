import { Head, Link, router, usePage } from "@inertiajs/react";
import { useEffect, useState, type FormEvent, type ReactNode } from "react";
import { toast } from "sonner";
import {
  BarChart3, ClipboardList, ListOrdered, FileSearch, Home, KeyRound, LogOut, Mail, Map, Menu, Package, Settings, ShieldCheck,
  Store as StoreIcon, Tag, Truck, User, Users, X,
} from "lucide-react";
import { Logo } from "@/components/site/Logo";
import { Toaster } from "@/components/ui/sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { useAuth, useCan } from "@/lib/auth";
import { cn } from "@/lib/utils";
import type { SharedProps } from "@/types";

const NAV = [
  { href: "/admin", label: "Visão geral", icon: Home, perms: [] as string[] },
  { href: "/admin/pedidos", label: "Pedidos", icon: ClipboardList, perms: ["orders.view"] },
  { href: "/admin/cozinha", label: "Fila de pedidos", icon: ListOrdered, perms: ["kitchen.view"] },
  { href: "/admin/entregas", label: "Entregas", icon: Truck, perms: ["deliveries.view"] },
  { href: "/admin/produtos", label: "Produtos", icon: Package, perms: ["products.view"] },
  { href: "/admin/cupons", label: "Cupons", icon: Tag, perms: ["coupons.view"] },
  { href: "/admin/regioes", label: "Regiões de entrega", icon: Map, perms: ["deliveries.manage", "settings.view"] },
  { href: "/admin/relatorios", label: "Relatórios", icon: BarChart3, perms: ["reports.view"] },
  { href: "/admin/mensagens", label: "Mensagens", icon: Mail, perms: ["messages.view"] },
  { href: "/admin/usuarios", label: "Usuários", icon: Users, perms: ["users.view", "customers.view"] },
  { href: "/admin/funcoes", label: "Funções e permissões", icon: KeyRound, perms: ["roles.view"] },
  { href: "/admin/lojas", label: "Lojas", icon: StoreIcon, perms: ["stores.view"], superOnly: true },
  { href: "/admin/auditoria", label: "Auditoria", icon: FileSearch, perms: ["audit.view"] },
  { href: "/admin/configuracoes", label: "Configurações", icon: Settings, perms: ["settings.view"] },
];

function ReauthDialog() {
  const [retry, setRetry] = useState<((p: string) => void) | null>(null);
  const [password, setPassword] = useState("");
  useEffect(() => {
    const on = (e: Event) => {
      setPassword("");
      setRetry(() => (e as CustomEvent<(p: string) => void>).detail);
    };
    window.addEventListener("eclipse:reauth", on);
    return () => window.removeEventListener("eclipse:reauth", on);
  }, []);
  function confirm(e: FormEvent) {
    e.preventDefault();
    const fn = retry;
    setRetry(null);
    fn?.(password);
    setPassword("");
  }
  return (
    <Dialog open={!!retry} onOpenChange={(o) => !o && setRetry(null)}>
      <DialogContent className="sm:max-w-sm">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2 text-gold-gradient"><ShieldCheck className="h-5 w-5 text-gold" /> Confirme sua senha</DialogTitle>
          <DialogDescription>Operação crítica: confirme sua senha para continuar.</DialogDescription>
        </DialogHeader>
        <form onSubmit={confirm} className="space-y-4">
          <Input type="password" autoFocus autoComplete="current-password" value={password} maxLength={128}
            onChange={(e) => setPassword(e.target.value)} aria-label="Senha" />
          <Button type="submit" variant="gold" className="w-full" disabled={!password}>Confirmar</Button>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export function AdminLayout({ children }: { children: ReactNode }) {
  const { props, url } = usePage<SharedProps>();
  const user = useAuth();
  const can = useCan();
  const [open, setOpen] = useState(false);
  const path = url.split("?")[0];

  useEffect(() => {
    if (props.flash?.success) toast.success(props.flash.success);
    if (props.flash?.error) toast.error(props.flash.error);
  }, [props.flash]);
  useEffect(() => setOpen(false), [path]);

  const items = NAV.filter((n) => (!n.superOnly || user?.is_super_admin) && (n.perms.length === 0 || can(...n.perms)));

  const nav = (
    <nav aria-label="Painel" className="space-y-1">
      {items.map((n) => {
        const active = n.href === "/admin" ? path === "/admin" : path.startsWith(n.href);
        return (
          <Link key={n.href} href={n.href} aria-current={active ? "page" : undefined}
            className={cn("flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition",
              active ? "bg-gold/15 text-gold-bright" : "text-muted-foreground hover:bg-card hover:text-foreground")}>
            <n.icon className="h-4 w-4 shrink-0" /> {n.label}
          </Link>
        );
      })}
    </nav>
  );

  return (
    <div className="min-h-screen bg-background">
      {props.meta && <Head title={props.meta.title} />}
      <header className="glass sticky top-0 z-30 border-b border-border">
        <div className="flex items-center gap-3 px-4 py-3">
          <button type="button" className="grid h-10 w-10 place-items-center rounded-full border border-border text-gold lg:hidden"
            onClick={() => setOpen((o) => !o)} aria-label={open ? "Fechar menu" : "Abrir menu"} aria-expanded={open}>
            {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
          </button>
          <Link href="/admin" className="flex items-center gap-2">
            <Logo size={34} />
            <span className="hidden font-display tracking-[0.2em] text-gold-gradient sm:inline">ECLIPSE</span>
          </Link>
          {user?.stores && user.stores.length > 0 && (
            <select
              aria-label="Loja ativa"
              className="ml-2 max-w-[11rem] rounded-full border border-border bg-card px-3 py-1.5 text-xs text-foreground"
              value={user.store?.id ?? ""}
              onChange={(e) => router.post("/admin/loja", { store_id: Number(e.target.value) })}
            >
              {user.stores.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </select>
          )}
          <div className="ml-auto flex items-center gap-2">
            <span className="hidden text-right text-xs leading-tight text-muted-foreground md:block">
              {user?.name}<br /><span className="text-gold">{user?.role}</span>
            </span>
            <Link href="/conta" className="grid h-9 w-9 place-items-center rounded-full border border-border text-gold" aria-label="Minha conta"><User className="h-4 w-4" /></Link>
            <Link href="/sair" method="post" as="button" className="grid h-9 w-9 place-items-center rounded-full border border-border text-gold" aria-label="Sair"><LogOut className="h-4 w-4" /></Link>
          </div>
        </div>
      </header>
      <div className="flex">
        <aside className="sticky top-[61px] hidden h-[calc(100vh-61px)] w-60 shrink-0 overflow-y-auto border-r border-border p-4 lg:block">{nav}</aside>
        {open && <aside className="glass fixed inset-x-0 top-[61px] bottom-0 z-20 overflow-y-auto p-4 lg:hidden">{nav}</aside>}
        <main id="conteudo" className="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">{children}</main>
      </div>
      <ReauthDialog />
      <Toaster theme="dark" position="top-center" />
    </div>
  );
}

export const adminLayout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

export function PageTitle({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
      <h1 className="text-2xl text-gold-gradient">{title}</h1>
      {children}
    </div>
  );
}

export function Pagination({ links }: { links: { url: string | null; label: string; active: boolean }[] }) {
  if (links.length <= 3) return null;
  return (
    <nav aria-label="Paginação" className="mt-6 flex flex-wrap gap-1">
      {links.map((l, i) => (
        <Link key={i} href={l.url ?? "#"} preserveScroll disabled={!l.url}
          className={cn("rounded-lg border px-3 py-1 text-xs", l.active ? "border-gold bg-gold/15 text-gold-bright" : "border-border text-muted-foreground",
            !l.url && "pointer-events-none opacity-40")}>
          {l.label.replace("&laquo; Previous", "«").replace("Next &raquo;", "»")}
        </Link>
      ))}
    </nav>
  );
}
