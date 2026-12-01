import { useState } from "react";
import { Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { parseHours } from "@/lib/site";
import type { HourRow, SiteSettings } from "@/types";
import { Panel, submit } from "./Panel";

const FIELDS = [
  ["address", "Endereço (rua, número)", 200],
  ["neighborhood", "Bairro", 100],
  ["zip", "CEP", 12],
  ["phone", "Telefone", 20],
  ["whatsapp", "WhatsApp (com DDD)", 20],
  ["email", "E-mail", 255],
  ["instagram", "Instagram (@usuario)", 60],
  ["maps_query", "Busca no Google Maps (opcional)", 300],
  ["about_title", "Título da página Sobre", 120],
] as const;
const AREAS = [
  ["about_text", "Texto da história (Sobre)", 4000],
  ["mission_text", "Missão / frase de destaque", 500],
  ["service_area_text", "Texto da região de atendimento", 1000],
  ["delivery_notes", "Observações de delivery", 1500],
] as const;

type Key = (typeof FIELDS)[number][0] | (typeof AREAS)[number][0];

export function SettingsPanel({ data }: { data: SiteSettings }) {
  const [form, setForm] = useState<Record<Key, string>>(() => {
    const f = {} as Record<Key, string>;
    [...FIELDS, ...AREAS].forEach(([k]) => (f[k] = data[k] ?? ""));
    return f;
  });
  const [hours, setHours] = useState<HourRow[]>(() => parseHours(data.hours));
  const [saving, setSaving] = useState(false);

  function save() {
    setSaving(true);
    submit("put", "/admin/settings", { ...form, hours }, ["settings"], { onFinish: () => setSaving(false) });
  }

  return (
    <Panel
      title="Informações institucionais"
      action={
        <Button variant="gold" size="sm" onClick={save} disabled={saving}>
          {saving ? "Salvando..." : "Salvar"}
        </Button>
      }
    >
      <p className="mb-6 text-xs text-muted-foreground">
        Cidade, estado e país são fixos: Cidade Ocidental – GO, Brasil. Campos vazios aparecem como “a ser informado”.
      </p>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {FIELDS.map(([k, label, max]) => (
          <div key={k}>
            <Label htmlFor={`s-${k}`}>{label}</Label>
            <Input id={`s-${k}`} maxLength={max} className="mt-1.5" value={form[k]}
              onChange={(e) => setForm({ ...form, [k]: e.target.value })} />
          </div>
        ))}
      </div>
      <div className="mt-6 grid gap-4 lg:grid-cols-2">
        {AREAS.map(([k, label, max]) => (
          <div key={k}>
            <Label htmlFor={`s-${k}`}>{label}</Label>
            <Textarea id={`s-${k}`} maxLength={max} rows={4} className="mt-1.5" value={form[k]}
              onChange={(e) => setForm({ ...form, [k]: e.target.value })} />
          </div>
        ))}
      </div>
      <div className="mt-8">
        <div className="flex items-center justify-between">
          <Label>Horários de funcionamento</Label>
          <Button variant="goldOutline" size="sm" onClick={() => setHours([...hours, { day: "", open: "" }])}>
            <Plus /> Linha
          </Button>
        </div>
        <div className="mt-3 space-y-2">
          {hours.map((h, i) => (
            <div key={i} className="grid grid-cols-[1fr_1fr_auto] gap-2">
              <Input placeholder="Ex.: Segunda a sexta" value={h.day} maxLength={40} aria-label="Dia"
                onChange={(e) => setHours(hours.map((x, j) => (j === i ? { ...x, day: e.target.value } : x)))} />
              <Input placeholder="Ex.: 10h às 22h" value={h.open} maxLength={60} aria-label="Horário"
                onChange={(e) => setHours(hours.map((x, j) => (j === i ? { ...x, open: e.target.value } : x)))} />
              <Button variant="ghost" size="icon" aria-label="Remover" onClick={() => setHours(hours.filter((_, j) => j !== i))}>
                <Trash2 />
              </Button>
            </div>
          ))}
          {!hours.length && <p className="text-xs text-muted-foreground">Nenhum horário cadastrado.</p>}
        </div>
      </div>
    </Panel>
  );
}
