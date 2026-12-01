import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError } from "@/components/site/AuthCard";

export default function ForgotPassword() {
  const form = useForm({ email: "" });
  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/esqueci-senha");
  }
  return (
    <AuthCard title="Recuperar senha" subtitle="Informe seu e-mail. Se houver uma conta, enviaremos um link de redefinição.">
      <form onSubmit={submit} className="space-y-4">
        <div>
          <Label htmlFor="f-email">E-mail</Label>
          <Input id="f-email" type="email" autoComplete="email" required maxLength={255} className="mt-2 h-12" value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} />
          <FieldError msg={form.errors.email} />
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>Enviar link</Button>
        <p className="text-center text-sm"><Link href="/entrar" className="text-muted-foreground hover:text-gold-bright">Voltar ao login</Link></p>
      </form>
    </AuthCard>
  );
}
