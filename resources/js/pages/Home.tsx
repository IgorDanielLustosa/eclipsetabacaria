import { Link } from "@inertiajs/react";
import { motion, useReducedMotion, useScroll, useTransform } from "framer-motion";
import { Clock, Crown, MapPin, ShieldCheck, Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import { EclipseHero } from "@/components/site/EclipseHero";
import { Reveal } from "@/components/site/Reveal";
import { SectionTitle } from "@/components/site/SectionTitle";
import { GlowCard } from "@/components/site/GlowCard";
import { ProductCard } from "@/components/site/ProductCard";
import { AddressBlock, HoursList } from "@/components/site/BusinessInfo";
import { BUSINESS, useSettings } from "@/lib/site";
import type { Category, ProductCardData } from "@/types";

const PILLARS = [
  { icon: Crown, title: "Curadoria", text: "Acessórios escolhidos com critério, qualidade e acabamento." },
  {
    icon: ShieldCheck,
    title: "Responsabilidade",
    text: "Atendimento exclusivo para maiores de 18 anos, com respeito à legislação.",
  },
  { icon: Sparkles, title: "Experiência", text: "Um ambiente pensado para receber bem, com atenção a cada detalhe." },
];

export default function Home({ featured, categories }: { featured: ProductCardData[]; categories: Category[] }) {
  const reduce = useReducedMotion();
  const { scrollY } = useScroll();
  const yText = useTransform(scrollY, [0, 600], [0, reduce ? 0 : 90]);
  const yOrb = useTransform(scrollY, [0, 600], [0, reduce ? 0 : -60]);
  const s = useSettings();
  const catName = (id: string | null) => categories.find((c) => c.id === id)?.name;

  return (
    <>
      <section className="relative overflow-hidden px-5 pb-20 pt-32 sm:pt-36 lg:min-h-[100svh] lg:pt-28">
        <div className="mx-auto grid max-w-7xl items-center gap-10 lg:grid-cols-[1.05fr_1fr]">
          <motion.div style={{ y: yText }} className="relative z-10 text-center lg:text-left">
            <motion.p initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }} className="eyebrow">
              {BUSINESS.city} · {BUSINESS.state}
            </motion.p>
            <motion.h1
              initial={{ opacity: 0, y: 30 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.35, duration: 1, ease: [0.22, 1, 0.36, 1] }}
              className="mt-6 text-5xl font-semibold leading-[1.05] text-gold-gradient sm:text-6xl xl:text-7xl"
            >
              ECLIPSE
            </motion.h1>
            <motion.p
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              transition={{ delay: 0.6 }}
              className="mt-3 font-display text-lg tracking-[0.35em] text-foreground/80 sm:text-xl"
            >
              TABACARIA E ACESSÓRIOS
            </motion.p>
            <motion.p
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              transition={{ delay: 0.8 }}
              className="mx-auto mt-8 max-w-lg text-base leading-relaxed text-muted-foreground sm:text-lg lg:mx-0"
            >
              Onde a sofisticação encontra o atendimento local. Um espaço exclusivo em {BUSINESS.city} –{" "}
              {BUSINESS.uf}, dedicado a acessórios selecionados.
            </motion.p>
            <motion.div
              initial={{ opacity: 0, y: 12 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 1 }}
              className="mt-10 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start"
            >
              <Button asChild variant="gold" size="lg">
                <Link href="/produtos">Ver acessórios</Link>
              </Button>
              <Button asChild variant="goldOutline" size="lg">
                <Link href="/atendimento">Atendimento</Link>
              </Button>
            </motion.div>
          </motion.div>
          <motion.div
            style={{ y: yOrb }}
            initial={{ opacity: 0, scale: 0.9 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ duration: 1.4, ease: [0.22, 1, 0.36, 1] }}
            className="order-first lg:order-none"
          >
            <div className="mx-auto w-[78%] max-w-[560px] sm:w-[60%] lg:w-full">
              <EclipseHero />
            </div>
          </motion.div>
        </div>
      </section>

      <section className="px-5 py-24">
        <div className="mx-auto max-w-7xl">
          <SectionTitle
            eyebrow="A marca"
            title="Uma presença que se destaca"
            text="A ECLIPSE nasceu do desejo de oferecer em Cidade Ocidental um ambiente com identidade própria, atendimento atencioso e acessórios de qualidade."
          />
          <div className="mt-16 grid gap-6 md:grid-cols-3">
            {PILLARS.map((p, i) => (
              <Reveal key={p.title} delay={i * 0.12}>
                <GlowCard className="h-full">
                  <div className="grid h-12 w-12 place-items-center rounded-full border border-gold/40 text-gold">
                    <p.icon className="h-5 w-5" />
                  </div>
                  <h3 className="mt-6 text-xl text-foreground">{p.title}</h3>
                  <p className="mt-3 text-sm leading-relaxed text-muted-foreground">{p.text}</p>
                </GlowCard>
              </Reveal>
            ))}
          </div>
          <Reveal className="mt-12 text-center">
            <Button asChild variant="goldOutline" size="lg">
              <Link href="/sobre">Conheça nossa história</Link>
            </Button>
          </Reveal>
        </div>
      </section>

      <section className="px-5 py-24">
        <div className="mx-auto max-w-7xl">
          <SectionTitle eyebrow="Destaques" title="Acessórios selecionados" />
          {featured.length ? (
            <div className="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {featured.map((p, i) => (
                <Reveal key={p.id} delay={i * 0.1}>
                  <ProductCard p={p} category={catName(p.category_id)} />
                </Reveal>
              ))}
            </div>
          ) : (
            <Reveal className="mx-auto mt-12 max-w-md text-center text-muted-foreground">
              Nosso catálogo de acessórios está sendo preparado. Volte em breve.
            </Reveal>
          )}
        </div>
      </section>

      <section className="px-5 py-24">
        <div className="mx-auto grid max-w-7xl gap-6 lg:grid-cols-3">
          <Reveal className="lg:col-span-1">
            <p className="eyebrow">Atendimento local</p>
            <h2 className="mt-4 text-3xl text-gold-gradient sm:text-4xl">
              {BUSINESS.city} – {BUSINESS.uf}
            </h2>
            <p className="mt-5 text-muted-foreground">
              {s?.service_area_text ||
                "Atendemos Cidade Ocidental e regiões próximas, conforme a cobertura confirmada pelo estabelecimento."}
            </p>
            <Button asChild variant="gold" size="lg" className="mt-8">
              <Link href="/contato">Entrar em contato</Link>
            </Button>
          </Reveal>
          <Reveal delay={0.1}>
            <GlowCard className="h-full">
              <div className="mb-4 flex items-center gap-2 text-gold">
                <MapPin className="h-4 w-4" />
                <span className="eyebrow">Endereço</span>
              </div>
              <AddressBlock s={s} />
            </GlowCard>
          </Reveal>
          <Reveal delay={0.2}>
            <GlowCard className="h-full">
              <div className="mb-4 flex items-center gap-2 text-gold">
                <Clock className="h-4 w-4" />
                <span className="eyebrow">Horários</span>
              </div>
              <HoursList s={s} />
            </GlowCard>
          </Reveal>
        </div>
      </section>
    </>
  );
}
