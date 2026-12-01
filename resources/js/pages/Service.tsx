import { Link } from "@inertiajs/react";
import { Clock, MapPin, Phone, Truck } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { Reveal } from "@/components/site/Reveal";
import { GlowCard } from "@/components/site/GlowCard";
import { AddressBlock, ContactLines, HoursList } from "@/components/site/BusinessInfo";
import { Button } from "@/components/ui/button";
import { BUSINESS, mapsEmbedUrl, useSettings, whatsappLink } from "@/lib/site";
import type { DeliveryZone } from "@/types";

const brl = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" });

export default function Service({ zones }: { zones: DeliveryZone[] }) {
  const s = useSettings();
  const wa = whatsappLink(s?.whatsapp, "Olá! Gostaria de informações sobre o atendimento da ECLIPSE.");
  return (
    <>
      <PageHero
        eyebrow="Atendimento"
        title={`${BUSINESS.city} – ${BUSINESS.uf}`}
        text={`${BUSINESS.state}, ${BUSINESS.country}. Encontre a ECLIPSE e conheça nossa região de atendimento.`}
      />
      <section className="px-5">
        <div className="mx-auto grid max-w-7xl gap-6 lg:grid-cols-3">
          <Reveal>
            <GlowCard className="h-full">
              <div className="mb-5 flex items-center gap-2">
                <MapPin className="h-4 w-4 text-gold" />
                <h2 className="eyebrow">Endereço</h2>
              </div>
              <AddressBlock s={s} />
            </GlowCard>
          </Reveal>
          <Reveal delay={0.1}>
            <GlowCard className="h-full">
              <div className="mb-5 flex items-center gap-2">
                <Clock className="h-4 w-4 text-gold" />
                <h2 className="eyebrow">Horários</h2>
              </div>
              <HoursList s={s} />
            </GlowCard>
          </Reveal>
          <Reveal delay={0.2}>
            <GlowCard className="h-full">
              <div className="mb-5 flex items-center gap-2">
                <Phone className="h-4 w-4 text-gold" />
                <h2 className="eyebrow">Contato</h2>
              </div>
              <ContactLines s={s} />
              {wa && (
                <Button asChild variant="gold" className="mt-6 w-full">
                  <a href={wa} target="_blank" rel="noopener noreferrer">
                    Chamar no WhatsApp
                  </a>
                </Button>
              )}
            </GlowCard>
          </Reveal>
        </div>
      </section>

      <section className="px-5 py-16">
        <Reveal className="mx-auto max-w-7xl">
          <div className="relative overflow-hidden rounded-3xl border border-gold/30 shadow-glow">
            <iframe
              title={`Mapa — ECLIPSE em ${BUSINESS.city} – ${BUSINESS.uf}`}
              src={mapsEmbedUrl(s)}
              className="h-[360px] w-full grayscale-[0.6] invert-[0.9] hue-rotate-180 sm:h-[460px]"
              loading="lazy"
              referrerPolicy="no-referrer-when-downgrade"
            />
            <div className="glass absolute bottom-4 left-4 right-4 rounded-2xl border border-border p-4 sm:right-auto sm:max-w-xs">
              <p className="font-display text-gold-gradient">ECLIPSE</p>
              <p className="text-sm text-muted-foreground">
                {BUSINESS.city} – {BUSINESS.uf}, {BUSINESS.country}
              </p>
            </div>
          </div>
        </Reveal>
      </section>

      <section className="px-5 py-10">
        <div className="mx-auto max-w-5xl">
          <Reveal>
            <div className="flex items-center gap-3">
              <Truck className="h-5 w-5 text-gold" />
              <p className="eyebrow">Região atendida e entregas</p>
            </div>
            <h2 className="mt-4 text-3xl text-gold-gradient">Cobertura em {BUSINESS.city} e região</h2>
            <p className="mt-4 text-muted-foreground">
              {s?.service_area_text ||
                "Atendemos Cidade Ocidental e regiões próximas, conforme a cobertura confirmada pelo estabelecimento."}
            </p>
            {s?.delivery_notes && (
              <p className="mt-3 whitespace-pre-line text-sm text-muted-foreground">{s.delivery_notes}</p>
            )}
          </Reveal>
          {zones.length ? (
            <Reveal delay={0.1} className="mt-8 overflow-x-auto rounded-2xl border border-border">
              <table className="w-full min-w-[520px] text-left text-sm">
                <thead className="bg-card text-xs uppercase tracking-[0.15em] text-gold">
                  <tr>
                    <th className="p-4">Bairro / região</th>
                    <th className="p-4">Taxa</th>
                    <th className="p-4">Prazo estimado</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {zones.map((z) => (
                    <tr key={z.id}>
                      <td className="p-4 text-foreground">
                        {z.name}
                        {z.notes && <span className="block text-xs text-muted-foreground">{z.notes}</span>}
                      </td>
                      <td className="p-4 text-muted-foreground">
                        {z.fee == null ? "Consultar" : Number(z.fee) === 0 ? "Sem taxa" : brl.format(Number(z.fee))}
                      </td>
                      <td className="p-4 text-muted-foreground">{z.eta || "Consultar"}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </Reveal>
          ) : (
            <p className="mt-8 rounded-2xl border border-dashed border-border p-6 text-sm text-muted-foreground">
              Os bairros atendidos, taxas e prazos serão divulgados em breve pelo estabelecimento. Consulte pelo
              atendimento.
            </p>
          )}
          <p className="mt-6 text-xs text-muted-foreground">
            Entregas, quando disponíveis, abrangem apenas acessórios e produtos cuja comercialização e divulgação sejam
            permitidas, exclusivamente para maiores de 18 anos, com verificação de idade no recebimento.
          </p>
          <Button asChild variant="goldOutline" size="lg" className="mt-8">
            <Link href="/contato">Enviar mensagem</Link>
          </Button>
        </div>
      </section>
    </>
  );
}
