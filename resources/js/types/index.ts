export type HourRow = { day: string; open: string };

export type SiteSettings = {
  address: string | null;
  neighborhood: string | null;
  zip: string | null;
  phone: string | null;
  whatsapp: string | null;
  email: string | null;
  instagram: string | null;
  maps_query: string | null;
  about_title: string | null;
  about_text: string | null;
  mission_text: string | null;
  service_area_text: string | null;
  delivery_notes: string | null;
  hours: HourRow[];
};

export type Role = "admin" | "editor";

export type SharedProps = {
  settings?: SiteSettings;
  auth?: { user: { name: string; email: string; role: Role | null } | null };
  flash?: { success?: string | null; error?: string | null };
  errors?: Record<string, string>;
  meta?: { title: string; description: string };
};

export type Category = { id: string; name: string; slug?: string; description?: string | null };

export type ProductCardData = {
  id: string;
  slug: string;
  name: string;
  short_description: string | null;
  category_id: string | null;
  image: string | null;
};

export type LegalStatus = "pending" | "approved" | "rejected";

export type AdminProduct = ProductCardData & {
  description: string | null;
  legal_status: LegalStatus;
  published: boolean;
};

export type DeliveryZone = {
  id: string;
  name: string;
  fee: number | null;
  eta: string | null;
  notes: string | null;
  active?: boolean;
};

export type ContactMessage = {
  id: string;
  name: string;
  email: string;
  phone: string | null;
  message: string;
  read: boolean;
  created_at: string;
};

export type Activity = {
  id: number;
  table_name: string;
  action: string;
  record_id: string | null;
  created_at: string;
  user: { id: number; name: string; email: string } | null;
};

export type StaffUser = {
  id: number;
  name: string;
  email: string;
  role: Role | null;
  last_login_at: string | null;
};
