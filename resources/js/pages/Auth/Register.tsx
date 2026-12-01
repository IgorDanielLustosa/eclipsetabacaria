import { Link, useForm } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { AuthCard, FieldError, PasswordInput } from "@/components/site/AuthCard";
import { formatCpf, isValidCpf } from "@/lib/cpf";

/** Data máxima de nascimento (hoje − 18 anos): só uma ajuda visual; o servidor recalcula a idade. */
function maxBirthdate() {
  const d = new Date();
  d.setFullYear(d.getFullYear() - 18);
  return d.toISOString().slice(0, 10);
}

const Req = () => <span className="text-gold" aria-hidden> *</span>;

export default function Register() {
  const form = useForm({
    name: "", cpf: "", email: "", phone: "", birthdate: "", password: "", password_confirmation: "",
    age_confirmation: false, terms: false, privacy: false, website: "",
  });
  const err = form.errors as Record<string, string | undefined>;
  const [cpfTouched, setCpfTouched] = useState(false);
  const cpfLocalError = cpfTouched && form.data.cpf && !isValidCpf(form.data.cpf) ? "CPF inválido. Confira os números digitados." : undefined;

  function submit(e: FormEvent) {
    e.preventDefault();
    form.post("/cadastro", { onFinish: () => form.reset("password", "password_confirmation") });
  }
  const text = (key: "name" | "email" | "phone", label: string, type: string, autoComplete: string, max: number, required = true) => (
    <div>
      <Label htmlFor={`r-${key}`}>{label}{required && <Req />}</Label>
      <Input id={`r-${key}`} type={type} autoComplete={autoComplete} required={required} maxLength={max} className="mt-2 h-12"
        value={form.data[key]} onChange={(e) => form.setData(key, e.target.value)} aria-invalid={!!err[key]} />
      <FieldError msg={err[key]} />
    </div>
  );
  const check = (key: "age_confirmation" | "terms" | "privacy", label: React.ReactNode) => (
    <div>
      <label className="flex items-start gap-3 text-sm">
        <input type="checkbox" className="mt-0.5 accent-[var(--gold)]" checked={form.data[key]} onChange={(e) => form.setData(key, e.target.checked)} required />
        <span>{label}</span>
      </label>
      <FieldError msg={err[key]} />
    </div>
  );

  return (
    <AuthCard wide title="Criar conta" subtitle="Cadastro exclusivo para maiores de 18 anos. O catálogo é liberado após confirmar o e-mail e entrar.">
      <form onSubmit={submit} className="space-y-4" noValidate>
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="sm:col-span-2">{text("name", "Nome completo", "text", "name", 120)}</div>
          <div>
            <Label htmlFor="r-cpf">CPF<Req /></Label>
            <Input id="r-cpf" inputMode="numeric" autoComplete="off" required maxLength={14} placeholder="000.000.000-00" className="mt-2 h-12"
              value={form.data.cpf} onChange={(e) => form.setData("cpf", formatCpf(e.target.value))} onBlur={() => setCpfTouched(true)}
              aria-invalid={!!(err.cpf || cpfLocalError)} />
            <FieldError msg={err.cpf ?? cpfLocalError} />
          </div>
          <div>
            <Label htmlFor="r-birthdate">Data de nascimento<Req /></Label>
            <Input id="r-birthdate" type="date" required max={maxBirthdate()} min="1900-01-01" className="mt-2 h-12"
              value={form.data.birthdate} onChange={(e) => form.setData("birthdate", e.target.value)} aria-invalid={!!err.birthdate} />
            <FieldError msg={err.birthdate} />
          </div>
          {text("email", "E-mail", "email", "email", 255)}
          {text("phone", "Telefone com DDD (opcional)", "tel", "tel", 20, false)}
          <PasswordInput id="r-password" label="Senha *" autoComplete="new-password" value={form.data.password} onChange={(v) => form.setData("password", v)} error={err.password} />
          <PasswordInput id="r-password2" label="Confirme a senha *" autoComplete="new-password" value={form.data.password_confirmation} onChange={(v) => form.setData("password_confirmation", v)} />
        </div>
        <p className="text-xs text-muted-foreground">A senha deve ter pelo menos 10 caracteres, com letras maiúsculas, minúsculas e números. Campos com * são obrigatórios.</p>
        <div aria-hidden className="absolute -left-[9999px] h-0 w-0 overflow-hidden">
          <label>Website<input tabIndex={-1} autoComplete="off" value={form.data.website} onChange={(e) => form.setData("website", e.target.value)} /></label>
        </div>
        <div className="space-y-3 rounded-2xl border border-border p-4">
          {check("age_confirmation", <strong>Confirmo que tenho 18 anos ou mais.</strong>)}
          {check("terms", <>Li e aceito os <a href="/termos" target="_blank" className="text-gold-bright underline">Termos de Uso</a>.</>)}
          {check("privacy", <>Li e aceito a <a href="/privacidade" target="_blank" className="text-gold-bright underline">Política de Privacidade</a>.</>)}
        </div>
        <Button type="submit" variant="gold" size="lg" className="w-full" disabled={form.processing}>
          {form.processing ? "Enviando..." : "Criar conta"}
        </Button>
        <p className="text-center text-sm text-muted-foreground">Já tem conta? <Link href="/entrar" className="text-gold-bright hover:underline">Entrar</Link></p>
      </form>
    </AuthCard>
  );
}
