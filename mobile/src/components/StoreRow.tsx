import { Link } from 'expo-router';
import { Pressable, View } from 'react-native';
import { formatMoney, formatRating } from '@/lib/format';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
import type { Store, StoreType } from '@/lib/types';
import { Picture, Text, type IconName } from './ui';

export const storeIcons: Record<StoreType, IconName> = { restaurant: 'restaurant-outline', market: 'basket-outline' };

export function deliverySummary(store: Store): string {
  return [
    t('store.minutes', { count: store.delivery_minutes }),
    store.delivery_fee > 0 ? t('store.delivery', { amount: formatMoney(store.delivery_fee, store.currency) }) : t('store.freeDelivery'),
    store.minimum_order > 0 ? t('store.minimum', { amount: formatMoney(store.minimum_order, store.currency) }) : null,
  ]
    .filter(Boolean)
    .join(' · ');
}

export function StoreRow({ store }: { store: Store }) {
  const palette = usePalette();

  return (
    <Link href={{ pathname: '/store/[id]', params: { id: String(store.id) } }} asChild>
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
        <Picture url={store.cover_url} icon={storeIcons[store.type]} size={72} />
        <View style={{ flex: 1, gap: 2 }}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: spacing.sm }}>
            <Text style={{ fontWeight: '600', flexShrink: 1 }} numberOfLines={1}>
              {store.name}
            </Text>
            {store.rating_count > 0 ? <Text variant="caption">{formatRating(store.rating, store.rating_count)}</Text> : null}
          </View>
          <Text variant="caption" muted numberOfLines={1}>
            {store.categories.join(' · ')}
          </Text>
          <Text variant="caption" muted={store.is_open} numberOfLines={1}>
            {store.is_open ? deliverySummary(store) : store.availability}
          </Text>
        </View>
      </Pressable>
    </Link>
  );
}
