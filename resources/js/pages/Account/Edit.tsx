import { Link, router, useForm } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { PageHero } from "@/components/site/PageHero";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { FieldError, PasswordInput } from "@/components/site/AuthCard";

type Profile = { name: string; email: string; phone: string | null; birthdate: string | null; cpf: string | null; mfa: boolean; is_staff: boolean; is_customer: boolean };
type Address = { id: number; label: string | null; street: string; number: string; complement: string | null; reference: string | null; zip: string | null; zone_id: string | null; zone: string | null; is_default: boolean };
type Props = { profile: Profile; addresses: Address[]; zones: { id: string; name: string }[]; recoveryCodes: string[] | null };

const blank = { label: "", delivery_zone_id: "", street: "", number: "", complement: "", reference: "", zip: "", is_default: false };

export default function Account({ profile, addresses, zones, recoveryCodes }: Props) {
  const info = useForm({ name: profile.name, phone: profile.phone ?? "" });
  const pass = useForm({ current_password: "", password: "", password_confirmation: "" });
  const sessions = useForm({ password: "" });
  const mfaOff = useForm({ password: "" });
  const [addr, setAddr] = useState<(typeof blank & { id?: number }) | null>(null);
  const [addrErrors, setAddrErrors] = useState<Record<string, string>>({});

  function saveAddress(e: FormEvent) {
    e.preventDefault();
    if (!addr) return;
    const opts = { preserveScroll: true, onSuccess: () => { setAddr(null); setAddrErrors({}); }, onError: (er: Record<string, string>) => setAddrErrors(er) };
    addr.id ? router.put(`/conta/enderecos/${addr.id}`, addr, opts) : router.post("/conta/enderecos", addr, opts);
  }

  return (
    <>
      <PageHero eyebrow="Conta" title="Minha conta" />
      <section className="px-5">
        <div className="mx-auto grid max-w-5xl gap-6 lg:grid-cols-2">
          <form className="glass space-y-4 rounded-2xl border border-border p-5" onSubmit={(e) => { e.preventDefault(); info.put("/conta", { preserveScroll: true }); }}>
            <p className="eyebrow">Dados pessoais</p>
            <div><Label htmlFor="a-name">Nome</Label><Input id="a-name" className="mt-1.5" maxLength={120} value={info.data.name} onChange={(e) => info.setData("name", e.target.value)} /><FieldError msg={info.errors.name} /></div>
            <div><Label htmlFor="a-phone">Telefone</Label><Input id="a-phone" className="mt-1.5" maxLength={20} value={info.data.phone} onChange={(e) => info.setData("phone", e.target.value)} /><FieldError msg={info.errors.phone} /></div>
            <p className="text-xs text-muted-foreground">E-mail: {profile.email}{profile.cpf ? ` · CPF: ${profile.cpf}` : ""}{profile.birthdate ? ` · Nascimento: ${profile.birthdate}` : ""}<br />
              Para corrigir e-mail, CPF ou data de nascimento, fale com a loja (procedimento verificado e registrado).</p>
            <Button type="submit" variant="gold" disabled={info.processing}>Salvar</Button>
          </form>

          <form className="glass space-y-4 rounded-2xl border border-border p-5" onSubmit={(e) => { e.preventDefault(); pass.put("/conta/senha", { preserveScroll: true, onSuccess: () => pass.reset() }); }}>
            <p className="eyebrow">Alterar senha</p>
            <PasswordInput id="cp" label="Senha atual" autoComplete="current-password" value={pass.data.current_password} onChange={(v) => pass.setData("current_password", v)} error={pass.errors.current_password} />
            <PasswordInput id="np" label="Nova senha" autoComplete="new-password" value={pass.data.password} onChange={(v) => pass.setData("password", v)} error={pass.errors.password} />
            <PasswordInput id="np2" label="Confirme a nova senha" autoComplete="new-password" value={pass.data.password_confirmation} onChange={(v) => pass.setData("password_confirmation", v)} />
            <Button type="submit" variant="gold" disabled={pass.processing}>Alterar senha</Button>
          </form>

          {profile.is_customer && (
            <div id="enderecos" className="glass rounded-2xl border border-border p-5 lg:col-span-2">
              <div className="mb-4 flex items-center justify-between">
                <p className="eyebrow">Endereços de entrega</p>
                {!addr && <Button size="sm" variant="goldOutline" onClick={() => setAddr({ ...blank })}><Plus /> Novo endereço</Button>}
              </div>
              {addr && (
                <form onSubmit={saveAddress} className="mb-5 grid gap-3 rounded-xl border border-gold/30 p-4 sm:grid-cols-2">
                  <div><Label>Apelido</Label><Input className="mt-1" maxLength={40} placeholder="Casa, trabalho…" value={addr.label} onChange={(e) => setAddr({ ...addr, label: e.target.value })} /></div>
                  <div><Label>Bairro atendido *</Label>
                    <select className="mt-1 h-9 w-full rounded-md border border-input bg-card px-2 text-sm" value={addr.delivery_zone_id} onChange={(e) => setAddr({ ...addr, delivery_zone_id: e.target.value })}>
                      <option value="">Selecione</option>{zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                    </select><FieldError msg={addrErrors.delivery_zone_id} /></div>
                  <div><Label>Rua *</Label><Input className="mt-1" maxLength={160} value={addr.street} onChange={(e) => setAddr({ ...addr, street: e.target.value })} /><FieldError msg={addrErrors.street} /></div>
                  <div><Label>Número *</Label><Input className="mt-1" maxLength={20} value={addr.number} onChange={(e) => setAddr({ ...addr, number: e.target.value })} /><FieldError msg={addrErrors.number} /></div>
                  <div><Label>Complemento</Label><Input className="mt-1" maxLength={80} value={addr.complement} onChange={(e) => setAddr({ ...addr, complement: e.target.value })} /></div>
                  <div><Label>Ponto de referência</Label><Input className="mt-1" maxLength={120} value={addr.reference} onChange={(e) => setAddr({ ...addr, reference: e.target.value })} /></div>
                  <div><Label>CEP</Label><Input className="mt-1" maxLength={9} value={addr.zip} onChange={(e) => setAddr({ ...addr, zip: e.target.value })} /><FieldError msg={addrErrors.zip} /></div>
                  <label className="flex items-center gap-2 pt-6 text-sm"><input type="checkbox" className="accent-[var(--gold)]" checked={addr.is_default} onChange={(e) => setAddr({ ...addr, is_default: e.target.checked })} /> Endereço padrão</label>
                  <div className="flex gap-2 sm:col-span-2"><Button type="submit" variant="gold">Salvar endereço</Button><Button type="button" variant="ghost" onClick={() => setAddr(null)}>Cancelar</Button></div>
                </form>
              )}
              {!zones.length && <p className="mb-3 text-xs text-muted-foreground">A loja ainda não cadastrou bairros atendidos; use a retirada no local.</p>}
              <ul className="divide-y divide-border text-sm">
                {addresses.map((a) => (
                  <li key={a.id} className="flex items-center justify-between gap-2 py-3">
                    <span>{a.label && <strong className="mr-1">{a.label}:</strong>}{a.street}, {a.number}{a.complement ? ` — ${a.complement}` : ""} · {a.zone}{a.is_default && <span className="ml-1 text-xs text-gold">(padrão)</span>}</span>
                    <span className="flex gap-1">
                      <Button variant="ghost" size="icon" aria-label="Editar" onClick={() => setAddr({ id: a.id, label: a.label ?? "", delivery_zone_id: a.zone_id ?? "", street: a.street, number: a.number, complement: a.complement ?? "", reference: a.reference ?? "", zip: a.zip ?? "", is_default: a.is_default })}><Pencil /></Button>
                      <Button variant="ghost" size="icon" aria-label="Excluir" onClick={() => confirm("Excluir endereço?") && router.delete(`/conta/enderecos/${a.id}`, { preserveScroll: true })}><Trash2 /></Button>
                    </span>
                  </li>
                ))}
                {!addresses.length && <li className="py-2 text-muted-foreground">Nenhum endereço cadastrado.</li>}
              </ul>
            </div>
          )}

          <div className="glass space-y-4 rounded-2xl border border-border p-5">
            <p className="eyebrow">Segurança</p>
            <form className="space-y-3" onSubmit={(e) => { e.preventDefault(); sessions.post("/conta/sessoes", { preserveScroll: true, onSuccess: () => sessions.reset() }); }}>
              <p className="text-sm text-muted-foreground">Encerrar a sessão em todos os outros dispositivos.</p>
              <PasswordInput id="sess" label="Sua senha" autoComplete="current-password" value={sessions.data.password} onChange={(v) => sessions.setData("password", v)} error={sessions.errors.password} />
              <Button type="submit" variant="goldOutline" disabled={sessions.processing}>Encerrar outras sessões</Button>
            </form>
            {profile.is_staff && (
              <div className="border-t border-border pt-4">
                <p className="text-sm">Verificação em duas etapas: <strong className="text-gold-bright">{profile.mfa ? "ativa" : "desativada"}</strong></p>
                {!profile.mfa && <Button asChild variant="gold" size="sm" className="mt-3"><Link href="/conta/2fa">Ativar 2FA</Link></Button>}
                {profile.mfa && (
                  <form className="mt-3 space-y-3" onSubmit={(e) => { e.preventDefault(); mfaOff.delete("/conta/2fa", { preserveScroll: true, onSuccess: () => mfaOff.reset() }); }}>
                    <PasswordInput id="mfaoff" label="Senha para desativar" autoComplete="current-password" value={mfaOff.data.password} onChange={(v) => mfaOff.setData("password", v)} error={mfaOff.errors.password} />
                    <Button type="submit" variant="ghost" size="sm">Desativar 2FA</Button>
                  </form>
                )}
                {recoveryCodes && (
                  <div className="mt-4 rounded-xl border border-gold/40 p-3">
                    <p className="text-xs text-gold">Códigos de recuperação (exibidos uma única vez — guarde em local seguro):</p>
                    <ul className="mt-2 grid grid-cols-2 gap-1 font-mono text-xs">{recoveryCodes.map((c) => <li key={c}>{c}</li>)}</ul>
                  </div>
                )}
              </div>
            )}
          </div>
        </div>
      </section>
    </>
  );
}
