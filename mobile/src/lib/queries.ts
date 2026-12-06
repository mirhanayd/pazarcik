import { useInfiniteQuery, useQuery } from '@tanstack/react-query';
import { api } from './api';
import type { CityNode, ConversationSummary, Listing, Meta, Page, Thread } from './types';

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
    refetchInterval: 30000,
  });
}

export function useThread(id: number) {
  return useQuery({
    queryKey: ['thread', id],
    queryFn: () => api<Thread>('GET', `/conversations/${id}`),
    refetchInterval: 10000,
  });
}

export function findCity(locations: CityNode[] | undefined, name: string | null | undefined): CityNode | undefined {
  return locations?.find((city) => city.name === name);
}
