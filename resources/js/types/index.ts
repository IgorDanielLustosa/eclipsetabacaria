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

export type AuthUser = {
  name: string;
  email: string;
  is_staff: boolean;
  is_customer: boolean;
  is_super_admin: boolean;
  eligible: boolean;
  cart_count: number;
  store?: { id: number; name: string } | null;
  stores?: { id: number; name: string }[];
  permissions?: string[];
  role?: string | null;
};

export type SharedProps = {
  settings?: SiteSettings;
  auth?: { user: AuthUser | null };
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
  price: number;
  available: boolean;
};

export type LegalStatus = "pending" | "approved" | "rejected";

export type Variation = { id?: number; name: string; price: number | string; stock?: number | string | null; active: boolean };
export type Addon = { id?: number; name: string; price: number | string; active: boolean };

export type AdminProduct = ProductCardData & {
  description: string | null;
  legal_status: LegalStatus;
  published: boolean;
  stock: number | null;
  variations: Variation[];
  addons: Addon[];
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

export type Paginated<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
  links: { url: string | null; label: string; active: boolean }[];
};

export type CartLine = {
  id: number;
  product_id: string;
  name: string;
  slug: string | null;
  image: string | null;
  variation: string | null;
  addons: { id: number; name: string; price: number }[];
  quantity: number;
  notes: string | null;
  unit_price: number;
  line_total: number;
  error: string | null;
};

export type CartSummary = {
  store_id: number | null;
  items: CartLine[];
  subtotal: number;
  discount: number;
  coupon: string | null;
  coupon_error: string | null;
  has_errors: boolean;
  count: number;
};

export type OrderView = {
  public_id: string;
  number: number;
  status: string;
  status_label: string;
  fulfillment: "delivery" | "pickup";
  fulfillment_label: string;
  notes: string | null;
  created_at: string;
  items: { name: string; variation: string | null; addons: string[]; quantity: number; notes: string | null; unit_price?: number; line_total?: number }[];
  address?: { street: string; number: string; complement?: string | null; reference?: string | null; neighborhood?: string | null; zip?: string | null } | null;
  store?: { name: string; address: string | null; phone: string | null; opening_hours: string | null; prep_time_minutes: number } | null;
  total?: number;
  subtotal?: number;
  discount?: number;
  delivery_fee?: number;
  coupon_code?: string | null;
  payment_method?: string;
  payment_status?: string;
  change_for?: number | null;
  cancel_reason?: string | null;
  history?: { to: string; note: string | null; at: string }[];
  cancellable?: boolean;
  review?: { rating: number; comment: string | null } | null;
  customer?: { id?: number; name: string; email?: string; phone: string | null } | null;
  courier?: { id: number; name: string } | string | null;
};
