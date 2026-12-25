import { Link } from 'expo-router';
import { Pressable, View } from 'react-native';
import { formatTime } from '@/lib/format';
import { t } from '@/lib/i18n';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { Order } from '@/lib/types';
import { Text } from './ui';

export function OrderStrip({ order }: { order: Order }) {
  const palette = usePalette();
  const detail = [order.store.name, order.expected_at ? t('order.expected', { time: formatTime(order.expected_at) }) : null];

  return (
    <Link href={{ pathname: '/orders/[code]', params: { code: order.code } }} asChild>
      <Pressable
        accessibilityRole="link"
        style={{
          flexDirection: 'row',
          alignItems: 'center',
          gap: spacing.md,
          padding: spacing.md,
          borderRadius: radius.md,
          backgroundColor: palette.accentSoft,
        }}
      >
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={{ fontWeight: '600' }}>{t(`order.headline.${order.status}`)}</Text>
          <Text variant="caption" muted numberOfLines={1}>
            {detail.filter(Boolean).join(' · ')}
          </Text>
        </View>
        <Text muted>›</Text>
      </Pressable>
    </Link>
  );
}
