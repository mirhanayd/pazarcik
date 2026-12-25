export type Condition = 'new' | 'like_new' | 'good' | 'fair' | 'for_parts';

export type User = {
  id: number;
  name: string;
  avatar_url: string | null;
  member_since: string | null;
  email?: string;
};

export type ListingLocation = {
  city: string | null;
  district_id: number | null;
  district: string | null;
  neighborhood_id: number | null;
  neighborhood: string | null;
  approx_lat: number | null;
  approx_lng: number | null;
};

export type ListingImage = { thumb: string | null; url: string | null; url_large: string | null };

export type Listing = {
  id: number;
  slug: string;
  title: string;
  description?: string;
  price: number | null;
  currency: string;
  status: 'active' | 'pending' | 'sold' | 'expired';
  condition: Condition | null;
  is_featured: boolean;
  view_count: number;
  category?: { id: number; name: string } | null;
  location: ListingLocation;
  cover_url: string | null;
  images?: ListingImage[];
  seller?: User | null;
  is_owner: boolean;
  is_favorite: boolean;
  contact_phone?: string | null;
  moderation_status?: string | null;
  web_url: string;
  created_at: string | null;
  expires_at: string | null;
};

export type Page<T> = {
  data: T[];
  meta: { page: number; per_page: number; total: number; last_page: number };
};

export type CategoryNode = {
  id: number;
  slug: string;
  name: string;
  icon_url?: string | null;
  children: { id: number; slug: string; name: string }[];
};

export type NeighborhoodNode = { id: number; name: string };

export type DistrictNode = { id: number; name: string; neighborhoods: NeighborhoodNode[] };

export type CityNode = { id: number; name: string; districts: DistrictNode[] };

export type Meta = {
  brand: string;
  currencies: string[];
  default_currency: string;
  conditions: Condition[];
  report_reasons: string[];
  max_images: number;
  categories: CategoryNode[];
  locations: CityNode[];
  realtime: { key: string; host: string; port: number; scheme: string } | null;
};

export type ChatMessage = {
  id: number;
  body: string;
  time: string;
  sender_id: number;
  sender_name: string;
  is_mine: boolean;
  created_at?: string | null;
};

export type ConversationSummary = {
  id: number;
  unread_count: number;
  listing: { id: number; title: string; image_url: string | null };
  partner: { id: number; name: string };
  last_message: ChatMessage | null;
  last_message_at: string | null;
};

export type Thread = {
  conversation: ConversationSummary;
  messages: ChatMessage[];
  is_seller: boolean;
  warning: string | null;
};

export type ListingDraft = {
  ok: boolean;
  error?: string | null;
  detected?: boolean;
  category_id?: number | null;
  title?: string;
  description?: string;
  description_en?: string;
  condition?: Condition | null;
  price_range?: { min: number; max: number; currency: string } | null;
  flags?: string[];
};

export type StoreType = 'restaurant' | 'market';

export type PaymentMethod = 'cash' | 'card';

export type Store = {
  id: number;
  type: StoreType;
  name: string;
  description: string | null;
  phone: string;
  categories: string[];
  city: string;
  district: string;
  address: string;
  cover_url: string | null;
  currency: string;
  minimum_order: number;
  delivery_fee: number;
  free_delivery_over: number | null;
  delivery_minutes: number;
  delivery_district_ids: number[];
  payment_methods: PaymentMethod[];
  is_open: boolean;
  availability: string;
  rating: number;
  rating_count: number;
  web_url: string;
};

export type StoreCategory = { key: string; name: string };

export type StorePage = Page<Store> & { categories: StoreCategory[] };

export type Choice = { key: string; name: string; price: number };

export type OptionGroup = { key: string; name: string; min: number; max: number; choices: Choice[] };

export type Product = {
  id: number;
  name: string;
  description: string | null;
  price: number;
  unit: string | null;
  photo_url: string | null;
  is_available: boolean;
  is_orderable: boolean;
  stock: number | null;
  options: OptionGroup[];
};

export type MenuSection = { id: number; name: string; products: Product[] };

export type StoreMenu = { data: Store; sections: MenuSection[] };

export type BasketLine = { product_id: number; quantity: number; choices: string[]; note: string | null };

export type Quote = {
  lines: {
    product_id: number;
    name: string;
    choices_label: string;
    quantity: number;
    note: string | null;
    total: number;
    problem: string | null;
  }[];
  subtotal: number;
  delivery_fee: number;
  total: number;
  total_minor: number;
  missing_for_minimum: number;
  is_open: boolean;
  is_ready: boolean;
};

export type OrderStatus = 'pending' | 'preparing' | 'on_the_way' | 'delivered' | 'cancelled';

export type Order = {
  code: string;
  status: OrderStatus;
  status_label: string;
  store: { id: number; type: StoreType; name: string; phone: string; cover_url: string | null; is_available: boolean };
  customer: { name: string; phone: string; place: string; address: string };
  items: (BasketLine & { name: string; unit: string | null; choices_label: string; total: number })[];
  note: string | null;
  payment_method: PaymentMethod;
  currency: string;
  subtotal: number;
  delivery_fee: number;
  total: number;
  timeline: { status: OrderStatus; label: string; at: string | null }[];
  expected_at: string | null;
  answer_due_at: string | null;
  cancellation: string | null;
  is_open: boolean;
  can_cancel: boolean;
  can_review: boolean;
  rating: number | null;
  review: string | null;
  created_at: string;
};

export type OrderDefaults = { name: string | null; phone: string | null; district_id: number | null; address: string | null };

export type OwnedStore = Store & {
  status: 'draft' | 'pending' | 'approved' | 'suspended';
  status_label: string;
  status_hint: string | null;
  was_ever_live: boolean;
  setup: { details: boolean; products: boolean } | null;
  review_note: string | null;
  is_accepting_orders: boolean;
  waiting_orders: number;
  open_orders: number;
  links: { settings: string; products: string; new_product: string };
};

export type SalesDay = { name: string; label: string; orders: number; revenue: number; height: number };

export type Sales = {
  period: number;
  periods: number[];
  revenue: number;
  revenue_change: string | null;
  orders: number;
  orders_change: string | null;
  average_basket: number;
  cancelled: number;
  ticks: number[];
  days: SalesDay[];
};

export type StoreOverview = {
  today: { orders: number; delivered: number; revenue: number };
  sales: Sales;
  best_sellers: { name: string; quantity: number; total: number }[];
  shortages: { id: number; name: string; label: string; is_orderable: boolean }[];
  reviews: { code: string; author: string; rating: number; review: string | null; at: string }[];
};

export type StoreOrders = { data: Order[]; minutes: number[]; reasons: { key: string; name: string }[] };

export type StoreHistory = StoreOrders & Page<Order>;
