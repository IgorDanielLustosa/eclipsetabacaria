import { useState, type ReactNode } from "react";
import { Eye, EyeOff } from "lucide-react";
import { Logo } from "@/components/site/Logo";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

export function AuthCard({ title, subtitle, children, wide = false }: { title: string; subtitle?: ReactNode; children: ReactNode; wide?: boolean }) {
  return (
    <section className="flex min-h-[80vh] items-center justify-center px-5 pb-10 pt-32">
      <div className={`glass w-full ${wide ? "max-w-2xl" : "max-w-md"} rounded-3xl border border-gold/25 p-6 shadow-glow sm:p-8`}>
        <Logo size={72} className="mx-auto" />
        <h1 className="mt-5 text-center text-2xl text-gold-gradient">{title}</h1>
        {subtitle && <p className="mt-2 text-center text-sm text-muted-foreground">{subtitle}</p>}
        <div className="mt-7">{children}</div>
      </div>
    </section>
  );
}

export function FieldError({ msg }: { msg?: string | undefined }) {
  return msg ? <p role="alert" className="mt-1.5 text-xs text-destructive">{msg}</p> : null;
}

/** Campo de senha com botão para mostrar/ocultar. */
export function PasswordInput({ id, label, value, onChange, autoComplete, error }: {
  id: string; label: string; value: string; onChange: (v: string) => void; autoComplete: string; error?: string | undefined;
}) {
  const [show, setShow] = useState(false);
  return (
    <div>
      <Label htmlFor={id}>{label}</Label>
      <div className="relative mt-2">
        <Input id={id} type={show ? "text" : "password"} autoComplete={autoComplete} required maxLength={128}
          className="h-12 pr-12" value={value} onChange={(e) => onChange(e.target.value)} aria-invalid={!!error} />
        <button type="button" onClick={() => setShow((s) => !s)} aria-label={show ? "Ocultar senha" : "Mostrar senha"} aria-pressed={show}
          className="absolute right-2 top-1/2 grid h-9 w-9 -translate-y-1/2 place-items-center rounded-full text-muted-foreground hover:text-gold-bright">
          {show ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
        </button>
      </div>
      <FieldError msg={error} />
    </div>
  );
}
