import { router } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import { KeyRound, Pencil, Plus, ShieldBan, UserCog } from "lucide-react";
import { adminLayout, PageTitle, Pagination } from "@/layouts/AdminLayout";
import { submit } from "@/components/admin/Panel";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { dateTime } from "@/lib/auth";
import { cn } from "@/lib/utils";
import type { Paginated } from "@/types";

type U = { id: number; name: string; email: string; phone: string | null; cpf: string | null; status: string; status_label: string;
  roles: { slug: string; name: string; store_id: number | null }[]; last_login_at: string | null; mfa: boolean; is_self: boolean };
type Perm = { key: string; module: string; description: string };
type Abilities = { create: boolean; update: boolean; suspend: boolean; delete: boolean; manage: boolean; super: boolean; staff: boolean; customers: boolean; promote: boolean };
type PromoRole = { slug: string; name: string; permissions: string[] };
type Props = { users: Paginated<U>; filters: { q: string; tipo: string; status: string | null }; assignableRoles: { slug: string; name: string }[];
  permissions: Perm[]; statuses: Record<string, string>; abilities: Abilities; promotableRoles: PromoRole[] };
type Modal = { kind: "create" } | { kind: "edit" | "roles" | "perms" | "status" | "birth" | "promote"; user: U } | null;

