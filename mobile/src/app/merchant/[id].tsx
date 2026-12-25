import { useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, FlatList, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { AuthGate } from '@/components/AuthGate';
import { MerchantOrder } from '@/components/MerchantOrder';
import { Centered, Failed, Loading, Notice, Refresh, Segmented, Text, Toggle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useMyStores, useStoreOrders, useStoreProducts } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { OwnedStore, Product } from '@/lib/types';

type Section = 'orders' | 'products' | 'history';

const SECTIONS: Section[] = ['orders', 'products', 'history'];

export default function MerchantStoreScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();

  return (
    <AuthGate>
      <MerchantStore id={Number(id)} />
    </AuthGate>
  );
}

function MerchantStore({ id }: { id: number }) {
  const queryClient = useQueryClient();
  const stores = useMyStores(true);
  const [section, setSection] = useState<Section>('orders');
  const store = stores.data?.data.find((item) => item.id === id);

  if (stores.isLoading) {
    return <Loading />;
  }

  if (!store) {
    return <Failed onRetry={() => stores.refetch()} />;
  }

  const setAccepting = async (accepting: boolean) => {
    try {
      await api('POST', `/me/stores/${id}/accepting`, { json: { accepting } });
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores'], exact: true });
    } catch (error) {
      Alert.alert(errorMessage(error));
    }
  };

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <Stack.Screen options={{ title: store.name }} />
      <View style={{ paddingHorizontal: spacing.md, paddingBottom: spacing.sm, gap: spacing.md }}>
        {store.status === 'approved' ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
            <View style={{ gap: 2 }}>
              <Text>{t('merchant.accepting')}</Text>
              <Text variant="caption" muted>
                {store.availability}
              </Text>
            </View>
            <Toggle label={t('merchant.accepting')} value={store.is_accepting_orders} onChange={setAccepting} />
          </View>
        ) : (
          <Notice tone="warning">{store.status_label}</Notice>
        )}
        <Segmented options={SECTIONS.map((value) => ({ value, label: t(`merchant.${value}`) }))} value={section} onChange={setSection} />
      </View>
      {section === 'products' ? <Products store={store} /> : <Orders key={section} store={store} box={section === 'orders' ? 'open' : 'history'} />}
    </SafeAreaView>
  );
}

function Orders({ store, box }: { store: OwnedStore; box: 'open' | 'history' }) {
  const orders = useStoreOrders(store.id, box, true);

  if (orders.isLoading) {
    return <Loading />;
  }

  if (!orders.data) {
    return <Failed onRetry={() => orders.refetch()} />;
  }

  const { data, minutes, reasons } = orders.data;

  return (
    <FlatList
      data={data}
      keyExtractor={(order) => order.code}
      renderItem={({ item }) => <MerchantOrder store={store} order={item} minutes={minutes} reasons={reasons} />}
      contentContainerStyle={{ padding: spacing.md, gap: spacing.md }}
      ListEmptyComponent={
        <Centered>
          <Text muted>{t(box === 'open' ? 'merchant.noOrders' : 'merchant.noHistory')}</Text>
        </Centered>
      }
      refreshControl={<Refresh refreshing={orders.isRefetching} onRefresh={orders.refetch} />}
    />
  );
}

function Products({ store }: { store: OwnedStore }) {
  const products = useStoreProducts(store.id, true);

  if (products.isLoading) {
    return <Loading />;
  }

  if (!products.data) {
    return <Failed onRetry={() => products.refetch()} />;
  }

  return (
    <FlatList
      data={products.data.data}
      keyExtractor={(product) => String(product.id)}
      renderItem={({ item }) => <ProductSwitch store={store} product={item} />}
      contentContainerStyle={{ padding: spacing.md }}
      ListEmptyComponent={
        <Centered>
          <Text muted>{t('store.noProducts')}</Text>
        </Centered>
      }
      refreshControl={<Refresh refreshing={products.isRefetching} onRefresh={products.refetch} />}
    />
  );
}

function ProductSwitch({ store, product }: { store: OwnedStore; product: Product }) {
  const palette = usePalette();
  const queryClient = useQueryClient();

  const setAvailable = async (available: boolean) => {
    try {
      await api('POST', `/me/stores/${store.id}/products/${product.id}/availability`, { json: { available } });
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores', store.id, 'products'] });
      queryClient.invalidateQueries({ queryKey: ['store', store.id] });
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
          {[
            formatMoney(product.price, store.currency),
            product.stock !== null ? t('merchant.stock', { count: product.stock }) : null,
            product.is_orderable ? null : t('store.soldOut'),
          ]
            .filter(Boolean)
            .join(' · ')}
        </Text>
      </View>
      <Toggle label={product.name} value={product.is_available} onChange={setAvailable} />
    </View>
  );
}
