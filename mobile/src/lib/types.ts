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
