import { Clock, MapPin, Phone, MessageCircle } from "lucide-react";
import { BUSINESS, PENDING, parseHours, whatsappLink } from "@/lib/site";
import type { SiteSettings } from "@/types";

export function HoursList({ s }: { s?: SiteSettings | null | undefined }) {
  const hours = parseHours(s?.hours);
  if (!hours.length) return <p className="text-sm text-muted-foreground">{PENDING}.</p>;
  return (
    <dl className="divide-y divide-border text-sm">
      {hours.map((h) => (
        <div key={h.day} className="flex justify-between gap-4 py-2.5">
          <dt className="text-muted-foreground">{h.day}</dt>
          <dd className="text-right text-foreground">{h.open}</dd>
        </div>
      ))}
    </dl>
  );
}

export function AddressBlock({ s }: { s?: SiteSettings | null | undefined }) {
  return (
    <div className="flex gap-3">
      <MapPin className="mt-1 h-5 w-5 shrink-0 text-gold" aria-hidden />
      <address className="not-italic text-sm leading-relaxed">
        {s?.address ? (
          <span className="block text-foreground">{s.address}</span>
        ) : (
          <span className="block text-muted-foreground">Endereço: {PENDING}</span>
        )}
        {s?.neighborhood && <span className="block text-muted-foreground">{s.neighborhood}</span>}
        <span className="block text-foreground">
          {BUSINESS.city} – {BUSINESS.uf}
          {s?.zip ? `, ${s.zip}` : ""}
        </span>
        <span className="block text-muted-foreground">
          {BUSINESS.state}, {BUSINESS.country}
        </span>
      </address>
    </div>
  );
}

export function ContactLines({ s }: { s?: SiteSettings | null | undefined }) {
  const wa = whatsappLink(s?.whatsapp, "Olá! Gostaria de atendimento da ECLIPSE.");
  return (
    <ul className="space-y-3 text-sm">
      <li className="flex items-center gap-3">
        <Phone className="h-5 w-5 shrink-0 text-gold" aria-hidden />
        {s?.phone ? (
          <a className="hover:text-gold-bright" href={`tel:${s.phone.replace(/\D/g, "")}`}>
            {s.phone}
          </a>
        ) : (
          <span className="text-muted-foreground">Telefone: {PENDING}</span>
        )}
      </li>
      <li className="flex items-center gap-3">
        <MessageCircle className="h-5 w-5 shrink-0 text-gold" aria-hidden />
        {wa ? (
          <a className="hover:text-gold-bright" href={wa} target="_blank" rel="noopener noreferrer">
            {s?.whatsapp}
          </a>
        ) : (
          <span className="text-muted-foreground">WhatsApp: {PENDING}</span>
        )}
      </li>
    </ul>
  );
}
