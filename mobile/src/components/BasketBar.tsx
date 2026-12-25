import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { t } from '@/lib/i18n';
import { basketCount, type Basket } from '@/lib/shopping';
import { radius, spacing, usePalette } from '@/lib/theme';
import { Text } from './ui';

export function BasketBar({ basket, detail }: { basket: Basket | undefined; detail?: string }) {
  const palette = usePalette();

  if (!basket) {
    return null;
  }

  return (
    <View style={{ paddingHorizontal: spacing.md, paddingVertical: spacing.sm }}>
      <Pressable
        accessibilityRole="button"
        onPress={() => router.push({ pathname: '/basket/[id]', params: { id: String(basket.id) } })}
        style={{
          flexDirection: 'row',
          justifyContent: 'space-between',
          gap: spacing.md,
          paddingHorizontal: spacing.md,
          paddingVertical: 14,
          borderRadius: radius.md,
          backgroundColor: palette.accent,
        }}
      >
        <Text style={{ color: palette.accentText, fontWeight: '600' }}>
          {`${t('basket.title')} · ${t('basket.items', { count: basketCount(basket) })}`}
        </Text>
        <Text style={{ color: palette.accentText, flexShrink: 1 }} numberOfLines={1}>
          {detail ?? basket.name}
        </Text>
      </Pressable>
    </View>
  );
}
