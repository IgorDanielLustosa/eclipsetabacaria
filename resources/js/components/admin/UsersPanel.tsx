import { useState } from "react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import type { Role, StaffUser } from "@/types";
import { Panel, destroy, submit } from "./Panel";

const ROLES: Record<string, string> = { admin: "Administrador", editor: "Editor", none: "Sem acesso" };
type Draft = { id?: number; name: string; email: string; role: Role | "none"; password: string };

export function UsersPanel({ users }: { users: StaffUser[] }) {
  const [draft, setDraft] = useState<Draft | null>(null);
  const [busy, setBusy] = useState(false);

  function save() {
    if (!draft) return;
    setBusy(true);
    const data = { ...draft, role: draft.role === "none" ? "" : draft.role };
    submit(draft.id ? "put" : "post", draft.id ? `/admin/users/${draft.id}` : "/admin/users", data, ["users"], {
      onSuccess: () => setDraft(null),
      onFinish: () => setBusy(false),
    });
  }

  return (
    <Panel
      title="Usuários do painel"
      action={
        <Button variant="gold" size="sm" onClick={() => setDraft({ name: "", email: "", role: "editor", password: "" })}>
          <Plus /> Novo usuário
        </Button>
      }
    >
      <p className="mb-5 text-xs text-muted-foreground">
        Editores gerenciam conteúdo e mensagens. Administradores também excluem mensagens, veem o registro de
        atividades e gerenciam usuários.
      </p>
      <ul className="divide-y divide-border">
        {users.map((u) => (
          <li key={u.id} className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 py-3">
            <div className="min-w-0">
              <p className="truncate text-foreground">{u.name}</p>
              <p className="truncate text-xs text-muted-foreground">
                {u.email} · {ROLES[u.role ?? "none"]}
                {u.last_login_at && ` · último acesso ${new Date(u.last_login_at).toLocaleString("pt-BR")}`}
              </p>
            </div>
            <div className="flex gap-1">
              <Button variant="ghost" size="icon" aria-label="Editar"
                onClick={() => setDraft({ id: u.id, name: u.name, email: u.email, role: u.role ?? "none", password: "" })}>
                <Pencil />
              </Button>
              <Button variant="ghost" size="icon" aria-label="Excluir"
                onClick={() => destroy(`/admin/users/${u.id}`, `Excluir o usuário ${u.email}?`, ["users"])}>
                <Trash2 />
              </Button>
            </div>
          </li>
        ))}
      </ul>
      <Dialog open={!!draft} onOpenChange={(o) => !o && setDraft(null)}>
        <DialogContent className="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle className="text-gold-gradient">{draft?.id ? "Editar usuário" : "Novo usuário"}</DialogTitle>
            <DialogDescription className="sr-only">Formulário de usuário</DialogDescription>
          </DialogHeader>
          {draft && (
            <div className="space-y-4">
              <div>
                <Label htmlFor="u-name">Nome</Label>
                <Input id="u-name" className="mt-1.5" maxLength={100} value={draft.name}
                  onChange={(e) => setDraft({ ...draft, name: e.target.value })} />
              </div>
              <div>
                <Label htmlFor="u-email">E-mail</Label>
                <Input id="u-email" type="email" className="mt-1.5" maxLength={255} value={draft.email}
                  onChange={(e) => setDraft({ ...draft, email: e.target.value })} />
              </div>
              <div>
                <Label>Nível de acesso</Label>
                <Select value={draft.role} onValueChange={(v) => setDraft({ ...draft, role: v as Draft["role"] })}>
                  <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {Object.entries(ROLES).map(([k, v]) => <SelectItem key={k} value={k}>{v}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label htmlFor="u-pass">{draft.id ? "Nova senha (opcional)" : "Senha"}</Label>
                <Input id="u-pass" type="password" autoComplete="new-password" className="mt-1.5" maxLength={72}
                  value={draft.password} onChange={(e) => setDraft({ ...draft, password: e.target.value })} />
                <p className="mt-1 text-xs text-muted-foreground">Mínimo de 10 caracteres, com letras e números.</p>
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <Button variant="ghost" onClick={() => setDraft(null)}>Cancelar</Button>
                <Button variant="gold" onClick={save} disabled={busy}>{busy ? "Salvando..." : "Salvar"}</Button>
              </div>
            </div>
          )}
        </DialogContent>
      </Dialog>
    </Panel>
  );
}
