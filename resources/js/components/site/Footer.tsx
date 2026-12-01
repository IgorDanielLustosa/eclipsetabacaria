import { Link } from "@inertiajs/react";
import { MapPin, Phone, Mail, Instagram } from "lucide-react";
import { Logo } from "./Logo";
import { NAV } from "./Header";
import { BUSINESS, useSettings, whatsappLink } from "@/lib/site";

export function Footer() {
  const s = useSettings();
  const wa = whatsappLink(s?.whatsapp);
  return (
    <footer className="relative mt-24 border-t border-border">
      <div className="gold-rule absolute inset-x-0 top-0" />
      <div className="mx-auto grid max-w-7xl gap-12 px-5 py-16 md:grid-cols-[1.3fr_1fr_1fr]">
        <div>
          <div className="flex items-center gap-4">
            <Logo size={72} />
            <div>
              <p className="font-display text-2xl tracking-[0.2em] text-gold-gradient">ECLIPSE</p>
              <p className="text-xs uppercase tracking-[0.25em] text-muted-foreground">
                Tabacaria e Acessórios
              </p>
            </div>
          </div>
          <p className="mt-6 max-w-sm text-sm leading-relaxed text-muted-foreground">
            {BUSINESS.city} – {BUSINESS.uf}, {BUSINESS.country}. Ambiente destinado exclusivamente a
            maiores de 18 anos.
          </p>
        </div>
        <div>
          <p className="eyebrow">Navegação</p>
          <ul className="mt-5 space-y-3 text-sm">
            {NAV.map((n) => (
              <li key={n.to}>
                <Link href={n.to} className="text-muted-foreground transition-colors hover:text-gold-bright">
                  {n.label}
                </Link>
              </li>
            ))}
            <li>
              <Link href="/privacidade" className="text-muted-foreground hover:text-gold-bright">
                Política de Privacidade
              </Link>
            </li>
            <li>
              <Link href="/termos" className="text-muted-foreground hover:text-gold-bright">
                Termos de Uso
              </Link>
            </li>
          </ul>
        </div>
        <div>
          <p className="eyebrow">Contato</p>
          <ul className="mt-5 space-y-4 text-sm text-muted-foreground">
            <li className="flex gap-3">
              <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-gold" />
              <span>
                {s?.address ? `${s.address}${s.neighborhood ? `, ${s.neighborhood}` : ""} — ` : ""}
                {BUSINESS.city} – {BUSINESS.uf}
              </span>
            </li>
            {s?.phone && (
              <li className="flex gap-3">
                <Phone className="h-4 w-4 shrink-0 text-gold" />
                <a href={`tel:${s.phone.replace(/\D/g, "")}`} className="hover:text-gold-bright">
                  {s.phone}
                </a>
              </li>
            )}
            {s?.email && (
              <li className="flex gap-3">
                <Mail className="h-4 w-4 shrink-0 text-gold" />
                <a href={`mailto:${s.email}`} className="break-all hover:text-gold-bright">
                  {s.email}
                </a>
              </li>
            )}
            {s?.instagram && (
              <li className="flex gap-3">
                <Instagram className="h-4 w-4 shrink-0 text-gold" />
                <a
                  href={`https://instagram.com/${encodeURIComponent(s.instagram.replace("@", ""))}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="hover:text-gold-bright"
                >
                  {s.instagram}
                </a>
              </li>
            )}
            {wa && (
              <li>
                <a href={wa} target="_blank" rel="noopener noreferrer" className="text-gold-bright hover:underline">
                  WhatsApp institucional
                </a>
              </li>
            )}
          </ul>
        </div>
      </div>
      <div className="border-t border-border">
        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-6 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
          <p>
            © {new Date().getFullYear()} {BUSINESS.name}. Todos os direitos reservados.
          </p>
          <p className="flex items-center gap-4">
            <span>Proibida a venda para menores de 18 anos.</span>
            <Link href="/admin" className="opacity-60 hover:text-gold-bright hover:opacity-100">
              Área restrita
            </Link>
          </p>
        </div>
      </div>
    </footer>
  );
}
