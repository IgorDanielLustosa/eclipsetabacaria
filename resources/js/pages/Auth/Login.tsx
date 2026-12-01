import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Logo } from "@/components/site/Logo";

export default function Login() {
  const form = useForm({ email: "", password: "", remember: false });

  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/auth", { onFinish: () => form.reset("password") });
  }

  return (
    <section className="flex min-h-[80vh] items-center justify-center px-5 pb-10 pt-32">
      <div className="glass w-full max-w-md rounded-3xl border border-gold/25 p-8 shadow-glow">
        <Logo size={80} className="mx-auto" />
        <h1 className="mt-6 text-center text-2xl text-gold-gradient">Área restrita</h1>
        <p className="mt-2 text-center text-sm text-muted-foreground">Entre com sua conta administrativa.</p>
        <form onSubmit={submit} className="mt-8 space-y-4">
          <div>
            <Label htmlFor="email">E-mail</Label>
            <Input id="email" name="email" type="email" autoComplete="email" required maxLength={255}
              className="mt-2 h-12" value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} />
          </div>
          <div>
            <Label htmlFor="password">Senha</Label>
            <Input id="password" name="password" type="password" autoComplete="current-password" required maxLength={72}
              className="mt-2 h-12" value={form.data.password} onChange={(e) => form.setData("password", e.target.value)} />
          </div>
          <label className="flex items-center gap-2 text-sm text-muted-foreground">
            <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData("remember", e.target.checked)}
              className="accent-[var(--gold)]" />
            Manter conectado
          </label>
          {(form.errors.email || form.errors.password) && (
            <p role="alert" className="text-sm text-destructive">{form.errors.email || form.errors.password}</p>
          )}
          <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>
            {form.processing ? "Aguarde..." : "Entrar"}
          </Button>
        </form>
        <p className="mt-6 text-center text-xs text-muted-foreground">
          Contas de acesso são criadas por um administrador no painel.
        </p>
      </div>
    </section>
  );
}
