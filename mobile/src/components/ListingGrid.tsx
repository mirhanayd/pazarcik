import type { ReactElement } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, View } from 'react-native';
import { spacing } from '@/lib/theme';
import type { Listing } from '@/lib/types';
import { ListingCard } from './ListingCard';
import { Text } from './ui';

export function ListingGrid({
  listings,
  header,
  empty,
  refreshing = false,
  onRefresh,
  onEndReached,
  loadingMore = false,
}: {
  listings: Listing[];
  header?: ReactElement;
  empty: string;
  refreshing?: boolean;
  onRefresh?: () => void;
  onEndReached?: () => void;
  loadingMore?: boolean;
}) {
  return (
    <FlatList
      data={listings}
      keyExtractor={(item) => String(item.id)}
      numColumns={2}
      columnWrapperStyle={{ gap: spacing.md }}
      contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }}
      ListHeaderComponent={header}
      ListEmptyComponent={
        refreshing ? undefined : (
          <View style={{ paddingVertical: spacing.xl, alignItems: 'center' }}>
            <Text muted>{empty}</Text>
          </View>
        )
      }
      ListFooterComponent={loadingMore ? <ActivityIndicator /> : undefined}
      renderItem={({ item }) => <ListingCard listing={item} />}
      refreshControl={onRefresh ? <RefreshControl refreshing={refreshing} onRefresh={onRefresh} /> : undefined}
      onEndReached={onEndReached}
      onEndReachedThreshold={0.5}
    />
  );
}
