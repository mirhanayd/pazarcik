import { useState } from 'react';
import { View, type GestureResponderEvent } from 'react-native';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
import type { Sales } from '@/lib/types';
import { Text } from './ui';

const PLOT_HEIGHT = 160;

const LABEL_HEIGHT = 16;

const LABEL_WIDTH = 56;

const small = { fontSize: 11, lineHeight: LABEL_HEIGHT };

export function SalesChart({ sales, currency }: { sales: Sales; currency: string }) {
  const palette = usePalette();
  const { days, ticks } = sales;
  const highest = days.reduce((best, day, index) => (day.revenue > days[best].revenue ? index : best), 0);
  const [selected, setSelected] = useState(highest);
  const [width, setWidth] = useState(0);
  const day = days[selected];
  const amount = formatMoney(day.revenue, currency);
  const orders = `${t('merchant.orderCount')}: ${day.orders}`;
  const slot = width / days.length;

  const select = (index: number) => setSelected(Math.min(days.length - 1, Math.max(0, index)));

  const follow = (event: GestureResponderEvent) => {
    if (slot > 0) {
      select(Math.floor(event.nativeEvent.locationX / slot));
    }
  };

  return (
    <View style={{ gap: spacing.md }}>
      <View style={{ gap: 2 }}>
        <Text style={{ fontWeight: '600' }}>{amount}</Text>
        <Text variant="caption" muted>
          {`${day.name} · ${orders}`}
        </Text>
      </View>
      <View style={{ flexDirection: 'row', gap: spacing.sm }}>
        <View style={{ flex: 1 }} onLayout={(event) => setWidth(event.nativeEvent.layout.width)}>
          <View
            accessible
            accessibilityRole="adjustable"
            accessibilityLabel={t('merchant.dailyRevenue')}
            accessibilityValue={{ text: `${day.name}, ${amount}, ${orders}` }}
            accessibilityActions={[{ name: 'increment' }, { name: 'decrement' }]}
            onAccessibilityAction={(event) => select(selected + (event.nativeEvent.actionName === 'increment' ? 1 : -1))}
            onStartShouldSetResponder={() => true}
            onResponderGrant={follow}
            onResponderMove={follow}
            style={{ height: PLOT_HEIGHT, pointerEvents: 'box-only' }}
          >
            <View style={{ position: 'absolute', top: 0, right: 0, bottom: 0, left: 0, justifyContent: 'space-between' }}>
              {ticks.map((tick) => (
                <View key={tick} style={{ height: 1, marginVertical: -0.5, backgroundColor: palette.border }} />
              ))}
            </View>
            <View style={{ flex: 1, flexDirection: 'row' }}>
              {days.map((item, index) => (
                <View key={item.name} style={{ flex: 1, alignItems: 'center', justifyContent: 'flex-end', paddingHorizontal: 1 }}>
                  {index === selected ? <View style={{ flex: 1, width: 1, backgroundColor: palette.textSecondary }} /> : null}
                  <View
                    style={{
                      width: '100%',
                      maxWidth: 24,
                      height: `${item.height}%`,
                      borderTopLeftRadius: 4,
                      borderTopRightRadius: 4,
                      backgroundColor: palette.chart,
                    }}
                  />
                </View>
              ))}
            </View>
          </View>
          <View style={{ height: LABEL_HEIGHT, marginTop: spacing.xs }}>
            {days.map((item, index) =>
              item.label ? (
                <Text
                  key={item.name}
                  muted
                  numberOfLines={1}
                  style={[small, { position: 'absolute', left: (index + 0.5) * slot - LABEL_WIDTH / 2, width: LABEL_WIDTH, textAlign: 'center' }]}
                >
                  {item.label}
                </Text>
              ) : null,
            )}
          </View>
        </View>
        <View style={{ height: PLOT_HEIGHT + LABEL_HEIGHT, marginTop: -LABEL_HEIGHT / 2, justifyContent: 'space-between' }}>
          {[...ticks].reverse().map((tick) => (
            <Text key={tick} muted style={[small, { textAlign: 'right' }]}>
              {formatMoney(tick, currency)}
            </Text>
          ))}
        </View>
      </View>
    </View>
  );
}
