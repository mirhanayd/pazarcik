import { useState } from 'react';
import { Pressable, ScrollView, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CategoryPicker } from '@/components/CategoryPicker';
import { ListingGrid } from '@/components/ListingGrid';
import { LocationPicker, type LocationValue } from '@/components/LocationPicker';
import { Chip, Field, Text } from '@/components/ui';
import { t } from '@/lib/i18n';
import { useListings, useMeta, type ListingFilters } from '@/lib/queries';
import { radius, spacing, usePalette } from '@/lib/theme';

const SORTS: NonNullable<ListingFilters['sort']>[] = ['default', 'newest', 'price_asc', 'price_desc'];

const emptyLocation: LocationValue = { city: null, districtId: null, neighborhoodId: null };

export default function SearchScreen() {
  const palette = usePalette();
  const meta = useMeta();
  const [text, setText] = useState('');
  const [query, setQuery] = useState('');
  const [showFilters, setShowFilters] = useState(false);
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [location, setLocation] = useState<LocationValue>(emptyLocation);
  const [minPrice, setMinPrice] = useState('');
  const [maxPrice, setMaxPrice] = useState('');
  const [sort, setSort] = useState<NonNullable<ListingFilters['sort']>>('default');

  const listings = useListings({
    q: query,
    category_id: categoryId,
    city: location.city,
    district_id: location.districtId,
    min_price: minPrice,
    max_price: maxPrice,
    sort,
  });
  const items = listings.data?.pages.flatMap((page) => page.data) ?? [];
  const total = listings.data?.pages[0]?.meta.total ?? 0;

  const clear = () => {
    setCategoryId(null);
    setLocation(emptyLocation);
    setMinPrice('');
    setMaxPrice('');
    setSort('default');
  };

  const header = (
    <View style={{ gap: spacing.md, paddingBottom: spacing.sm }}>
      <View style={{ flexDirection: 'row', gap: spacing.sm, alignItems: 'center' }}>
        <TextInput
          value={text}
          onChangeText={setText}
          onSubmitEditing={() => setQuery(text.trim())}
          placeholder={t('search.placeholder')}
          placeholderTextColor={palette.textSecondary}
          returnKeyType="search"
          style={{
            flex: 1,
            backgroundColor: palette.surface,
            borderRadius: radius.md,
            paddingHorizontal: spacing.md,
            paddingVertical: 12,
            fontSize: 16,
            color: palette.text,
          }}
        />
        <Pressable accessibilityRole="button" onPress={() => setShowFilters((value) => !value)}>
          <Text style={{ color: palette.accent }}>{t('search.filters')}</Text>
        </Pressable>
      </View>

      {showFilters && meta.data ? (
        <View style={{ gap: spacing.sm }}>
          <CategoryPicker categories={meta.data.categories} value={categoryId} onChange={setCategoryId} allowAll />
          <LocationPicker locations={meta.data.locations} value={location} onChange={setLocation} allowAll />
          <View style={{ flexDirection: 'row', gap: spacing.md }}>
            <View style={{ flex: 1 }}>
              <Field label={t('search.minPrice')} value={minPrice} onChangeText={setMinPrice} keyboardType="number-pad" />
            </View>
            <View style={{ flex: 1 }}>
              <Field label={t('search.maxPrice')} value={maxPrice} onChangeText={setMaxPrice} keyboardType="number-pad" />
            </View>
          </View>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.sm }}>
            {SORTS.map((item) => (
              <Chip key={item} label={t(`search.sort.${item}`)} active={sort === item} onPress={() => setSort(item)} />
            ))}
          </ScrollView>
          <Pressable accessibilityRole="button" onPress={clear}>
            <Text style={{ color: palette.accent }}>{t('search.clear')}</Text>
          </Pressable>
        </View>
      ) : null}

      <Text muted>{t('search.results', { count: total })}</Text>
    </View>
  );

  return (
    <SafeAreaView edges={['top']} style={{ flex: 1 }}>
      <ListingGrid
        listings={items}
        header={header}
        empty={listings.isError ? t('common.offline') : t('home.empty')}
        refreshing={listings.isLoading}
        onRefresh={() => listings.refetch()}
        onEndReached={() => {
          if (listings.hasNextPage && !listings.isFetchingNextPage) {
            listings.fetchNextPage();
          }
        }}
        loadingMore={listings.isFetchingNextPage}
      />
    </SafeAreaView>
  );
}
