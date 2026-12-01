import { Link } from "@inertiajs/react";
import { Button } from "@/components/ui/button";

const MESSAGES: Record<number, [string, string]> = {
  403: ["Acesso negado", "Você não tem permissão para acessar esta página."],
  404: ["Página não encontrada", "A página que você procura não existe ou foi movida."],
  429: ["Muitas requisições", "Aguarde alguns instantes e tente novamente."],
  500: ["Algo deu errado", "Ocorreu um erro inesperado. Tente novamente em instantes."],
  503: ["Em manutenção", "Estamos fazendo melhorias. Volte em alguns minutos."],
};

export default function ErrorPage({ status, message }: { status: number; message?: string | null }) {
  const [title, fallback] = MESSAGES[status] ?? MESSAGES[500]!;
  const text = message || fallback;
  return (
    <section className="flex min-h-[70vh] items-center justify-center px-5 pt-32 pb-10">
      <div className="max-w-md text-center">
        <p className="font-display text-7xl text-gold-gradient">{status}</p>
        <h1 className="mt-4 text-2xl text-foreground">{title}</h1>
        <p className="mt-3 text-muted-foreground">{text}</p>
        <Button asChild variant="gold" size="lg" className="mt-8">
          <Link href={status === 403 ? "/entrar" : "/"}>{status === 403 ? "Entrar com outra conta" : "Voltar ao início"}</Link>
        </Button>
      </div>
    </section>
  );
}
