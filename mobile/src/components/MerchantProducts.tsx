import { useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, FlatList, Linking, Pressable, View } from 'react-native';
import { api, errorMessage } from '@/lib/api';
import { formatMoney, searchable } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useStoreProducts } from '@/lib/queries';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { OwnedStore, Product } from '@/lib/types';
import { Sheet } from './Sheet';
import { Button, Centered, Failed, Field, Loading, Refresh, SearchInput, Text, Toggle } from './ui';

const SEARCHABLE_FROM = 6;

function useProductChange(store: OwnedStore) {
  const queryClient = useQueryClient();

  return async (product: Product, action: 'availability' | 'stock', json: Record<string, unknown>) => {
    await api('POST', `/me/stores/${store.id}/products/${product.id}/${action}`, { json });
    queryClient.invalidateQueries({ queryKey: ['store', store.id] });
    await queryClient.invalidateQueries({ queryKey: ['me', 'stores', store.id] });
  };
}

export function MerchantProducts({ store }: { store: OwnedStore }) {
  const products = useStoreProducts(store.id);
  const [text, setText] = useState('');
  const [stocking, setStocking] = useState<Product | null>(null);

  if (products.isLoading) {
    return <Loading />;
  }

  if (!products.data) {
    return <Failed onRetry={() => products.refetch()} />;
  }

  const all = products.data.data;
  const needle = searchable(text.trim());

  return (
    <>
      <FlatList
        data={all.filter((product) => searchable(product.name).includes(needle))}
        keyExtractor={(product) => String(product.id)}
        renderItem={({ item }) => <ProductSwitch store={store} product={item} onStock={() => setStocking(item)} />}
        contentContainerStyle={{ padding: spacing.md }}
        keyboardShouldPersistTaps="handled"
        ListHeaderComponent={
          <View style={{ gap: spacing.sm, paddingBottom: spacing.sm }}>
            <Button title={t('merchant.addProduct')} kind="secondary" onPress={() => Linking.openURL(store.links.new_product)} />
            {all.length >= SEARCHABLE_FROM ? <SearchInput value={text} onChangeText={setText} placeholder={t('store.searchProducts')} /> : null}
          </View>
        }
        ListEmptyComponent={
          <Centered>
            <Text muted>{t('store.noProducts')}</Text>
          </Centered>
        }
        refreshControl={<Refresh refreshing={products.isRefetching} onRefresh={products.refetch} />}
      />
      {stocking ? <StockSheet store={store} product={stocking} onClose={() => setStocking(null)} /> : null}
    </>
  );
}

function ProductSwitch({ store, product, onStock }: { store: OwnedStore; product: Product; onStock: () => void }) {
  const palette = usePalette();
  const change = useProductChange(store);
  const countsStock = store.type === 'market';
  const details = [
    formatMoney(product.price, store.currency),
    product.stock !== null && !countsStock ? t('merchant.stock', { count: product.stock }) : null,
    product.is_orderable ? null : t('store.soldOut'),
  ];

  const setAvailable = async (available: boolean) => {
    try {
      await change(product, 'availability', { available });
    } catch (error) {
      Alert.alert(errorMessage(error));
    }
  };

  return (
    <View
      style={{
        flexDirection: 'row',
        alignItems: 'center',
        gap: spacing.md,
        paddingVertical: spacing.sm,
        borderBottomWidth: 1,
        borderBottomColor: palette.border,
      }}
    >
      <View style={{ flex: 1, gap: 2 }}>
        <Text>{product.name}</Text>
        <Text variant="caption" muted>
          {details.filter(Boolean).join(' · ')}
        </Text>
      </View>
      {countsStock ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={`${product.name}, ${t('merchant.stockField')}: ${product.stock ?? '∞'}`}
          onPress={onStock}
          style={{
            minWidth: 56,
            minHeight: 44,
            paddingHorizontal: spacing.sm,
            alignItems: 'center',
            justifyContent: 'center',
            borderWidth: 1,
            borderColor: palette.border,
            borderRadius: radius.sm,
          }}
        >
          <Text>{product.stock ?? '∞'}</Text>
        </Pressable>
      ) : null}
      <Toggle label={product.name} value={product.is_available} onChange={setAvailable} />
    </View>
  );
}

function StockSheet({ store, product, onClose }: { store: OwnedStore; product: Product; onClose: () => void }) {
  const change = useProductChange(store);
  const [text, setText] = useState(product.stock === null ? '' : String(product.stock));
  const [problem, setProblem] = useState<string>();
  const [busy, setBusy] = useState(false);

  const save = async () => {
    setBusy(true);
    setProblem(undefined);

    try {
      await change(product, 'stock', { stock: text === '' ? null : Number(text) });
      onClose();
    } catch (error) {
      setProblem(errorMessage(error));
      setBusy(false);
    }
  };

  return (
    <Sheet visible title={product.name} onClose={onClose}>
      <View style={{ padding: spacing.md, gap: spacing.lg }}>
        <Field
          label={t('merchant.stockField')}
          hint={t('merchant.stockHint')}
          value={text}
          onChangeText={(value) => setText(value.replace(/\D/g, ''))}
          keyboardType="number-pad"
          maxLength={6}
          autoFocus
          error={problem}
        />
        <Button title={t('common.save')} onPress={save} loading={busy} />
      </View>
    </Sheet>
  );
}
