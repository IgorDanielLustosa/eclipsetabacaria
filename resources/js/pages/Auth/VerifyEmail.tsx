import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError } from "@/components/site/AuthCard";

export default function VerifyEmail() {
  const form = useForm({ email: "" });
  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/confirmar-email");
  }
  return (
    <AuthCard title="Confirme seu e-mail" subtitle="Enviamos um link de confirmação ao se cadastrar. Não chegou? Verifique o spam ou peça um novo link.">
      <form onSubmit={submit} className="space-y-4">
        <div>
          <Label htmlFor="v-email">E-mail cadastrado</Label>
          <Input id="v-email" type="email" autoComplete="email" required maxLength={255} className="mt-2 h-12" value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} />
          <FieldError msg={form.errors.email} />
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>Reenviar link</Button>
        <p className="text-center text-sm"><Link href="/entrar" className="text-muted-foreground hover:text-gold-bright">Voltar ao login</Link></p>
      </form>
    </AuthCard>
  );
}
