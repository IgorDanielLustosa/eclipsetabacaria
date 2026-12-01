import { Mail, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { ContactMessage } from "@/types";
import { Panel, destroy, submit } from "./Panel";

export function MessagesPanel({ messages, isAdmin }: { messages: ContactMessage[]; isAdmin: boolean }) {
  return (
    <Panel title={`Mensagens recebidas (${messages.filter((m) => !m.read).length} não lidas)`}>
      <ul className="space-y-3">
        {messages.map((m) => (
          <li key={m.id} className={cn("rounded-xl border p-4", m.read ? "border-border" : "border-gold/50 bg-gold/5")}>
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="font-medium text-foreground">{m.name}</p>
                <p className="break-all text-xs text-muted-foreground">
                  <a href={`mailto:${m.email}`} className="hover:text-gold-bright">{m.email}</a>
                  {m.phone && ` · ${m.phone}`}
                </p>
              </div>
              <time className="text-xs text-muted-foreground">{new Date(m.created_at).toLocaleString("pt-BR")}</time>
            </div>
            <p className="mt-3 whitespace-pre-line text-sm text-foreground/90">{m.message}</p>
            <div className="mt-3 flex gap-2">
              <Button variant="goldOutline" size="sm"
                onClick={() => submit("patch", `/admin/messages/${m.id}`, { read: !m.read }, ["messages"])}>
                <Mail /> {m.read ? "Marcar não lida" : "Marcar lida"}
              </Button>
              {isAdmin && (
                <Button variant="ghost" size="sm"
                  onClick={() => destroy(`/admin/messages/${m.id}`, "Excluir esta mensagem definitivamente?", ["messages"])}>
                  <Trash2 /> Excluir
                </Button>
              )}
            </div>
          </li>
        ))}
        {!messages.length && <li className="text-sm text-muted-foreground">Nenhuma mensagem.</li>}
      </ul>
    </Panel>
  );
}
