import { Link, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError, PasswordInput } from "@/components/site/AuthCard";

export default function Login() {
  const form = useForm({ email: "", password: "", remember: false });

  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/entrar", { onFinish: () => form.reset("password") });
  }

  return (
    <AuthCard title="Entrar" subtitle="Acesse sua conta para ver o catálogo e fazer pedidos.">
      <form onSubmit={submit} className="space-y-4" noValidate>
        <div>
          <Label htmlFor="email">E-mail</Label>
          <Input id="email" type="email" autoComplete="email" required maxLength={255} className="mt-2 h-12"
            value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} aria-invalid={!!form.errors.email} />
          <FieldError msg={form.errors.email} />
        </div>
        <PasswordInput id="password" label="Senha" autoComplete="current-password" value={form.data.password}
          onChange={(v) => form.setData("password", v)} error={form.errors.password} />
        <div className="flex items-center justify-between text-sm">
          <label className="flex items-center gap-2 text-muted-foreground">
            <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData("remember", e.target.checked)} className="accent-[var(--gold)]" />
            Manter conectado
          </label>
          <Link href="/esqueci-senha" className="text-gold-bright hover:underline">Esqueci minha senha</Link>
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>
          {form.processing ? "Aguarde..." : "Entrar"}
        </Button>
      </form>
      <div className="mt-6 space-y-2 text-center text-sm text-muted-foreground">
        <p>Não tem conta? <Link href="/cadastro" className="text-gold-bright hover:underline">Cadastre-se</Link> (somente maiores de 18 anos).</p>
        <p><Link href="/confirmar-email" className="hover:text-gold-bright">Não recebeu o e-mail de confirmação?</Link></p>
      </div>
    </AuthCard>
  );
}
