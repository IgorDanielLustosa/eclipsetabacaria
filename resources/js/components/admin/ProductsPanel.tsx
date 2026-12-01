import { useState } from "react";
import { toast } from "sonner";
import { Pencil, Plus, Trash2, Upload } from "lucide-react";
import { ProductImage } from "@/components/site/ProductCard";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Switch } from "@/components/ui/switch";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { money } from "@/lib/auth";
import { slugify } from "@/lib/site";
import type { Addon, AdminProduct, Category, LegalStatus, Variation } from "@/types";
import { Panel, destroy, submit } from "./Panel";

const STATUS: Record<LegalStatus, string> = { pending: "Pendente de revisão", approved: "Aprovado", rejected: "Reprovado" };

type Draft = {
  id?: string; name: string; slug: string; short_description: string; description: string; category_id: string | null;
  legal_status: LegalStatus; published: boolean; price: string; stock: string; image: string | null; file: File | null;
  remove_image: boolean; variations: Variation[]; addons: Addon[];
};
const empty: Draft = {
  name: "", slug: "", short_description: "", description: "", category_id: null, legal_status: "pending", published: false,
  price: "", stock: "", image: null, file: null, remove_image: false, variations: [], addons: [],
};
type Abilities = { create: boolean; update: boolean; delete: boolean };

