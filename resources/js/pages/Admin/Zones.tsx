import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { ZonesPanel } from "@/components/admin/ZonesPanel";
import { money } from "@/lib/auth";
import type { DeliveryZone } from "@/types";

export default function Zones({ zones, canEdit }: { zones: DeliveryZone[]; canEdit: boolean }) {
  return (
    <>
      <PageTitle title="Regiões de entrega" />
      {canEdit ? <ZonesPanel zones={zones} /> : (
        <ul className="glass divide-y divide-border rounded-2xl border border-border text-sm">
          {zones.map((z) => <li key={z.id} className="flex justify-between p-3"><span>{z.name}</span><span>{z.fee == null ? "Consultar" : money(z.fee)} · {z.eta ?? "—"}</span></li>)}
        </ul>
      )}
    </>
  );
}
Zones.layout = adminLayout;
