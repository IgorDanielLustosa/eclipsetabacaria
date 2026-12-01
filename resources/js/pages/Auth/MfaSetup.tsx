import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError } from "@/components/site/AuthCard";

export default function MfaSetup({ secret, uri }: { secret: string; uri: string }) {
  const form = useForm({ code: "" });
  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/conta/2fa");
  }
  return (
    <AuthCard title="Verificação em duas etapas" subtitle="Proteção obrigatória para o Super Administrador e recomendada para toda a equipe.">
      <ol className="mb-5 list-decimal space-y-2 pl-5 text-sm text-muted-foreground">
        <li>Instale um aplicativo autenticador (Google Authenticator, Microsoft Authenticator, Authy…).</li>
        <li>Adicione uma conta manualmente com a chave abaixo (tipo: baseada em tempo) ou abra o link no celular.</li>
        <li>Digite o código de 6 dígitos gerado pelo aplicativo.</li>
      </ol>
      <p className="break-all rounded-xl border border-gold/40 bg-card p-3 text-center font-mono text-sm tracking-widest text-gold-bright">{secret.match(/.{1,4}/g)?.join(" ")}</p>
      <p className="mt-2 text-center text-xs"><a href={uri} className="text-gold-bright underline">Abrir no aplicativo autenticador</a></p>
      <form onSubmit={submit} className="mt-5 space-y-4">
        <div>
          <Label htmlFor="mfa-code">Código</Label>
          <Input id="mfa-code" inputMode="numeric" autoComplete="one-time-code" maxLength={6} className="mt-2 h-12 text-center text-lg tracking-[0.4em]"
            value={form.data.code} onChange={(e) => form.setData("code", e.target.value.replace(/\D/g, ""))} />
          <FieldError msg={form.errors.code} />
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing || form.data.code.length !== 6}>Ativar</Button>
      </form>
    </AuthCard>
  );
}
