import { Link } from "@inertiajs/react";
import { LayoutDashboard, Menu, ShoppingBag, User, X } from "lucide-react";
import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { Logo } from "./Logo";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { useCurrentPath } from "@/lib/site";
import { useAuth } from "@/lib/auth";

export const NAV = [
  { to: "/", label: "Início" },
  { to: "/sobre", label: "Sobre" },
  { to: "/catalogo", label: "Catálogo" },
  { to: "/atendimento", label: "Atendimento" },
  { to: "/contato", label: "Contato" },
] as const;

export function isActive(path: string, to: string) {
  return to === "/" ? path === "/" : path === to || path.startsWith(`${to}/`);
}

export function Header() {
  const [scrolled, setScrolled] = useState(false);
  const [open, setOpen] = useState(false);
  const path = useCurrentPath();
  const user = useAuth();
  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 24);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);
  useEffect(() => {
    document.body.style.overflow = open ? "hidden" : "";
  }, [open]);
  useEffect(() => setOpen(false), [path]);

  return (
    <header
      className={cn(
        "fixed inset-x-0 top-0 z-40 px-3 pt-3 transition-all duration-500 lg:px-0 lg:pt-0",
        scrolled ? "lg:glass lg:border-b lg:border-border lg:py-2" : "lg:py-4",
      )}
    >
      <div className="glass mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_auto] items-center gap-4 rounded-full border border-border py-2 pl-2 pr-2 shadow-card lg:flex lg:justify-between lg:rounded-none lg:border-0 lg:bg-none lg:px-5 lg:py-0 lg:shadow-none lg:backdrop-blur-none">
        <Link href="/" className="flex min-w-0 items-center gap-3" aria-label="ECLIPSE — página inicial">
          <Logo size={scrolled ? 40 : 44} className="shrink-0 transition-all" />
          <span className="min-w-0">
            <span className="block truncate font-display text-lg font-semibold tracking-[0.2em] text-gold-gradient">
              ECLIPSE
            </span>
            <span className="block truncate text-[0.6rem] uppercase tracking-[0.3em] text-muted-foreground">
              Cidade Ocidental · GO
            </span>
          </span>
        </Link>
        <nav aria-label="Principal" className="hidden items-center gap-1 lg:flex">
          {NAV.map((n) => (
            <Link
              key={n.to}
              href={n.to}
              data-status={isActive(path, n.to) ? "active" : undefined}
              aria-current={isActive(path, n.to) ? "page" : undefined}
              className="relative rounded-full px-4 py-2 text-xs uppercase tracking-[0.2em] text-muted-foreground transition-colors hover:text-gold-bright data-[status=active]:text-gold-bright"
            >
              {n.label}
            </Link>
          ))}
        </nav>
        <div className="flex items-center gap-2">
          {user?.eligible && (
            <Link href="/carrinho" aria-label={`Carrinho (${user.cart_count} itens)`} className="relative grid h-10 w-10 place-items-center rounded-full border border-border text-gold">
              <ShoppingBag className="h-4 w-4" />
              {user.cart_count > 0 && <span className="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-gold px-1 text-[0.65rem] font-semibold text-primary-foreground">{user.cart_count}</span>}
            </Link>
          )}
          {user?.is_staff && (
            <Link href="/admin" aria-label="Painel" className="grid h-10 w-10 place-items-center rounded-full border border-border text-gold"><LayoutDashboard className="h-4 w-4" /></Link>
          )}
          {user ? (
            <Link href={user.eligible ? "/meus-pedidos" : "/conta"} aria-label="Minha conta" className="grid h-10 w-10 place-items-center rounded-full border border-border text-gold"><User className="h-4 w-4" /></Link>
          ) : (
            <Button asChild variant="goldOutline" size="sm" className="h-10 px-5">
              <Link href="/entrar">Entrar</Link>
            </Button>
          )}
          <button
            type="button"
            className="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-border text-gold lg:hidden"
            onClick={() => setOpen((o) => !o)}
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? "Fechar menu" : "Abrir menu"}
          >
            {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
          </button>
        </div>
      </div>
      <AnimatePresence>
        {open && (
          <motion.nav
            id="mobile-nav"
            aria-label="Menu móvel"
            initial={{ opacity: 0, y: -12 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -12 }}
            className="glass fixed top-[84px] bottom-3 inset-x-3 rounded-3xl border border-border px-6 py-8 lg:hidden"
          >
            <ul className="flex flex-col gap-2">
              {NAV.map((n, i) => (
                <motion.li
                  key={n.to}
                  initial={{ opacity: 0, x: -16 }}
                  animate={{ opacity: 1, x: 0 }}
                  transition={{ delay: 0.05 * i }}
                >
                  <Link
                    href={n.to}
                    data-status={isActive(path, n.to) ? "active" : undefined}
                    className="block border-b border-border py-4 font-display text-2xl tracking-[0.12em] text-foreground data-[status=active]:text-gold-bright"
                  >
                    {n.label}
                  </Link>
                </motion.li>
              ))}
            </ul>
            {user ? (
              <div className="mt-8 grid gap-3">
                {user.eligible && <Button asChild variant="gold" size="lg"><Link href="/meus-pedidos">Meus pedidos</Link></Button>}
                <Button asChild variant="goldOutline" size="lg"><Link href="/conta">Minha conta</Link></Button>
                <Button asChild variant="ghost" size="lg"><Link href="/sair" method="post" as="button">Sair</Link></Button>
              </div>
            ) : (
              <div className="mt-8 grid gap-3">
                <Button asChild variant="gold" size="lg"><Link href="/entrar">Entrar</Link></Button>
                <Button asChild variant="goldOutline" size="lg"><Link href="/cadastro">Criar conta (18+)</Link></Button>
              </div>
            )}
          </motion.nav>
        )}
      </AnimatePresence>
    </header>
  );
}
