import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError, PasswordInput } from "@/components/site/AuthCard";

export default function ResetPassword({ token, email }: { token: string; email: string }) {
  const form = useForm({ token, email, password: "", password_confirmation: "" });
  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/redefinir-senha", { onFinish: () => form.reset("password", "password_confirmation") });
  }
  return (
    <AuthCard title="Nova senha" subtitle="O link vale por tempo limitado e pode ser usado uma única vez.">
      <form onSubmit={submit} className="space-y-4">
        <div>
          <Label htmlFor="rp-email">E-mail</Label>
          <Input id="rp-email" type="email" autoComplete="email" required className="mt-2 h-12" value={form.data.email} onChange={(e) => form.setData("email", e.target.value)} />
          <FieldError msg={form.errors.email} />
        </div>
        <PasswordInput id="rp-pass" label="Nova senha" autoComplete="new-password" value={form.data.password} onChange={(v) => form.setData("password", v)} error={form.errors.password} />
        <PasswordInput id="rp-pass2" label="Confirme a nova senha" autoComplete="new-password" value={form.data.password_confirmation} onChange={(v) => form.setData("password_confirmation", v)} />
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>Redefinir senha</Button>
      </form>
    </AuthCard>
  );
}
