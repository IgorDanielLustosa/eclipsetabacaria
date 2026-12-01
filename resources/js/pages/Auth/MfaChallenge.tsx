import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError } from "@/components/site/AuthCard";

export default function MfaChallenge() {
  const form = useForm({ code: "" });
  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/verificacao", { onFinish: () => form.reset("code") });
  }
  return (
    <AuthCard title="Código de verificação" subtitle="Digite o código do seu aplicativo autenticador ou um código de recuperação.">
      <form onSubmit={submit} className="space-y-4">
        <div>
          <Label htmlFor="ch-code">Código</Label>
          <Input id="ch-code" autoFocus autoComplete="one-time-code" maxLength={20} className="mt-2 h-12 text-center text-lg tracking-[0.3em]"
            value={form.data.code} onChange={(e) => form.setData("code", e.target.value)} />
          <FieldError msg={form.errors.code} />
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing || !form.data.code}>Verificar</Button>
        <p className="text-center text-sm"><Link href="/sair" method="post" as="button" className="text-muted-foreground hover:text-gold-bright">Sair</Link></p>
      </form>
    </AuthCard>
  );
}
