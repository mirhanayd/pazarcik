import { Link } from 'expo-router';
import { ActivityIndicator, FlatList, Pressable, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { storeIcons } from '@/components/StoreRow';
import { Centered, Failed, Loading, Picture, Refresh, Text } from '@/components/ui';
import { formatMoment, formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useOrders } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { Order } from '@/lib/types';

export default function OrdersScreen() {
  return (
    <AuthGate>
      <Orders />
    </AuthGate>
  );
}

function Orders() {
  const orders = useOrders(true);

  if (orders.isLoading) {
    return <Loading />;
  }

  if (!orders.data) {
    return <Failed onRetry={() => orders.refetch()} />;
  }

  return (
    <FlatList
      data={orders.data.pages.flatMap((page) => page.data)}
      keyExtractor={(order) => order.code}
      renderItem={({ item }) => <OrderRow order={item} />}
      ListEmptyComponent={
        <Centered>
          <Text muted>{t('orders.empty')}</Text>
        </Centered>
      }
      ListFooterComponent={orders.isFetchingNextPage ? <ActivityIndicator /> : undefined}
      refreshControl={<Refresh refreshing={orders.isRefetching} onRefresh={orders.refetch} />}
      onEndReached={() => {
        if (orders.hasNextPage && !orders.isFetchingNextPage) {
          orders.fetchNextPage();
        }
      }}
      onEndReachedThreshold={0.5}
    />
  );
}

function OrderRow({ order }: { order: Order }) {
  const palette = usePalette();

  return (
    <Link href={{ pathname: '/orders/[code]', params: { code: order.code } }} asChild>
      <Pressable
        accessibilityRole="link"
        style={{
          flexDirection: 'row',
          alignItems: 'center',
          gap: spacing.md,
          padding: spacing.md,
          borderBottomWidth: 1,
          borderBottomColor: palette.border,
        }}
      >
        <Picture url={order.store.cover_url} icon={storeIcons[order.store.type]} size={56} />
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={{ fontWeight: '600' }} numberOfLines={1}>
            {order.store.name}
          </Text>
          <Text variant="caption" muted>
            {formatMoment(order.created_at)}
          </Text>
          <Text variant="caption" style={{ color: order.is_open ? palette.accent : palette.textSecondary }}>
            {order.status_label}
          </Text>
        </View>
        <Text>{formatMoney(order.total, order.currency)}</Text>
      </Pressable>
    </Link>
  );
}
