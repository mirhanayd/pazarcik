import { View } from 'react-native';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { spacing } from '@/lib/theme';
import type { Order } from '@/lib/types';
import { Amount, Text } from './ui';

export function OrderItems({ order }: { order: Order }) {
  return (
    <View style={{ gap: spacing.sm }}>
      {order.items.map((item, index) => (
        <View key={`${item.product_id}-${index}`} style={{ flexDirection: 'row', gap: spacing.md }}>
          <Text style={{ fontWeight: '600' }}>{`${item.quantity} ×`}</Text>
          <View style={{ flex: 1, gap: 2 }}>
            <Text>{item.name}</Text>
            {item.choices_label ? (
              <Text variant="caption" muted>
                {item.choices_label}
              </Text>
            ) : null}
            {item.note ? (
              <Text variant="caption" style={{ fontWeight: '600' }}>
                {item.note}
              </Text>
            ) : null}
          </View>
          <Text>{formatMoney(item.total, order.currency)}</Text>
        </View>
      ))}
      <Amount
        label={t('basket.delivery')}
        value={order.delivery_fee > 0 ? formatMoney(order.delivery_fee, order.currency) : t('basket.free')}
      />
      <Amount label={t('basket.total')} value={formatMoney(order.total, order.currency)} strong />
    </View>
  );
}
