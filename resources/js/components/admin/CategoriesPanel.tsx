import { useState } from "react";
import { Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import type { Category } from "@/types";
import { Panel, destroy, submit } from "./Panel";

export function CategoriesPanel({ cats }: { cats: Category[] }) {
  const [name, setName] = useState("");
  const [desc, setDesc] = useState("");

  function add() {
    submit("post", "/admin/categories", { name, description: desc }, ["categories"], {
      onSuccess: () => {
        setName("");
        setDesc("");
      },
    });
  }
  function update(c: Category, patch: Partial<Category>) {
    submit("put", `/admin/categories/${c.id}`, { name: c.name, description: c.description, ...patch }, ["categories"]);
  }

  return (
    <Panel title="Categorias de acessórios permitidos">
      <div className="grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
        <Input placeholder="Nome" value={name} maxLength={80} onChange={(e) => setName(e.target.value)} aria-label="Nome da categoria" />
        <Input placeholder="Descrição (opcional)" value={desc} maxLength={500} onChange={(e) => setDesc(e.target.value)} aria-label="Descrição" />
        <Button variant="gold" onClick={add}>Adicionar</Button>
      </div>
      <ul className="mt-6 divide-y divide-border">
        {cats.map((c) => (
          <li key={c.id} className="grid gap-2 py-3 sm:grid-cols-[1fr_2fr_auto]">
            <Input defaultValue={c.name} maxLength={80} aria-label="Nome"
              onBlur={(e) => e.target.value.trim() && e.target.value !== c.name && update(c, { name: e.target.value.trim() })} />
            <Input defaultValue={c.description ?? ""} maxLength={500} aria-label="Descrição"
              onBlur={(e) => e.target.value !== (c.description ?? "") && update(c, { description: e.target.value.trim() || null })} />
            <Button variant="ghost" size="icon" aria-label="Excluir"
              onClick={() => destroy(`/admin/categories/${c.id}`, "Excluir esta categoria? Os produtos ficarão sem categoria.", ["categories"])}>
              <Trash2 />
            </Button>
          </li>
        ))}
        {!cats.length && <li className="py-4 text-sm text-muted-foreground">Nenhuma categoria.</li>}
      </ul>
    </Panel>
  );
}
