import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { formatAverage, formatDay, formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useStoreOverview } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { OwnedStore, Sales, StoreOverview } from '@/lib/types';
import { MerchantLinks } from './MerchantLinks';
import { SalesChart } from './SalesChart';
import { Card, Failed, Loading, Refresh, Segmented, Text } from './ui';

const PAIRS = { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.md } as const;

const HALF = { flexGrow: 1, flexBasis: '40%' } as const;

export function MerchantOverview({ store, onShowOrders }: { store: OwnedStore; onShowOrders: () => void }) {
  const palette = usePalette();
  const [period, setPeriod] = useState(7);
  const overview = useStoreOverview(store.id, period);

  if (overview.isLoading) {
    return <Loading />;
  }

  if (!overview.data) {
    return <Failed onRetry={() => overview.refetch()} />;
  }

  const { today, sales, best_sellers: bestSellers, shortages, reviews } = overview.data.data;
  const money = (amount: number) => formatMoney(amount, store.currency);

  return (
    <ScrollView
      contentContainerStyle={{ padding: spacing.md, gap: spacing.md }}
      refreshControl={<Refresh refreshing={overview.isRefetching} onRefresh={overview.refetch} />}
    >
      <View style={PAIRS}>
        <Pressable accessibilityRole="button" onPress={onShowOrders} style={HALF}>
          <Card>
            <Figure
              label={t('merchant.openOrders')}
              value={String(store.open_orders)}
              note={t('merchant.awaiting', { count: store.waiting_orders })}
              urgent={store.waiting_orders > 0}
            />
          </Card>
        </Pressable>
        <Card style={HALF}>
          <Figure
            label={t('merchant.ordersToday')}
            value={String(today.orders)}
            note={t('merchant.deliveredToday', { count: today.delivered })}
          />
        </Card>
        <Card style={HALF}>
          <Figure label={t('merchant.revenueToday')} value={money(today.revenue)} note={t('merchant.revenueHint')} />
        </Card>
        <Card style={HALF}>
          <Figure
            label={t('merchant.rating')}
            value={store.rating_count > 0 ? formatAverage(store.rating) : '—'}
            note={t('merchant.ratingCount', { count: store.rating_count })}
          />
        </Card>
      </View>

      <Card>
        <Text variant="heading">{t('merchant.sales')}</Text>
        <Segmented
          options={sales.periods.map((days) => ({ value: String(days), label: t('merchant.lastDays', { count: days }) }))}
          value={String(period)}
          onChange={(days) => setPeriod(Number(days))}
        />
        <SalesFigures sales={sales} money={money} />
        {sales.revenue > 0 ? (
          <SalesChart key={sales.period} sales={sales} currency={store.currency} />
        ) : (
          <Text muted>{t('merchant.noSales')}</Text>
        )}
      </Card>

      {bestSellers.length > 0 ? (
        <Card>
          <Text variant="heading">{t('merchant.bestSellers')}</Text>
          {bestSellers.map((item) => (
            <Line key={item.name} name={item.name} note={t('merchant.sold', { count: item.quantity })} value={money(item.total)} />
          ))}
        </Card>
      ) : null}

      {shortages.length > 0 ? (
        <Card>
          <Text variant="heading">{t(`merchant.shortages.${store.type}`)}</Text>
          {shortages.map((product) => (
            <View key={product.id} style={{ flexDirection: 'row', justifyContent: 'space-between', gap: spacing.md }}>
              <Text style={{ flex: 1 }}>{product.name}</Text>
              <Text style={{ color: product.is_orderable ? palette.textSecondary : palette.danger }}>{product.label}</Text>
            </View>
          ))}
        </Card>
      ) : null}

      {reviews.length > 0 ? (
        <Card>
          <Text variant="heading">{t('merchant.reviews')}</Text>
          {reviews.map((review) => (
            <Review key={review.code} review={review} />
          ))}
        </Card>
      ) : null}

      <MerchantLinks store={store} />
    </ScrollView>
  );
}

function SalesFigures({ sales, money }: { sales: Sales; money: (amount: number) => string }) {
  return (
    <View style={PAIRS}>
      <View style={HALF}>
        <Figure label={t('merchant.revenue')} value={money(sales.revenue)} note={sales.revenue_change} />
      </View>
      <View style={HALF}>
        <Figure label={t('merchant.orderCount')} value={String(sales.orders)} note={sales.orders_change} />
      </View>
      <View style={HALF}>
        <Figure label={t('merchant.averageBasket')} value={money(sales.average_basket)} />
      </View>
      <View style={HALF}>
        <Figure label={t('merchant.cancelled')} value={String(sales.cancelled)} />
      </View>
    </View>
  );
}

function Figure({ label, value, note, urgent = false }: { label: string; value: string; note?: string | null; urgent?: boolean }) {
  const palette = usePalette();

  return (
    <View style={{ gap: 2 }}>
      <Text variant="caption" muted>
        {label}
      </Text>
      <Text variant="heading">{value}</Text>
      {note ? (
        <Text variant="caption" style={{ color: urgent ? palette.danger : palette.textSecondary, fontWeight: urgent ? '600' : '400' }}>
          {note}
        </Text>
      ) : null}
    </View>
  );
}

function Line({ name, note, value }: { name: string; note: string; value: string }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'baseline', gap: spacing.md }}>
      <Text style={{ flex: 1 }}>{name}</Text>
      <Text variant="caption" muted>
        {note}
      </Text>
      <Text>{value}</Text>
    </View>
  );
}

function Review({ review }: { review: StoreOverview['reviews'][number] }) {
  return (
    <View style={{ gap: 2 }}>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: spacing.md }}>
        <Text style={{ fontWeight: '600' }}>{`${review.author} · ★ ${review.rating}`}</Text>
        <Text variant="caption" muted>
          {formatDay(review.at)}
        </Text>
      </View>
      {review.review ? <Text>{review.review}</Text> : null}
    </View>
  );
}
