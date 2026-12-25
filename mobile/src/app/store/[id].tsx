import Ionicons from '@expo/vector-icons/Ionicons';
import { Image } from 'expo-image';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Linking, Pressable, ScrollView, SectionList, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { BasketBar } from '@/components/BasketBar';
import { ProductRow } from '@/components/ProductRow';
import { deliverySummary } from '@/components/StoreRow';
import { Centered, Chip, Failed, Loading, Notice, Refresh, SearchInput, Text } from '@/components/ui';
import { formatMoney, formatRating, phoneLink, searchable } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useQuote, useStore } from '@/lib/queries';
import { useShopping } from '@/lib/shopping';
import { radius, spacing, usePalette } from '@/lib/theme';

const SEARCH_FROM = 20;

export default function StoreScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const storeId = Number(id);
  const palette = usePalette();
  const menu = useStore(storeId);
  const { place, basketOf, add } = useShopping();
  const basket = basketOf(storeId);
  const quote = useQuote(storeId, basket?.lines ?? []);
  const [sectionId, setSectionId] = useState<number | null>(null);
  const [text, setText] = useState('');

  if (menu.isLoading) {
    return <Loading />;
  }

  if (!menu.data) {
    return <Failed onRetry={() => menu.refetch()} />;
  }

  const { data: store, sections: allSections } = menu.data;
  const needle = searchable(text.trim());
  const productCount = allSections.reduce((sum, section) => sum + section.products.length, 0);
  const sections = allSections
    .filter((section) => needle !== '' || sectionId === null || section.id === sectionId)
    .map((section) => ({
      id: section.id,
      title: section.name,
      data: section.products.filter((product) => searchable(`${product.name} ${product.description ?? ''}`).includes(needle)),
    }))
    .filter((section) => section.data.length > 0);

  const header = (
    <View style={{ gap: spacing.md, paddingBottom: spacing.sm }}>
      {store.cover_url ? (
        <Image
          source={{ uri: store.cover_url }}
          style={{ aspectRatio: 2, borderRadius: radius.lg, backgroundColor: palette.surface }}
          contentFit="cover"
          transition={0}
        />
      ) : null}
      <View style={{ gap: 2 }}>
        <Text style={{ fontWeight: '600' }}>{store.availability}</Text>
        <Text muted>{deliverySummary(store)}</Text>
        {store.free_delivery_over !== null && store.delivery_fee > 0 ? (
          <Text muted>{t('store.freeOver', { amount: formatMoney(store.free_delivery_over, store.currency) })}</Text>
        ) : null}
        <Text muted>
          {[store.rating_count > 0 ? formatRating(store.rating, store.rating_count) : null, ...store.categories].filter(Boolean).join(' · ')}
        </Text>
      </View>
      {store.description ? <Text>{store.description}</Text> : null}
      {place && !store.delivery_district_ids.includes(place.id) ? (
        <Notice tone="warning">{t('store.notDelivering', { place: place.name })}</Notice>
      ) : null}
      {store.type === 'market' || productCount > SEARCH_FROM ? (
        <SearchInput value={text} onChangeText={setText} placeholder={t('store.searchProducts')} />
      ) : null}
      {allSections.length > 1 && needle === '' ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.sm }}>
          <Chip label={t('store.allProducts')} active={sectionId === null} onPress={() => setSectionId(null)} />
          {allSections.map((section) => (
            <Chip key={section.id} label={section.name} active={sectionId === section.id} onPress={() => setSectionId(section.id)} />
          ))}
        </ScrollView>
      ) : null}
    </View>
  );

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <Stack.Screen
        options={{
          title: store.name,
          headerRight: () => (
            <Pressable accessibilityRole="button" accessibilityLabel={t('order.call')} hitSlop={10} onPress={() => Linking.openURL(phoneLink(store.phone))}>
              <Ionicons name="call-outline" size={22} color={palette.accent} />
            </Pressable>
          ),
        }}
      />
      <SectionList
        sections={sections}
        keyExtractor={(product) => String(product.id)}
        contentContainerStyle={{ padding: spacing.md }}
        stickySectionHeadersEnabled={false}
        keyboardShouldPersistTaps="handled"
        ListHeaderComponent={header}
        ListEmptyComponent={
          <Centered>
            <Text muted>{t('store.noProducts')}</Text>
          </Centered>
        }
        renderSectionHeader={({ section }) => (
          <Text variant="heading" style={{ paddingTop: spacing.md }}>
            {section.title}
          </Text>
        )}
        renderItem={({ item }) => (
          <ProductRow
            product={item}
            currency={store.currency}
            onOpen={() => router.push({ pathname: '/product/[id]', params: { id: String(item.id), store: String(store.id) } })}
            onAdd={() => add(store, { product_id: item.id, quantity: 1, choices: [], note: null })}
          />
        )}
        refreshControl={<Refresh refreshing={menu.isRefetching} onRefresh={menu.refetch} />}
      />
      <BasketBar basket={basket} detail={quote.data ? formatMoney(quote.data.subtotal, store.currency) : undefined} />
    </SafeAreaView>
  );
}
