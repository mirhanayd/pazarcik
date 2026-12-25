import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { t } from '@/lib/i18n';
import { useListings, useMeta } from '@/lib/queries';
import { spacing } from '@/lib/theme';
import { ListingGrid } from './ListingGrid';
import { Chip, Text } from './ui';

export function ListingFeed() {
  const meta = useMeta();
  const [city, setCity] = useState<string | null>(null);
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const listings = useListings({ city, category_id: categoryId, sort: 'default' });
  const items = listings.data?.pages.flatMap((page) => page.data) ?? [];
  const cities = [...(meta.data?.locations ?? [])].sort((first, second) =>
    first.name === 'Lefke' ? -1 : second.name === 'Lefke' ? 1 : first.name.localeCompare(second.name, 'tr'),
  );

  const header = (
    <View style={{ gap: spacing.md, paddingBottom: spacing.sm }}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.sm }}>
        <Chip label={t('search.allKktc')} active={city === null} onPress={() => setCity(null)} />
        {cities.map((item) => (
          <Chip key={item.id} label={item.name} active={city === item.name} onPress={() => setCity(item.name)} />
        ))}
      </ScrollView>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.sm }}>
        <Chip label={t('search.allCategories')} active={categoryId === null} onPress={() => setCategoryId(null)} />
        {(meta.data?.categories ?? []).map((item) => (
          <Chip key={item.id} label={item.name} active={categoryId === item.id} onPress={() => setCategoryId(item.id)} />
        ))}
      </ScrollView>
      <Text variant="heading">{t('home.recent')}</Text>
    </View>
  );

  return (
    <ListingGrid
      listings={items}
      header={header}
      empty={listings.isError ? t('common.offline') : t('home.empty')}
      refreshing={listings.isLoading || listings.isRefetching}
      onRefresh={() => {
        meta.refetch();
        listings.refetch();
      }}
      onEndReached={() => {
        if (listings.hasNextPage && !listings.isFetchingNextPage) {
          listings.fetchNextPage();
        }
      }}
      loadingMore={listings.isFetchingNextPage}
    />
  );
}
