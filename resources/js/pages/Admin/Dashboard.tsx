import { Link, router, usePage } from "@inertiajs/react";
import { LogOut } from "lucide-react";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Button } from "@/components/ui/button";
import { SettingsPanel } from "@/components/admin/SettingsPanel";
import { CategoriesPanel } from "@/components/admin/CategoriesPanel";
import { ProductsPanel } from "@/components/admin/ProductsPanel";
import { ZonesPanel } from "@/components/admin/ZonesPanel";
import { MessagesPanel } from "@/components/admin/MessagesPanel";
import { ActivityPanel } from "@/components/admin/ActivityPanel";
import { UsersPanel } from "@/components/admin/UsersPanel";
import type {
  Activity, AdminProduct, Category, ContactMessage, DeliveryZone, SharedProps, SiteSettings, StaffUser,
} from "@/types";

type Props = SharedProps & {
  tab: string;
  unread: number;
  settings?: SiteSettings;
  categories?: Category[];
  products?: AdminProduct[];
  zones?: DeliveryZone[];
  messages?: ContactMessage[];
  activity?: Activity[];
  users?: StaffUser[];
};

/** Props carregadas por aba (partial reload). */
const TAB_PROPS: Record<string, string[]> = {
  info: ["settings"],
  cats: ["categories"],
  products: ["products", "categories"],
  zones: ["zones"],
  msgs: ["messages"],
  log: ["activity"],
  users: ["users"],
};

function Loading() {
  return <div className="mt-4 h-64 animate-pulse rounded-2xl bg-card" />;
}

export default function Dashboard(props: Props) {
  const user = usePage<SharedProps>().props.auth?.user;
  const isAdmin = user?.role === "admin";

  function changeTab(tab: string) {
    router.get("/admin", { tab }, {
      only: [...(TAB_PROPS[tab] ?? []), "tab"],
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }

  return (
    <section className="px-4 pb-10 pt-28 sm:px-5 sm:pt-32">
      <div className="mx-auto max-w-6xl">
        <div className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4">
          <div className="min-w-0">
            <p className="eyebrow">Painel administrativo</p>
            <h1 className="mt-2 truncate text-2xl text-gold-gradient sm:text-3xl">ECLIPSE</h1>
            <p className="truncate text-xs text-muted-foreground">
              {user?.name} · {user?.email} · {isAdmin ? "Administrador" : "Editor"}
            </p>
          </div>
          <Button asChild variant="goldOutline" size="sm">
            <Link href="/logout" method="post" as="button">
              <LogOut /> Sair
            </Link>
          </Button>
        </div>
        <Tabs value={props.tab} onValueChange={changeTab} className="mt-8">
          <TabsList className="flex h-auto w-full flex-wrap justify-start gap-1 bg-card p-1">
            <TabsTrigger value="info">Informações</TabsTrigger>
            <TabsTrigger value="cats">Categorias</TabsTrigger>
            <TabsTrigger value="products">Produtos</TabsTrigger>
            <TabsTrigger value="zones">Delivery</TabsTrigger>
            <TabsTrigger value="msgs">Mensagens{props.unread > 0 ? ` (${props.unread})` : ""}</TabsTrigger>
            {isAdmin && <TabsTrigger value="log">Atividades</TabsTrigger>}
            {isAdmin && <TabsTrigger value="users">Usuários</TabsTrigger>}
          </TabsList>
          <TabsContent value="info">{props.settings ? <SettingsPanel data={props.settings} /> : <Loading />}</TabsContent>
          <TabsContent value="cats">{props.categories ? <CategoriesPanel cats={props.categories} /> : <Loading />}</TabsContent>
          <TabsContent value="products">
            {props.products && props.categories ? <ProductsPanel products={props.products} cats={props.categories} /> : <Loading />}
          </TabsContent>
          <TabsContent value="zones">{props.zones ? <ZonesPanel zones={props.zones} /> : <Loading />}</TabsContent>
          <TabsContent value="msgs">
            {props.messages ? <MessagesPanel messages={props.messages} isAdmin={isAdmin} /> : <Loading />}
          </TabsContent>
          {isAdmin && (
            <TabsContent value="log">{props.activity ? <ActivityPanel data={props.activity} /> : <Loading />}</TabsContent>
          )}
          {isAdmin && (
            <TabsContent value="users">{props.users ? <UsersPanel users={props.users} /> : <Loading />}</TabsContent>
          )}
        </Tabs>
      </div>
    </section>
  );
}
