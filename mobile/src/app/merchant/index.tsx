import { Link } from 'expo-router';
import { FlatList, Linking, Pressable, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { storeIcons } from '@/components/StoreRow';
import { Button, Failed, Loading, Picture, Refresh, Text } from '@/components/ui';
import { t } from '@/lib/i18n';
import { useMyStores } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { OwnedStore } from '@/lib/types';

export default function MerchantScreen() {
  return (
    <AuthGate>
      <Stores />
    </AuthGate>
  );
}

function Stores() {
  const stores = useMyStores(true);

  if (stores.isLoading) {
    return <Loading />;
  }

  if (!stores.data) {
    return <Failed onRetry={() => stores.refetch()} />;
  }

  const { data, panel_url: panelUrl } = stores.data;

  return (
    <FlatList
      data={data}
      keyExtractor={(store) => String(store.id)}
      renderItem={({ item }) => <StoreItem store={item} />}
      contentContainerStyle={{ padding: spacing.md }}
      refreshControl={<Refresh refreshing={stores.isRefetching} onRefresh={stores.refetch} />}
      ListEmptyComponent={
        <Text muted style={{ textAlign: 'center', paddingVertical: spacing.lg }}>
          {t('merchant.empty')}
        </Text>
      }
      ListFooterComponent={
        <Button
          title={data.length > 0 ? t('merchant.manage') : t('merchant.join')}
          kind={data.length > 0 ? 'secondary' : 'primary'}
          onPress={() => Linking.openURL(panelUrl)}
          style={{ marginTop: spacing.lg }}
        />
      }
    />
  );
}

function StoreItem({ store }: { store: OwnedStore }) {
  const palette = usePalette();
  const waiting = store.waiting_orders > 0;

  return (
    <Link href={{ pathname: '/merchant/[id]', params: { id: String(store.id) } }} asChild>
      <Pressable
        accessibilityRole="link"
        style={{
          flexDirection: 'row',
          alignItems: 'center',
          gap: spacing.md,
          paddingVertical: spacing.md,
          borderBottomWidth: 1,
          borderBottomColor: palette.border,
        }}
      >
        <Picture url={store.cover_url} icon={storeIcons[store.type]} size={56} />
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={{ fontWeight: '600' }} numberOfLines={1}>
            {store.name}
          </Text>
          <Text variant="caption" style={{ color: waiting ? palette.accent : palette.textSecondary, fontWeight: waiting ? '600' : '400' }}>
            {waiting
              ? t('merchant.waiting', { count: store.waiting_orders })
              : store.status === 'approved'
                ? store.availability
                : store.status_label}
          </Text>
        </View>
        <Text muted>›</Text>
      </Pressable>
    </Link>
  );
}
