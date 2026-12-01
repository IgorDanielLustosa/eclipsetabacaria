import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { MessageCircle, Send } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { Reveal } from "@/components/site/Reveal";
import { GlowCard } from "@/components/site/GlowCard";
import { AddressBlock, ContactLines } from "@/components/site/BusinessInfo";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { useSettings, whatsappLink } from "@/lib/site";

function FieldError({ msg }: { msg?: string | undefined }) {
  return msg ? (
    <p role="alert" className="mt-1.5 text-xs text-destructive">
      {msg}
    </p>
  ) : null;
}

export default function Contact() {
  const s = useSettings();
  const wa = whatsappLink(s?.whatsapp, "Olá! Gostaria de falar com a ECLIPSE.");
  const form = useForm({ name: "", email: "", phone: "", message: "", website: "" });

  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/contato", { preserveScroll: true, onSuccess: () => form.reset() });
  }

  return (
    <>
      <PageHero eyebrow="Contato" title="Fale com a ECLIPSE" text="Qualquer dúvida, fale com a gente pelo WhatsApp ou envie uma mensagem." />
      <section className="px-5">
        <div className="mx-auto grid max-w-5xl gap-8 md:grid-cols-[1fr_1.3fr]">
          <div className="space-y-8">
            <Reveal>
              <GlowCard>
                <p className="eyebrow mb-5">Contato direto</p>
                <ContactLines s={s} />
                {wa ? (
                  <Button asChild variant="gold" size="lg" className="mt-6 w-full">
                    <a href={wa} target="_blank" rel="noopener noreferrer">
                      <MessageCircle /> Chamar no WhatsApp
                    </a>
                  </Button>
                ) : (
                  <p className="mt-6 text-sm text-muted-foreground">WhatsApp a ser informado.</p>
                )}
              </GlowCard>
            </Reveal>
            <Reveal delay={0.1}>
              <GlowCard>
                <p className="eyebrow mb-5">Endereço</p>
                <AddressBlock s={s} />
              </GlowCard>
            </Reveal>
          </div>
          <Reveal delay={0.15}>
            <GlowCard className="h-full">
              <p className="eyebrow mb-5">Envie uma mensagem</p>
              <form onSubmit={submit} className="space-y-4" noValidate>
                <div>
                  <Label htmlFor="c-name">Nome *</Label>
                  <Input id="c-name" className="mt-1.5" maxLength={100} autoComplete="name" required
                    value={form.data.name} onChange={(e) => form.setData("name", e.target.value)} />
                  <FieldError msg={form.errors.name} />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                  <div>
                    <Label htmlFor="c-email">E-mail *</Label>
                    <Input id="c-email" type="email" className="mt-1.5" maxLength={255} autoComplete="email" required
                      value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} />
                    <FieldError msg={form.errors.email} />
                  </div>
                  <div>
                    <Label htmlFor="c-phone">Telefone</Label>
                    <Input id="c-phone" type="tel" className="mt-1.5" maxLength={20} autoComplete="tel"
                      value={form.data.phone} onChange={(e) => form.setData("phone", e.target.value)} />
                    <FieldError msg={form.errors.phone} />
                  </div>
                </div>
                <div>
                  <Label htmlFor="c-msg">Mensagem *</Label>
                  <Textarea id="c-msg" rows={5} className="mt-1.5" maxLength={2000} required
                    value={form.data.message} onChange={(e) => form.setData("message", e.target.value)} />
                  <FieldError msg={form.errors.message} />
                </div>
                {/* Honeypot anti-spam: invisível para pessoas. */}
                <div aria-hidden className="absolute -left-[9999px] h-0 w-0 overflow-hidden">
                  <label>
                    Website
                    <input tabIndex={-1} autoComplete="off" value={form.data.website}
                      onChange={(e) => form.setData("website", e.target.value)} />
                  </label>
                </div>
                <FieldError msg={form.errors.website} />
                <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>
                  <Send /> {form.processing ? "Enviando..." : "Enviar mensagem"}
                </Button>
                <p className="text-xs text-muted-foreground">
                  Seus dados são usados apenas para responder ao contato. Veja a{" "}
                  <a href="/privacidade" className="text-gold-bright underline">Política de Privacidade</a>.
                </p>
              </form>
            </GlowCard>
          </Reveal>
        </div>
      </section>
    </>
  );
}
