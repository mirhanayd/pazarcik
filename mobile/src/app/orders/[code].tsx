import Ionicons from '@expo/vector-icons/Ionicons';
import { useQueryClient } from '@tanstack/react-query';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Linking, Pressable, ScrollView, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { OrderItems } from '@/components/OrderItems';
import { Button, Card, Failed, Field, KeyboardSpace, Loading, Refresh, Row, Text } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { formatMoment, formatTime, phoneLink } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useOrder } from '@/lib/queries';
import { useShopping } from '@/lib/shopping';
import { spacing, usePalette } from '@/lib/theme';
import type { Order } from '@/lib/types';

export default function OrderScreen() {
  const { code } = useLocalSearchParams<{ code: string }>();

  return (
    <>
      <Stack.Screen options={{ title: t('order.title', { code }) }} />
      <AuthGate>
        <OrderDetail code={code} />
      </AuthGate>
    </>
  );
}

function headlineDetail(order: Order): string {
  if (order.answer_due_at) {
    return t('order.waiting', { time: formatTime(order.answer_due_at) });
  }

  if (order.cancellation) {
    return order.cancellation;
  }

  return order.is_open && order.expected_at ? t('order.expected', { time: formatTime(order.expected_at) }) : formatMoment(order.created_at);
}

function OrderDetail({ code }: { code: string }) {
  const queryClient = useQueryClient();
  const { fill } = useShopping();
  const query = useOrder(code, true);
  const [busy, setBusy] = useState(false);

  if (query.isLoading) {
    return <Loading />;
  }

  if (!query.data) {
    return <Failed onRetry={() => query.refetch()} />;
  }

  const order = query.data.data;

  const cancel = async () => {
    setBusy(true);

    try {
      queryClient.setQueryData(['order', code], await api<{ data: Order }>('POST', `/orders/${code}/cancel`));
      queryClient.invalidateQueries({ queryKey: ['orders'] });
    } catch (error) {
      Alert.alert(errorMessage(error));
      query.refetch();
    } finally {
      setBusy(false);
    }
  };

  const reorder = () => {
    fill(
      order.store,
      order.items.map(({ product_id, quantity, choices, note }) => ({ product_id, quantity, choices, note })),
    );
    router.push({ pathname: '/basket/[id]', params: { id: String(order.store.id) } });
  };

  return (
    <KeyboardSpace>
      <ScrollView
        contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }}
        keyboardShouldPersistTaps="handled"
        refreshControl={<Refresh refreshing={query.isRefetching} onRefresh={query.refetch} />}
      >
        <View style={{ gap: spacing.xs }}>
          <Text variant="title">{t(`order.headline.${order.status}`)}</Text>
          <Text muted>{headlineDetail(order)}</Text>
        </View>

        {order.status === 'cancelled' ? null : <Timeline order={order} />}
        {order.can_review ? <Review order={order} /> : null}

        <Card>
          <Text style={{ fontWeight: '600' }}>{order.store.name}</Text>
          <OrderItems order={order} />
        </Card>

        <Card style={{ gap: spacing.xs }}>
          <Text style={{ fontWeight: '600' }}>{order.customer.name}</Text>
          <Text>{order.customer.phone}</Text>
          <Text>{[order.customer.address, order.customer.place].join(', ')}</Text>
          <Text muted>{t(`payment.${order.payment_method}`)}</Text>
          {order.note ? <Text muted>{order.note}</Text> : null}
        </Card>

        <View style={{ gap: spacing.sm }}>
          {!order.is_open && order.store.is_available ? <Button title={t('order.reorder')} onPress={reorder} /> : null}
          <Row label={order.store.phone} value={t('order.call')} onPress={() => Linking.openURL(phoneLink(order.store.phone))} />
          {order.can_cancel ? (
            <Button
              title={t('order.cancel')}
              kind="danger"
              loading={busy}
              onPress={() =>
                Alert.alert(t('order.cancelConfirm'), undefined, [
                  { text: t('common.cancel'), style: 'cancel' },
                  { text: t('order.cancel'), style: 'destructive', onPress: cancel },
                ])
              }
            />
          ) : null}
        </View>
      </ScrollView>
    </KeyboardSpace>
  );
}

function Timeline({ order }: { order: Order }) {
  const palette = usePalette();

  return (
    <View style={{ gap: spacing.md }}>
      {order.timeline.map((step) => (
        <View key={step.status} style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.md }}>
          <Ionicons
            name={step.at ? 'checkmark-circle' : 'ellipse-outline'}
            size={22}
            color={step.at ? palette.accent : palette.textSecondary}
          />
          <Text muted={!step.at} style={{ flex: 1 }}>
            {step.label}
          </Text>
          {step.at ? <Text muted>{formatTime(step.at)}</Text> : null}
        </View>
      ))}
    </View>
  );
}

function Review({ order }: { order: Order }) {
  const palette = usePalette();
  const queryClient = useQueryClient();
  const [rating, setRating] = useState(0);
  const [review, setReview] = useState('');
  const [busy, setBusy] = useState(false);

  const send = async () => {
    setBusy(true);

    try {
      const response = await api<{ data: Order }>('POST', `/orders/${order.code}/review`, { json: { rating, review: review.trim() || null } });
      queryClient.setQueryData(['order', order.code], response);
      queryClient.invalidateQueries({ queryKey: ['stores'] });
      queryClient.invalidateQueries({ queryKey: ['store', order.store.id] });
    } catch (error) {
      Alert.alert(errorMessage(error));
      setBusy(false);
    }
  };

  return (
    <Card>
      <Text style={{ fontWeight: '600' }}>{t('order.howWasIt')}</Text>
      <View accessibilityRole="radiogroup" style={{ flexDirection: 'row', gap: spacing.sm }}>
        {[1, 2, 3, 4, 5].map((star) => (
          <Pressable
            key={star}
            accessibilityRole="radio"
            accessibilityLabel={t('order.star', { count: star })}
            accessibilityState={{ checked: rating === star }}
            onPress={() => setRating(star)}
            hitSlop={4}
          >
            <Ionicons name={star <= rating ? 'star' : 'star-outline'} size={34} color={palette.accent} />
          </Pressable>
        ))}
      </View>
      {rating > 0 ? (
        <>
          <Field label={t('order.reviewText')} value={review} onChangeText={setReview} multiline maxLength={500} />
          <Button title={t('order.sendReview')} onPress={send} loading={busy} />
        </>
      ) : null}
    </Card>
  );
}
