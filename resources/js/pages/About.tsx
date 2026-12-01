import { Link } from "@inertiajs/react";
import { PageHero } from "@/components/site/PageHero";
import { Reveal } from "@/components/site/Reveal";
import { GlowCard } from "@/components/site/GlowCard";
import { Button } from "@/components/ui/button";
import { AddressBlock } from "@/components/site/BusinessInfo";
import { ASSETS, BUSINESS, useSettings } from "@/lib/site";

const VALUES = [
  { t: "Identidade", d: "Preto profundo e dourado: uma marca que traduz exclusividade e cuidado." },
  { t: "Atendimento", d: "Proximidade com a comunidade de Cidade Ocidental e regiões vizinhas." },
  { t: "Responsabilidade", d: "Atendimento exclusivo a maiores de 18 anos e respeito integral à legislação." },
];

export default function About() {
  const s = useSettings();
  return (
    <>
      <PageHero
        eyebrow="Sobre nós"
        title={s?.about_title || "A essência da ECLIPSE"}
        text={`Uma marca de ${BUSINESS.city} – ${BUSINESS.state}, criada para oferecer uma experiência diferenciada.`}
      />
      <section className="px-5 py-12">
        <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-2">
          <Reveal>
            <div className="overflow-hidden rounded-3xl border border-gold/25 shadow-glow">
              <img
                src={ASSETS.logo}
                alt="Identidade visual da ECLIPSE Tabacaria e Acessórios"
                width={1600}
                height={900}
                className="aspect-[16/10] w-full object-cover"
                loading="lazy"
                decoding="async"
              />
            </div>
          </Reveal>
          <Reveal delay={0.1}>
            <p className="eyebrow">Nossa história</p>
            <div className="mt-5 space-y-4 whitespace-pre-line leading-relaxed text-muted-foreground">
              {s?.about_text ||
                "A ECLIPSE Tabacaria e Acessórios está localizada em Cidade Ocidental, Goiás. Nossa proposta é unir um ambiente acolhedor, identidade marcante e atendimento atencioso, sempre com responsabilidade."}
            </div>
            {s?.mission_text && (
              <p className="mt-6 border-l-2 border-gold pl-4 italic text-foreground">{s.mission_text}</p>
            )}
          </Reveal>
        </div>
      </section>
      <section className="px-5 py-20">
        <div className="mx-auto grid max-w-6xl gap-6 md:grid-cols-3">
          {VALUES.map((v, i) => (
            <Reveal key={v.t} delay={i * 0.1}>
              <GlowCard className="h-full">
                <h3 className="text-xl text-gold-gradient">{v.t}</h3>
                <p className="mt-3 text-sm text-muted-foreground">{v.d}</p>
              </GlowCard>
            </Reveal>
          ))}
        </div>
      </section>
      <section className="px-5 pb-10">
        <Reveal className="mx-auto max-w-3xl">
          <GlowCard className="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <AddressBlock s={s} />
            <Button asChild variant="gold" size="lg">
              <Link href="/atendimento">Como chegar</Link>
            </Button>
          </GlowCard>
        </Reveal>
      </section>
    </>
  );
}
