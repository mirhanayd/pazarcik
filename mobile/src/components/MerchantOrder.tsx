import { useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, Linking, Pressable, View } from 'react-native';
import { api, errorMessage } from '@/lib/api';
import { formatMoment, formatTime, phoneLink } from '@/lib/format';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
import type { Order, OwnedStore, StoreOrders } from '@/lib/types';
import { OptionSheet } from './OptionSheet';
import { OrderItems } from './OrderItems';
import { Button, Card, Notice, Text } from './ui';

function timing(order: Order): string {
  return [
    order.is_open ? formatTime(order.created_at) : formatMoment(order.created_at),
    order.answer_due_at ? t('merchant.answerBy', { time: formatTime(order.answer_due_at) }) : null,
    order.is_open && order.expected_at ? t('order.expected', { time: formatTime(order.expected_at) }) : null,
  ]
    .filter(Boolean)
    .join(' · ');
}

export function MerchantOrder({
  store,
  order,
  minutes,
  reasons,
}: {
  store: OwnedStore;
  order: Order;
  minutes: StoreOrders['minutes'];
  reasons: StoreOrders['reasons'];
}) {
  const palette = usePalette();
  const queryClient = useQueryClient();
  const [sheet, setSheet] = useState<'accept' | 'cancel' | null>(null);
  const [busy, setBusy] = useState(false);
  const choices = [...new Set([...minutes, store.delivery_minutes])].sort((first, second) => first - second);

  const act = async (action: 'accept' | 'dispatch' | 'complete' | 'cancel', json: Record<string, unknown> = {}) => {
    setBusy(true);

    try {
      await api('POST', `/me/stores/${store.id}/orders/${order.code}/${action}`, { json });
    } catch (error) {
      Alert.alert(errorMessage(error));
    } finally {
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores'] });
      setBusy(false);
    }
  };

  return (
    <Card>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'baseline', gap: spacing.md }}>
        <Text variant="heading">{order.code}</Text>
        <Text variant="caption" muted>
          {order.status_label}
        </Text>
      </View>
      <Text variant="caption" muted>
        {timing(order)}
      </Text>
      <OrderItems order={order} />
      {order.note ? <Notice tone="warning">{order.note}</Notice> : null}
      <View style={{ gap: 2 }}>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: spacing.md }}>
          <Text style={{ fontWeight: '600', flexShrink: 1 }}>{order.customer.name}</Text>
          <Pressable accessibilityRole="link" onPress={() => Linking.openURL(phoneLink(order.customer.phone))} hitSlop={10}>
            <Text style={{ color: palette.accent }}>{order.customer.phone}</Text>
          </Pressable>
        </View>
        <Text>{[order.customer.address, order.customer.place].join(', ')}</Text>
        <Text muted>{t(`payment.${order.payment_method}`)}</Text>
      </View>
      {order.cancellation ? <Text muted>{order.cancellation}</Text> : null}
      {order.review ? <Text muted>{order.review}</Text> : null}
      {order.is_open ? (
        <View style={{ gap: spacing.sm }}>
          {order.status === 'pending' ? <Button title={t('merchant.accept')} onPress={() => setSheet('accept')} loading={busy} /> : null}
          {order.status === 'preparing' ? <Button title={t('merchant.dispatch')} onPress={() => act('dispatch')} loading={busy} /> : null}
          {order.status === 'on_the_way' ? <Button title={t('merchant.complete')} onPress={() => act('complete')} loading={busy} /> : null}
          <Button
            title={order.status === 'pending' ? t('merchant.reject') : t('order.cancel')}
            kind="danger"
            onPress={() => setSheet('cancel')}
            disabled={busy}
          />
        </View>
      ) : null}
      <OptionSheet
        visible={sheet === 'accept'}
        title={t('merchant.readyIn')}
        options={choices.map((value) => ({ value, label: t('store.minutes', { count: value }) }))}
        selected={store.delivery_minutes}
        onSelect={(value) => act('accept', { minutes: value })}
        onClose={() => setSheet(null)}
      />
      <OptionSheet
        visible={sheet === 'cancel'}
        title={t('merchant.reason')}
        options={reasons.map((reason) => ({ value: reason.key, label: reason.name }))}
        onSelect={(reason) => act('cancel', { reason })}
        onClose={() => setSheet(null)}
      />
    </Card>
  );
}