export default function Users({ users, filters, assignableRoles, permissions, statuses, abilities, promotableRoles }: Props) {
  const [modal, setModal] = useState<Modal>(null);
  const [q, setQ] = useState(filters.q);
  const go = (patch: Record<string, string | undefined>) => router.get("/admin/usuarios", { ...filters, q, ...patch }, { preserveState: true });
  const close = () => setModal(null);

  return (
    <>
      <PageTitle title="Usuários">
        {abilities.create && filters.tipo === "equipe" && <Button variant="gold" size="sm" onClick={() => setModal({ kind: "create" })}><Plus /> Novo usuário da equipe</Button>}
      </PageTitle>
      <div className="mb-4 flex flex-wrap gap-2">
        {abilities.staff && <Button size="sm" variant={filters.tipo === "equipe" ? "gold" : "goldOutline"} onClick={() => go({ tipo: "equipe", status: undefined })}>Equipe</Button>}
        {abilities.customers && <Button size="sm" variant={filters.tipo === "clientes" ? "gold" : "goldOutline"} onClick={() => go({ tipo: "clientes", status: undefined })}>Clientes</Button>}
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); go({}); }} className="flex gap-2">
          <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Nome ou e-mail" maxLength={80} className="w-56" aria-label="Buscar" />
          <Button type="submit" size="sm" variant="ghost">Buscar</Button>
        </form>
        <select aria-label="Status" value={filters.status ?? ""} onChange={(e) => go({ status: e.target.value || undefined })} className="rounded-md border border-input bg-card px-2 text-sm">
          <option value="">Todos os status</option>
          <option value="pending_verification">Aguardando verificação</option>
          {Object.entries(statuses).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
        </select>
      </div>

      <div className="glass overflow-x-auto rounded-2xl border border-border">
        <table className="w-full min-w-[760px] text-left text-sm">
          <thead className="text-xs uppercase tracking-[0.12em] text-gold"><tr><th className="p-3">Usuário</th><th>Perfis</th><th>Status</th><th>Último acesso</th><th className="text-right pr-3">Ações</th></tr></thead>
          <tbody className="divide-y divide-border">
            {users.data.map((u) => (
              <tr key={u.id}>
                <td className="p-3"><p className="text-foreground">{u.name} {u.is_self && <span className="text-xs text-gold">(você)</span>}</p><p className="text-xs text-muted-foreground">{u.email}{u.cpf ? ` · CPF ${u.cpf}` : ""}{u.phone ? ` · ${u.phone}` : ""}{u.mfa ? " · 2FA" : ""}</p></td>
                <td className="text-xs">{u.roles.map((r) => `${r.name}${r.store_id ? ` (loja ${r.store_id})` : ""}`).join(", ") || "—"}</td>
                <td><span className={cn("rounded-full px-2 py-0.5 text-xs", u.status === "active" ? "bg-gold/15 text-gold-bright" : "bg-destructive/20 text-destructive")}>{u.status_label}</span></td>
                <td className="text-xs text-muted-foreground">{u.last_login_at ? dateTime(u.last_login_at) : "—"}</td>
                <td className="pr-3 text-right">
                  {!u.is_self && (
                    <div className="flex justify-end gap-1">
                      {abilities.update && filters.tipo === "equipe" && <Button variant="ghost" size="icon" aria-label="Editar" onClick={() => setModal({ kind: "edit", user: u })}><Pencil /></Button>}
                      {abilities.update && filters.tipo === "equipe" && <Button variant="ghost" size="icon" aria-label="Perfis" onClick={() => setModal({ kind: "roles", user: u })}><UserCog /></Button>}
                      {abilities.manage && filters.tipo === "equipe" && <Button variant="ghost" size="icon" aria-label="Permissões individuais" onClick={() => setModal({ kind: "perms", user: u })}><KeyRound /></Button>}
                      {(abilities.suspend || abilities.delete) && <Button variant="ghost" size="icon" aria-label="Status da conta" onClick={() => setModal({ kind: "status", user: u })}><ShieldBan /></Button>}
                      {abilities.promote && filters.tipo === "clientes" && promotableRoles.length > 0 && <Button variant="goldOutline" size="sm" onClick={() => setModal({ kind: "promote", user: u })}>Tornar membro da equipe</Button>}
                      {abilities.super && <Button variant="ghost" size="sm" onClick={() => setModal({ kind: "birth", user: u })}>Nascimento</Button>}
                    </div>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {!users.data.length && <p className="p-6 text-sm text-muted-foreground">Nenhum usuário encontrado.</p>}
      </div>
      <Pagination links={users.links} />

      <Dialog open={!!modal} onOpenChange={(o) => !o && close()}>
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
          {modal?.kind === "create" && <CreateForm roles={assignableRoles} onDone={close} />}
          {modal?.kind === "edit" && <EditForm user={modal.user} onDone={close} />}
          {modal?.kind === "roles" && <RolesForm user={modal.user} roles={assignableRoles} onDone={close} />}
          {modal?.kind === "perms" && <PermsForm user={modal.user} permissions={permissions} onDone={close} />}
          {modal?.kind === "status" && <StatusForm user={modal.user} statuses={statuses} onDone={close} />}
          {modal?.kind === "birth" && <BirthForm user={modal.user} onDone={close} />}
          {modal?.kind === "promote" && <PromoteForm user={modal.user} roles={promotableRoles} onDone={close} />}
        </DialogContent>
      </Dialog>
    </>
  );
}
Users.layout = adminLayout;

function Head({ title, desc }: { title: string; desc?: string }) {
  return <DialogHeader><DialogTitle className="text-gold-gradient">{title}</DialogTitle><DialogDescription>{desc ?? " "}</DialogDescription></DialogHeader>;
}
function Field({ id, label, ...rest }: { id: string; label: string } & React.ComponentProps<typeof Input>) {
  return <div><Label htmlFor={id}>{label}</Label><Input id={id} className="mt-1.5" {...rest} /></div>;
}

function CreateForm({ roles, onDone }: { roles: { slug: string; name: string }[]; onDone: () => void }) {
  const [f, setF] = useState({ name: "", email: "", phone: "", role: roles[roles.length - 1]?.slug ?? "", password: "" });
  return (
    <div className="space-y-3">
      <Head title="Novo usuário da equipe" desc="Vinculado à loja ativa. Informe uma senha provisória; o usuário deve trocá-la no primeiro acesso." />
      <Field id="c-name" label="Nome" value={f.name} maxLength={120} onChange={(e) => setF({ ...f, name: e.target.value })} />
      <Field id="c-email" label="E-mail" type="email" value={f.email} maxLength={255} onChange={(e) => setF({ ...f, email: e.target.value })} />
      <Field id="c-phone" label="Telefone" value={f.phone} maxLength={20} onChange={(e) => setF({ ...f, phone: e.target.value })} />
      <div><Label>Perfil</Label>
        <select className="mt-1.5 h-9 w-full rounded-md border border-input bg-card px-2 text-sm" value={f.role} onChange={(e) => setF({ ...f, role: e.target.value })}>
          {roles.map((r) => <option key={r.slug} value={r.slug}>{r.name}</option>)}
        </select></div>
      <Field id="c-pass" label="Senha provisória (10+ caracteres, maiúscula, minúscula e número)" type="password" autoComplete="new-password" value={f.password} maxLength={128} onChange={(e) => setF({ ...f, password: e.target.value })} />
      <Button variant="gold" className="w-full" onClick={() => submit("post", "/admin/usuarios", f, { onSuccess: onDone })}>Criar usuário</Button>
    </div>
  );
}

function EditForm({ user, onDone }: { user: U; onDone: () => void }) {
  const [f, setF] = useState({ name: user.name, phone: user.phone ?? "", password: "" });
  return (
    <div className="space-y-3">
      <Head title={`Editar ${user.email}`} />
      <Field id="e-name" label="Nome" value={f.name} maxLength={120} onChange={(e) => setF({ ...f, name: e.target.value })} />
      <Field id="e-phone" label="Telefone" value={f.phone} maxLength={20} onChange={(e) => setF({ ...f, phone: e.target.value })} />
      <Field id="e-pass" label="Nova senha (opcional)" type="password" autoComplete="new-password" value={f.password} maxLength={128} onChange={(e) => setF({ ...f, password: e.target.value })} />
      <Button variant="gold" className="w-full" onClick={() => submit("put", `/admin/usuarios/${user.id}`, f, { onSuccess: onDone })}>Salvar</Button>
    </div>
  );
}

function RolesForm({ user, roles, onDone }: { user: U; roles: { slug: string; name: string }[]; onDone: () => void }) {
  const [sel, setSel] = useState<string[]>(user.roles.map((r) => r.slug).filter((s) => roles.some((r) => r.slug === s)));
  const [reason, setReason] = useState("");
  return (
    <div className="space-y-3">
      <Head title={`Perfis de ${user.name}`} desc="Somente perfis abaixo do seu nível podem ser atribuídos. As sessões do usuário serão encerradas." />
      {roles.map((r) => (
        <label key={r.slug} className="flex items-center gap-2 text-sm">
          <input type="checkbox" className="accent-[var(--gold)]" checked={sel.includes(r.slug)} onChange={(e) => setSel(e.target.checked ? [...sel, r.slug] : sel.filter((s) => s !== r.slug))} /> {r.name}
        </label>
      ))}
      <Field id="r-reason" label="Motivo (registrado na auditoria)" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} />
      <Button variant="gold" className="w-full" onClick={() => submit("put", `/admin/usuarios/${user.id}/perfis`, { roles: sel, reason }, { onSuccess: onDone })}>Salvar perfis</Button>
    </div>
  );
}

function PermsForm({ user, permissions, onDone }: { user: U; permissions: Perm[]; onDone: () => void }) {
  const [state, setState] = useState<Record<string, "grant" | "revoke" | "">>({});
  const [loaded, setLoaded] = useState(false);
  const [reason, setReason] = useState("");
  if (!loaded) {
    setLoaded(true);
    fetch(`/admin/usuarios/${user.id}/permissoes`, { headers: { Accept: "application/json" }, credentials: "same-origin" })
      .then((r) => r.json())
      .then((d: { grants: string[]; revokes: string[] }) => {
        const s: Record<string, "grant" | "revoke"> = {};
        d.grants.forEach((k) => (s[k] = "grant"));
        d.revokes.forEach((k) => (s[k] = "revoke"));
        setState(s);
      });
  }
  const modules = [...new Set(permissions.map((p) => p.module))];
  return (
    <div className="space-y-3">
      <Head title={`Permissões individuais — ${user.name}`} desc="Exceções ao perfil, válidas na loja ativa. Você só pode delegar permissões que possui." />
      {modules.map((m) => (
        <div key={m}>
          <p className="eyebrow mb-1">{m}</p>
          {permissions.filter((p) => p.module === m).map((p) => (
            <div key={p.key} className="flex items-center justify-between gap-2 py-1 text-xs">
              <span title={p.key}>{p.description}</span>
              <select aria-label={p.key} value={state[p.key] ?? ""} onChange={(e) => setState({ ...state, [p.key]: e.target.value as "grant" | "revoke" | "" })} className="rounded border border-input bg-card px-1 py-0.5">
                <option value="">Padrão do perfil</option><option value="grant">Conceder</option><option value="revoke">Revogar</option>
              </select>
            </div>
          ))}
        </div>
      ))}
      <Field id="p-reason" label="Motivo (obrigatório)" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} />
      <Button variant="gold" className="w-full" disabled={!reason.trim()} onClick={() => submit("put", `/admin/usuarios/${user.id}/permissoes`, {
        grants: Object.keys(state).filter((k) => state[k] === "grant"), revokes: Object.keys(state).filter((k) => state[k] === "revoke"), reason,
      }, { onSuccess: onDone })}>Salvar permissões</Button>
    </div>
  );
}

function StatusForm({ user, statuses, onDone }: { user: U; statuses: Record<string, string>; onDone: () => void }) {
  const [status, setStatus] = useState(user.status === "pending_verification" ? "active" : user.status);
  const [reason, setReason] = useState("");
  return (
    <div className="space-y-3">
      <Head title={`Status da conta — ${user.name}`} desc="Contas não ativas perdem o acesso imediatamente (sessões encerradas)." />
      <select className="h-9 w-full rounded-md border border-input bg-card px-2 text-sm" value={status} onChange={(e) => setStatus(e.target.value)}>
        {Object.entries(statuses).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
      </select>
      <Field id="s-reason" label="Motivo (obrigatório)" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} />
      <Button variant="gold" className="w-full" disabled={!reason.trim()} onClick={() => submit("put", `/admin/usuarios/${user.id}/status`, { status, reason }, { onSuccess: onDone })}>Aplicar</Button>
    </div>
  );
}

function PromoteForm({ user, roles, onDone }: { user: U; roles: PromoRole[]; onDone: () => void }) {
  const [role, setRole] = useState("");
  const [reason, setReason] = useState("");
  const selected = roles.find((r) => r.slug === role);
  return (
    <div className="space-y-3">
      <Head title="Tornar membro da equipe" desc={`${user.name} (${user.email}) deixará de ser cliente e passará à equipe da loja ativa. Nome, CPF, e-mail, senha, endereços e pedidos são mantidos.`} />
      <div><Label htmlFor="pr-role">Cargo (obrigatório)</Label>
        <select id="pr-role" required className="mt-1.5 h-9 w-full rounded-md border border-input bg-card px-2 text-sm" value={role} onChange={(e) => setRole(e.target.value)}>
          <option value="">Selecione um cargo</option>
          {roles.map((r) => <option key={r.slug} value={r.slug}>{r.name}</option>)}
        </select></div>
      {selected && (
        <div className="rounded-lg border border-border p-3 text-xs">
          <p className="eyebrow mb-1">Permissões do cargo {selected.name}</p>
          <ul className="list-disc space-y-0.5 pl-4 text-muted-foreground">{selected.permissions.map((p) => <li key={p}>{p}</li>)}</ul>
        </div>
      )}
      <Field id="pr-reason" label="Motivo (opcional, registrado na auditoria)" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} />
      <div className="flex gap-2">
        <Button variant="ghost" className="flex-1" onClick={onDone}>Cancelar</Button>
        <Button variant="gold" className="flex-1" disabled={!role} onClick={() => submit("put", `/admin/usuarios/${user.id}/promover`, { role, reason }, { onSuccess: onDone })}>Confirmar promoção</Button>
      </div>
    </div>
  );
}

function BirthForm({ user, onDone }: { user: U; onDone: () => void }) {
  const [birthdate, setBirthdate] = useState("");
  const [reason, setReason] = useState("");
  return (
    <div className="space-y-3">
      <Head title={`Corrigir data de nascimento — ${user.name}`} desc="Procedimento excepcional, com justificativa e registro na auditoria. Clientes continuam obrigados a ter 18+." />
      <Field id="b-date" label="Data de nascimento" type="date" value={birthdate} onChange={(e) => setBirthdate(e.target.value)} />
      <Field id="b-reason" label="Justificativa (mín. 10 caracteres)" value={reason} maxLength={255} onChange={(e) => setReason(e.target.value)} />
      <Button variant="gold" className="w-full" disabled={!birthdate || reason.trim().length < 10} onClick={() => submit("put", `/admin/usuarios/${user.id}/nascimento`, { birthdate, reason }, { onSuccess: onDone })}>Corrigir</Button>
    </div>
  );
}
