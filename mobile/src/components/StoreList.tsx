import { useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, ScrollView, View } from 'react-native';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { useOrders, useStores } from '@/lib/queries';
import { useShopping } from '@/lib/shopping';
import { spacing } from '@/lib/theme';
import type { StoreType } from '@/lib/types';
import { BasketBar } from './BasketBar';
import { OrderStrip } from './OrderStrip';
import { PlaceSheet, usePlaces } from './PlaceSheet';
import { StoreRow } from './StoreRow';
import { Centered, Chip, Row, SearchInput, Text } from './ui';

export function StoreList({ type }: { type: StoreType }) {
  const { user } = useAuth();
  const { place, setPlace, latestBasket } = useShopping();
  const places = usePlaces();
  const [text, setText] = useState('');
  const [query, setQuery] = useState('');
  const [category, setCategory] = useState<string | null>(null);
  const [openOnly, setOpenOnly] = useState(false);
  const [choosing, setChoosing] = useState(false);
  const stores = useStores(type, { q: query, category, district_id: place?.id, open: openOnly });
  const orders = useOrders(Boolean(user));
  const items = stores.data?.pages.flatMap((page) => page.data) ?? [];
  const categories = stores.data?.pages[0]?.categories ?? [];
  const running = (orders.data?.pages[0]?.data ?? []).filter((order) => order.is_open && order.store.type === type);

  const changeText = (value: string) => {
    setText(value);

    if (value === '') {
      setQuery('');
    }
  };

  const header = (
    <View style={{ gap: spacing.sm }}>
      {running.map((order) => (
        <OrderStrip key={order.code} order={order} />
      ))}
      <SearchInput
        value={text}
        onChangeText={changeText}
        onSubmitEditing={() => setQuery(text.trim())}
        placeholder={t(`store.search.${type}`)}
      />
      <Row label={t('place.title')} value={place?.name ?? t('common.select')} onPress={() => setChoosing(true)} />
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={{ gap: spacing.sm, paddingVertical: spacing.xs }}
        keyboardShouldPersistTaps="handled"
      >
        <Chip label={t('store.openNow')} active={openOnly} onPress={() => setOpenOnly((value) => !value)} />
        {categories.map((item) => (
          <Chip
            key={item.key}
            label={item.name}
            active={category === item.key}
            onPress={() => setCategory((current) => (current === item.key ? null : item.key))}
          />
        ))}
      </ScrollView>
    </View>
  );

  return (
    <View style={{ flex: 1 }}>
      <FlatList
        data={items}
        keyExtractor={(store) => String(store.id)}
        renderItem={({ item }) => <StoreRow store={item} />}
        contentContainerStyle={{ padding: spacing.md }}
        keyboardShouldPersistTaps="handled"
        ListHeaderComponent={header}
        ListEmptyComponent={
          stores.isLoading ? undefined : (
            <Centered>
              <Text muted>{stores.isError ? t('common.offline') : t(`store.empty.${type}`)}</Text>
            </Centered>
          )
        }
        ListFooterComponent={stores.isFetchingNextPage ? <ActivityIndicator /> : undefined}
        refreshControl={
          <RefreshControl
            refreshing={stores.isLoading || stores.isRefetching}
            onRefresh={() => {
              stores.refetch();
              orders.refetch();
            }}
          />
        }
        onEndReached={() => {
          if (stores.hasNextPage && !stores.isFetchingNextPage) {
            stores.fetchNextPage();
          }
        }}
        onEndReachedThreshold={0.5}
      />
      <BasketBar basket={latestBasket(type)} />
      <PlaceSheet
        visible={choosing}
        places={places}
        selected={place}
        allowAll
        onSelect={setPlace}
        onClose={() => setChoosing(false)}
      />
    </View>
  );
}