export function ProductsPanel({ products, cats, abilities }: { products: AdminProduct[]; cats: Category[]; abilities: Abilities }) {
  const [draft, setDraft] = useState<Draft | null>(null);
  const [busy, setBusy] = useState(false);

  function pick(file: File) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return toast.error("Use JPG, PNG ou WEBP.");
    if (file.size > 5 * 1024 * 1024) return toast.error("Imagem acima de 5 MB.");
    setDraft((d) => d && { ...d, file, image: URL.createObjectURL(file), remove_image: false });
  }

  function save() {
    if (!draft) return;
    const fd = new FormData();
    for (const k of ["name", "slug", "short_description", "description", "legal_status", "price", "stock"] as const) fd.append(k, String(draft[k] ?? ""));
    fd.append("category_id", draft.category_id ?? "");
    fd.append("published", draft.published ? "1" : "0");
    fd.append("remove_image", draft.remove_image ? "1" : "0");
    draft.variations.forEach((v, i) => {
      if (v.id) fd.append(`variations[${i}][id]`, String(v.id));
      fd.append(`variations[${i}][name]`, v.name);
      fd.append(`variations[${i}][price]`, String(v.price).replace(",", "."));
      fd.append(`variations[${i}][stock]`, v.stock == null ? "" : String(v.stock));
      fd.append(`variations[${i}][active]`, v.active ? "1" : "0");
    });
    draft.addons.forEach((a, i) => {
      if (a.id) fd.append(`addons[${i}][id]`, String(a.id));
      fd.append(`addons[${i}][name]`, a.name);
      fd.append(`addons[${i}][price]`, String(a.price).replace(",", "."));
      fd.append(`addons[${i}][active]`, a.active ? "1" : "0");
    });
    if (draft.file) fd.append("image", draft.file);
    setBusy(true);
    submit("post", draft.id ? `/admin/produtos/${draft.id}` : "/admin/produtos", fd, { onSuccess: () => setDraft(null), onFinish: () => setBusy(false) });
  }

  const edit = (p: AdminProduct): Draft => ({
    id: p.id, name: p.name, slug: p.slug, short_description: p.short_description ?? "", description: p.description ?? "",
    category_id: p.category_id, legal_status: p.legal_status, published: p.published, price: String(p.price), stock: p.stock == null ? "" : String(p.stock),
    image: p.image, file: null, remove_image: false, variations: p.variations, addons: p.addons,
  });

  return (
    <Panel title="Produtos" action={abilities.create && <Button variant="gold" size="sm" onClick={() => setDraft({ ...empty })}><Plus /> Novo produto</Button>}>
      <p className="mb-5 rounded-xl border border-gold/30 bg-gold/5 p-4 text-xs text-muted-foreground">
        Cadastre somente acessórios e produtos cuja venda e divulgação on-line sejam permitidas. Não cadastre produtos fumígenos
        derivados do tabaco nem cigarros eletrônicos. Produtos com classificação jurídica pendente ou reprovada não podem ser publicados —
        a regra é aplicada no servidor e no banco de dados. O catálogo só é visível para clientes 18+ verificados e logados.
      </p>
      <ul className="divide-y divide-border">
        {products.map((p) => (
          <li key={p.id} className="grid grid-cols-[56px_minmax(0,1fr)_auto] items-center gap-3 py-3">
            <ProductImage src={p.image} alt="" className="h-14 w-14 rounded-lg object-cover" />
            <div className="min-w-0">
              <p className="truncate text-foreground">{p.name}</p>
              <p className="text-xs text-muted-foreground">
                {money(p.price)} · estoque {p.stock ?? "∞"} · {STATUS[p.legal_status]} · {p.published ? "Publicado" : "Rascunho"}
              </p>
            </div>
            <div className="flex gap-1">
              {abilities.update && <Button variant="ghost" size="icon" aria-label="Editar" onClick={() => setDraft(edit(p))}><Pencil /></Button>}
              {abilities.delete && <Button variant="ghost" size="icon" aria-label="Excluir" onClick={() => destroy(`/admin/produtos/${p.id}`, `Excluir “${p.name}”?`)}><Trash2 /></Button>}
            </div>
          </li>
        ))}
        {!products.length && <li className="py-4 text-sm text-muted-foreground">Nenhum produto cadastrado.</li>}
      </ul>

      <Dialog open={!!draft} onOpenChange={(o) => !o && setDraft(null)}>
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
          <DialogHeader>
            <DialogTitle className="text-gold-gradient">{draft?.id ? "Editar produto" : "Novo produto"}</DialogTitle>
            <DialogDescription className="sr-only">Formulário de produto</DialogDescription>
          </DialogHeader>
          {draft && (
            <div className="space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <div><Label htmlFor="p-name">Nome *</Label><Input id="p-name" className="mt-1.5" maxLength={120} value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} /></div>
                <div><Label htmlFor="p-slug">URL (slug)</Label><Input id="p-slug" className="mt-1.5" maxLength={120} placeholder={slugify(draft.name)} value={draft.slug} onChange={(e) => setDraft({ ...draft, slug: e.target.value })} /></div>
                <div><Label htmlFor="p-price">Preço (R$) *</Label><Input id="p-price" inputMode="decimal" className="mt-1.5" value={draft.price} onChange={(e) => setDraft({ ...draft, price: e.target.value })} /></div>
                <div><Label htmlFor="p-stock">Estoque (vazio = sem controle)</Label><Input id="p-stock" inputMode="numeric" className="mt-1.5" value={draft.stock} onChange={(e) => setDraft({ ...draft, stock: e.target.value.replace(/\D/g, "") })} /></div>
              </div>
              <div>
                <Label>Categoria</Label>
                <Select value={draft.category_id ?? "none"} onValueChange={(v) => setDraft({ ...draft, category_id: v === "none" ? null : v })}>
                  <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="none">Sem categoria</SelectItem>
                    {cats.map((c) => <SelectItem key={c.id} value={c.id}>{c.name}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div><Label htmlFor="p-short">Resumo</Label><Input id="p-short" className="mt-1.5" maxLength={200} value={draft.short_description} onChange={(e) => setDraft({ ...draft, short_description: e.target.value })} /></div>
              <div><Label htmlFor="p-desc">Descrição</Label><Textarea id="p-desc" rows={4} className="mt-1.5" maxLength={4000} value={draft.description} onChange={(e) => setDraft({ ...draft, description: e.target.value })} /></div>

              <OptionRows title="Variações (opcional — cliente escolhe uma; o preço da variação substitui o preço base)" rows={draft.variations} withStock
                onChange={(variations) => setDraft({ ...draft, variations: variations as Variation[] })} />
              <OptionRows title="Adicionais (opcional — somados ao preço)" rows={draft.addons}
                onChange={(addons) => setDraft({ ...draft, addons: addons as Addon[] })} />

              <div>
                <Label>Imagem</Label>
                <div className="mt-1.5 flex items-center gap-4">
                  {draft.image && <ProductImage src={draft.image} alt="" className="h-16 w-16 rounded-lg object-cover" />}
                  <label className="inline-flex cursor-pointer items-center gap-2 rounded-full border border-gold/40 px-4 py-2 text-xs uppercase tracking-[0.14em] text-gold-bright hover:bg-gold/10">
                    <Upload className="h-4 w-4" /> Enviar imagem
                    <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => e.target.files?.[0] && pick(e.target.files[0])} />
                  </label>
                  {draft.image && <Button variant="ghost" size="sm" onClick={() => setDraft({ ...draft, image: null, file: null, remove_image: true })}>Remover</Button>}
                </div>
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                <div>
                  <Label>Classificação jurídica</Label>
                  <Select value={draft.legal_status} onValueChange={(v) => setDraft({ ...draft, legal_status: v as LegalStatus, published: v === "approved" ? draft.published : false })}>
                    <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                    <SelectContent>{(Object.keys(STATUS) as LegalStatus[]).map((s) => <SelectItem key={s} value={s}>{STATUS[s]}</SelectItem>)}</SelectContent>
                  </Select>
                </div>
                <label className="flex items-center gap-3 pt-6 text-sm">
                  <Switch checked={draft.published} disabled={draft.legal_status !== "approved"} onCheckedChange={(v) => setDraft({ ...draft, published: v })} />
                  Publicar no catálogo {draft.legal_status !== "approved" && <span className="text-xs text-muted-foreground">(requer aprovação)</span>}
                </label>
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

type Row = { id?: number; name: string; price: number | string; stock?: number | string | null; active: boolean };

function OptionRows({ title, rows, onChange, withStock = false }: { title: string; rows: Row[]; onChange: (r: Row[]) => void; withStock?: boolean }) {
  const set = (i: number, patch: Partial<Row>) => onChange(rows.map((r, j) => (j === i ? { ...r, ...patch } : r)));
  return (
    <div>
      <div className="flex items-center justify-between">
        <Label>{title}</Label>
        <Button variant="goldOutline" size="sm" onClick={() => onChange([...rows, { name: "", price: "", stock: withStock ? "" : undefined, active: true }])}><Plus /> Linha</Button>
      </div>
      <div className="mt-2 space-y-2">
        {rows.map((r, i) => (
          <div key={i} className={`grid gap-2 ${withStock ? "grid-cols-[2fr_1fr_1fr_auto_auto]" : "grid-cols-[2fr_1fr_auto_auto]"}`}>
            <Input placeholder="Nome" value={r.name} maxLength={80} onChange={(e) => set(i, { name: e.target.value })} aria-label="Nome" />
            <Input placeholder="Preço" inputMode="decimal" value={r.price} onChange={(e) => set(i, { price: e.target.value })} aria-label="Preço" />
            {withStock && <Input placeholder="Estoque" inputMode="numeric" value={r.stock ?? ""} onChange={(e) => set(i, { stock: e.target.value.replace(/\D/g, "") })} aria-label="Estoque" />}
            <Switch checked={r.active} onCheckedChange={(v) => set(i, { active: v })} aria-label="Ativo" className="self-center" />
            <Button variant="ghost" size="icon" aria-label="Remover" onClick={() => onChange(rows.filter((_, j) => j !== i))}><Trash2 /></Button>
          </div>
        ))}
      </div>
    </div>
  );
}
