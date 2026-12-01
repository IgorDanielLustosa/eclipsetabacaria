import { Link } from "@inertiajs/react";
import { ArrowLeft, MessageCircle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { ProductImage } from "@/components/site/ProductCard";
import { Reveal } from "@/components/site/Reveal";
import { useSettings, whatsappLink } from "@/lib/site";
import type { ProductCardData } from "@/types";

type Detail = ProductCardData & { description: string | null; category: string | null };

export default function ProductDetail({ product: p }: { product: Detail }) {
  const s = useSettings();
  const wa = whatsappLink(s?.whatsapp, `Olá! Gostaria de informações sobre o acessório: ${p.name}`);
  return (
    <section className="px-5 pb-10 pt-32 sm:pt-40">
      <div className="mx-auto max-w-6xl">
        <Link
          href="/produtos"
          className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.2em] text-muted-foreground hover:text-gold-bright"
        >
          <ArrowLeft className="h-4 w-4" /> Catálogo
        </Link>
        <div className="mt-8 grid gap-10 lg:grid-cols-2">
          <Reveal>
            <div className="overflow-hidden rounded-3xl border border-gold/25 shadow-card">
              <ProductImage src={p.image} alt={p.name} className="aspect-square w-full object-cover" />
            </div>
          </Reveal>
          <Reveal delay={0.1}>
            {p.category && <p className="eyebrow">{p.category}</p>}
            <h1 className="mt-3 text-3xl text-gold-gradient sm:text-4xl">{p.name}</h1>
            {p.short_description && <p className="mt-4 text-lg text-foreground/85">{p.short_description}</p>}
            <div className="gold-rule my-8 w-24" />
            {p.description && (
              <div className="whitespace-pre-line leading-relaxed text-muted-foreground">{p.description}</div>
            )}
            {wa && (
              <Button asChild variant="gold" size="lg" className="mt-10">
                <a href={wa} target="_blank" rel="noopener noreferrer">
                  <MessageCircle /> Consultar pelo WhatsApp
                </a>
              </Button>
            )}
            <p className="mt-6 text-xs text-muted-foreground">
              Atendimento exclusivo para maiores de 18 anos. Não realizamos vendas on-line.
            </p>
          </Reveal>
        </div>
      </div>
    </section>
  );
}
