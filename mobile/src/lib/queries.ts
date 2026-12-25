import { keepPreviousData, useInfiniteQuery, useQuery } from '@tanstack/react-query';
import { api } from './api';
import type {
  BasketLine,
  CityNode,
  ConversationSummary,
  Listing,
  Meta,
  Order,
  OrderDefaults,
  OwnedStore,
  Page,
  Product,
  Quote,
  StoreHistory,
  StoreMenu,
  StoreOrders,
  StoreOverview,
  StorePage,
  StoreType,
  Thread,
} from './types';

const LIVE_INTERVAL = 30000;

export type ListingFilters = {
  q?: string;
  category_id?: number | null;
  city?: string | null;
  district_id?: number | null;
  min_price?: string;
  max_price?: string;
  sort?: 'default' | 'newest' | 'price_asc' | 'price_desc';
};

export function useMeta() {
  return useQuery({
    queryKey: ['meta'],
    queryFn: () => api<Meta>('GET', '/meta'),
    staleTime: 1000 * 60 * 60,
  });
}

export function useListings(filters: ListingFilters) {
  return useInfiniteQuery({
    queryKey: ['listings', filters],
    queryFn: ({ pageParam }) =>
      api<Page<Listing>>('GET', '/listings', { query: { ...filters, page: pageParam, per_page: 20 } }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta.page < last.meta.last_page ? last.meta.page + 1 : undefined),
  });
}

export function useListing(id: number) {
  return useQuery({
    queryKey: ['listing', id],
    queryFn: () => api<{ data: Listing; related: Listing[] }>('GET', `/listings/${id}`),
  });
}

export function useMyListings(enabled: boolean) {
  return useQuery({
    queryKey: ['me', 'listings'],
    queryFn: () => api<Page<Listing>>('GET', '/me/listings'),
    enabled,
  });
}

export function useFavorites(enabled: boolean) {
  return useQuery({
    queryKey: ['favorites'],
    queryFn: () => api<Page<Listing>>('GET', '/favorites'),
    enabled,
  });
}

export function useInbox(enabled: boolean) {
  return useQuery({
    queryKey: ['inbox'],
    queryFn: () => api<{ data: ConversationSummary[]; unread_total: number }>('GET', '/conversations'),
    enabled,
    refetchInterval: LIVE_INTERVAL,
  });
}

export function useThread(id: number) {
  return useQuery({
    queryKey: ['thread', id],
    queryFn: () => api<Thread>('GET', `/conversations/${id}`),
    refetchInterval: 10000,
  });
}

export type StoreFilters = { q?: string; category?: string | null; district_id?: number | null; open?: boolean };

export function useStores(type: StoreType, filters: StoreFilters) {
  return useInfiniteQuery({
    queryKey: ['stores', type, filters],
    queryFn: ({ pageParam }) =>
      api<StorePage>('GET', '/stores', { query: { ...filters, type, open: filters.open ? 1 : null, page: pageParam } }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta.page < last.meta.last_page ? last.meta.page + 1 : undefined),
    placeholderData: keepPreviousData,
  });
}

export function useStore(id: number) {
  return useQuery({
    queryKey: ['store', id],
    queryFn: () => api<StoreMenu>('GET', `/stores/${id}`),
  });
}

export function useQuote(storeId: number, lines: BasketLine[]) {
  return useQuery({
    queryKey: ['quote', storeId, lines],
    queryFn: () => api<Quote>('POST', `/stores/${storeId}/quote`, { json: { lines } }),
    enabled: lines.length > 0,
    placeholderData: keepPreviousData,
    staleTime: 0,
  });
}

export function useOrders(enabled: boolean) {
  return useInfiniteQuery({
    queryKey: ['orders'],
    queryFn: ({ pageParam }) => api<Page<Order>>('GET', '/orders', { query: { page: pageParam } }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta.page < last.meta.last_page ? last.meta.page + 1 : undefined),
    enabled,
  });
}

export function useOrder(code: string, enabled: boolean) {
  return useQuery({
    queryKey: ['order', code],
    queryFn: () => api<{ data: Order }>('GET', `/orders/${code}`),
    enabled,
    refetchInterval: (query) => (query.state.data?.data.is_open ? LIVE_INTERVAL : false),
  });
}

export function useOrderDefaults(enabled: boolean) {
  return useQuery({
    queryKey: ['orders', 'defaults'],
    queryFn: () => api<OrderDefaults>('GET', '/orders/defaults'),
    enabled,
  });
}

export function useMyStores(enabled: boolean) {
  return useQuery({
    queryKey: ['me', 'stores'],
    queryFn: () => api<{ data: OwnedStore[] }>('GET', '/me/stores'),
    enabled,
    refetchInterval: LIVE_INTERVAL,
  });
}

export function useStoreOverview(storeId: number, days: number) {
  return useQuery({
    queryKey: ['me', 'stores', storeId, 'overview', days],
    queryFn: () => api<{ data: StoreOverview }>('GET', `/me/stores/${storeId}`, { query: { days } }),
    placeholderData: keepPreviousData,
  });
}

export function useStoreOrders(storeId: number) {
  return useQuery({
    queryKey: ['me', 'stores', storeId, 'orders'],
    queryFn: () => api<StoreOrders>('GET', `/me/stores/${storeId}/orders`),
    refetchInterval: LIVE_INTERVAL,
  });
}

export function useStoreHistory(storeId: number, term: string) {
  return useInfiniteQuery({
    queryKey: ['me', 'stores', storeId, 'history', term],
    queryFn: ({ pageParam }) =>
      api<StoreHistory>('GET', `/me/stores/${storeId}/orders`, { query: { box: 'history', q: term, page: pageParam } }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta.page < last.meta.last_page ? last.meta.page + 1 : undefined),
    placeholderData: keepPreviousData,
  });
}

export function useStoreProducts(storeId: number) {
  return useQuery({
    queryKey: ['me', 'stores', storeId, 'products'],
    queryFn: () => api<{ data: Product[] }>('GET', `/me/stores/${storeId}/products`),
  });
}

export function findCity(locations: CityNode[] | undefined, name: string | null | undefined): CityNode | undefined {
  return locations?.find((city) => city.name === name);
}
