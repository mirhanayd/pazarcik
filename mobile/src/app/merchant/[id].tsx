import { useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, FlatList, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { AuthGate } from '@/components/AuthGate';
import { MerchantHistory } from '@/components/MerchantHistory';
import { MerchantLinks } from '@/components/MerchantLinks';
import { MerchantOrder } from '@/components/MerchantOrder';
import { MerchantOverview } from '@/components/MerchantOverview';
import { MerchantProducts } from '@/components/MerchantProducts';
import { MerchantSetup } from '@/components/MerchantSetup';
import { Centered, Failed, Loading, Notice, Refresh, Segmented, Text, Toggle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { t } from '@/lib/i18n';
import { useMyStores, useStoreOrders } from '@/lib/queries';
import { spacing } from '@/lib/theme';
import type { OwnedStore } from '@/lib/types';

type Section = 'overview' | 'orders' | 'products' | 'history';

export default function MerchantStoreScreen() {
  const { id, section } = useLocalSearchParams<{ id: string; section?: string }>();

  return (
    <AuthGate>
      <MerchantStore id={Number(id)} opening={section === 'orders' ? 'orders' : 'overview'} />
    </AuthGate>
  );
}

function MerchantStore({ id, opening }: { id: number; opening: Section }) {
  const stores = useMyStores(true);
  const store = stores.data?.data.find((item) => item.id === id);

  if (stores.isLoading) {
    return <Loading />;
  }

  if (!store) {
    return <Failed onRetry={() => stores.refetch()} />;
  }

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <Stack.Screen options={{ title: store.name }} />
      {store.was_ever_live ? (
        <ControlPanel store={store} opening={opening} />
      ) : (
        <ScrollView
          contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }}
          refreshControl={<Refresh refreshing={stores.isRefetching} onRefresh={stores.refetch} />}
        >
          <MerchantSetup store={store} />
          {store.setup ? null : <MerchantLinks store={store} />}
        </ScrollView>
      )}
    </SafeAreaView>
  );
}

function ControlPanel({ store, opening }: { store: OwnedStore; opening: Section }) {
  const queryClient = useQueryClient();
  const [section, setSection] = useState(opening);
  const options: { value: Section; label: string; marked?: boolean }[] = [
    { value: 'overview', label: t('merchant.overview') },
    { value: 'orders', label: t('merchant.orders'), marked: store.waiting_orders > 0 },
    { value: 'products', label: t(`merchant.products.${store.type}`) },
    { value: 'history', label: t('merchant.history') },
  ];

  const setAccepting = async (accepting: boolean) => {
    try {
      await api('POST', `/me/stores/${store.id}/accepting`, { json: { accepting } });
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores'], exact: true });
    } catch (error) {
      Alert.alert(errorMessage(error));
    }
  };

  return (
    <>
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
          <Notice tone="warning">{store.status_hint ?? store.status_label}</Notice>
        )}
        <Segmented options={options} value={section} onChange={setSection} />
      </View>
      {section === 'overview' ? <MerchantOverview store={store} onShowOrders={() => setSection('orders')} /> : null}
      {section === 'orders' ? <OpenOrders store={store} /> : null}
      {section === 'products' ? <MerchantProducts store={store} /> : null}
      {section === 'history' ? <MerchantHistory store={store} /> : null}
    </>
  );
}

function OpenOrders({ store }: { store: OwnedStore }) {
  const orders = useStoreOrders(store.id);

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
          <Text muted>{t('merchant.noOrders')}</Text>
        </Centered>
      }
      refreshControl={<Refresh refreshing={orders.isRefetching} onRefresh={orders.refetch} />}
    />
  );
}
