import { MessageCircle } from "lucide-react";
import { useSettings, whatsappLink } from "@/lib/site";

export function WhatsAppFab() {
  const s = useSettings();
  const wa = whatsappLink(s?.whatsapp, "Olá! Gostaria de atendimento da ECLIPSE.");
  if (!wa) return null;
  return (
    <a
      href={wa}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Atendimento pelo WhatsApp"
      className="fixed bottom-5 right-5 z-30 grid h-14 w-14 place-items-center rounded-full bg-gold-gradient text-primary-foreground shadow-glow transition-transform hover:scale-110"
      style={{ marginBottom: "env(safe-area-inset-bottom)" }}
    >
      <MessageCircle className="h-6 w-6" />
    </a>
  );
}
