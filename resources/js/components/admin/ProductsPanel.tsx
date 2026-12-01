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
import { slugify } from "@/lib/site";
import type { AdminProduct, Category, LegalStatus } from "@/types";
import { Panel, destroy, submit } from "./Panel";

const STATUS: Record<LegalStatus, string> = {
  pending: "Pendente de revisão",
  approved: "Aprovado",
  rejected: "Reprovado",
};

type Draft = {
  id?: string;
  name: string;
  slug: string;
  short_description: string;
  description: string;
  category_id: string | null;
  legal_status: LegalStatus;
  published: boolean;
  image: string | null; // pré-visualização
  file: File | null;
  remove_image: boolean;
};

const empty: Draft = {
  name: "", slug: "", short_description: "", description: "", category_id: null,
  legal_status: "pending", published: false, image: null, file: null, remove_image: false,
};

export function ProductsPanel({ products, cats }: { products: AdminProduct[]; cats: Category[] }) {
  const [draft, setDraft] = useState<Draft | null>(null);
  const [busy, setBusy] = useState(false);

  function pick(file: File) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return toast.error("Use JPG, PNG ou WEBP.");
    if (file.size > 5 * 1024 * 1024) return toast.error("Imagem acima de 5 MB.");
    setDraft((d) => d && { ...d, file, image: URL.createObjectURL(file), remove_image: false });
  }

  function save() {
    if (!draft) return;
    if (draft.published && draft.legal_status !== "approved") {
      return toast.error("Só é possível publicar produtos com classificação jurídica aprovada.");
    }
    const fd = new FormData();
    fd.append("name", draft.name);
    fd.append("slug", draft.slug);
    fd.append("short_description", draft.short_description);
    fd.append("description", draft.description);
    fd.append("category_id", draft.category_id ?? "");
    fd.append("legal_status", draft.legal_status);
    fd.append("published", draft.published ? "1" : "0");
    fd.append("remove_image", draft.remove_image ? "1" : "0");
    if (draft.file) fd.append("image", draft.file);
    setBusy(true);
    submit("post", draft.id ? `/admin/products/${draft.id}` : "/admin/products", fd, ["products"], {
      onSuccess: () => setDraft(null),
      onFinish: () => setBusy(false),
    });
  }

  return (
    <Panel
      title="Produtos autorizados"
      action={
        <Button variant="gold" size="sm" onClick={() => setDraft({ ...empty })}>
          <Plus /> Novo produto
        </Button>
      }
    >
      <p className="mb-5 rounded-xl border border-gold/30 bg-gold/5 p-4 text-xs text-muted-foreground">
        Cadastre somente acessórios e produtos cuja divulgação on-line seja permitida. Não cadastre produtos fumígenos
        derivados do tabaco nem cigarros eletrônicos. Produtos com classificação jurídica pendente ou reprovada não
        podem ser publicados — a regra também é aplicada no servidor e no banco de dados.
      </p>
      <ul className="divide-y divide-border">
        {products.map((p) => (
          <li key={p.id} className="grid grid-cols-[56px_minmax(0,1fr)_auto] items-center gap-3 py-3">
            <ProductImage src={p.image} alt="" className="h-14 w-14 rounded-lg object-cover" />
            <div className="min-w-0">
              <p className="truncate text-foreground">{p.name}</p>
              <p className="text-xs text-muted-foreground">
                {STATUS[p.legal_status]} · {p.published ? "Publicado" : "Rascunho"}
              </p>
            </div>
            <div className="flex gap-1">
              <Button variant="ghost" size="icon" aria-label="Editar"
                onClick={() => setDraft({
                  id: p.id, name: p.name, slug: p.slug, short_description: p.short_description ?? "",
                  description: p.description ?? "", category_id: p.category_id, legal_status: p.legal_status,
                  published: p.published, image: p.image, file: null, remove_image: false,
                })}>
                <Pencil />
              </Button>
              <Button variant="ghost" size="icon" aria-label="Excluir"
                onClick={() => destroy(`/admin/products/${p.id}`, `Excluir “${p.name}”?`, ["products"])}>
                <Trash2 />
              </Button>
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
                <div>
                  <Label htmlFor="p-name">Nome *</Label>
                  <Input id="p-name" className="mt-1.5" maxLength={120} value={draft.name}
                    onChange={(e) => setDraft({ ...draft, name: e.target.value })} />
                </div>
                <div>
                  <Label htmlFor="p-slug">URL (slug)</Label>
                  <Input id="p-slug" className="mt-1.5" maxLength={120} placeholder={slugify(draft.name)} value={draft.slug}
                    onChange={(e) => setDraft({ ...draft, slug: e.target.value })} />
                </div>
              </div>
              <div>
                <Label>Categoria</Label>
                <Select value={draft.category_id ?? "none"}
                  onValueChange={(v) => setDraft({ ...draft, category_id: v === "none" ? null : v })}>
                  <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="none">Sem categoria</SelectItem>
                    {cats.map((c) => <SelectItem key={c.id} value={c.id}>{c.name}</SelectItem>)}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label htmlFor="p-short">Resumo</Label>
                <Input id="p-short" className="mt-1.5" maxLength={200} value={draft.short_description}
                  onChange={(e) => setDraft({ ...draft, short_description: e.target.value })} />
              </div>
              <div>
                <Label htmlFor="p-desc">Descrição</Label>
                <Textarea id="p-desc" rows={5} className="mt-1.5" maxLength={4000} value={draft.description}
                  onChange={(e) => setDraft({ ...draft, description: e.target.value })} />
              </div>
              <div>
                <Label>Imagem</Label>
                <div className="mt-1.5 flex items-center gap-4">
                  {draft.image && <ProductImage src={draft.image} alt="" className="h-16 w-16 rounded-lg object-cover" />}
                  <label className="inline-flex cursor-pointer items-center gap-2 rounded-full border border-gold/40 px-4 py-2 text-xs uppercase tracking-[0.14em] text-gold-bright hover:bg-gold/10">
                    <Upload className="h-4 w-4" /> Enviar imagem
                    <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only"
                      onChange={(e) => e.target.files?.[0] && pick(e.target.files[0])} />
                  </label>
                  {draft.image && (
                    <Button variant="ghost" size="sm"
                      onClick={() => setDraft({ ...draft, image: null, file: null, remove_image: true })}>
                      Remover
                    </Button>
                  )}
                </div>
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                <div>
                  <Label>Classificação jurídica</Label>
                  <Select value={draft.legal_status}
                    onValueChange={(v) => setDraft({
                      ...draft, legal_status: v as LegalStatus, published: v === "approved" ? draft.published : false,
                    })}>
                    <SelectTrigger className="mt-1.5"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      {(Object.keys(STATUS) as LegalStatus[]).map((s) => <SelectItem key={s} value={s}>{STATUS[s]}</SelectItem>)}
                    </SelectContent>
                  </Select>
                </div>
                <label className="flex items-center gap-3 pt-6 text-sm">
                  <Switch checked={draft.published} disabled={draft.legal_status !== "approved"}
                    onCheckedChange={(v) => setDraft({ ...draft, published: v })} />
                  Publicar no site{" "}
                  {draft.legal_status !== "approved" && <span className="text-xs text-muted-foreground">(requer aprovação)</span>}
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
