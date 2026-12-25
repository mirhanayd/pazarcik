import { Pressable, View } from 'react-native';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
import type { Product } from '@/lib/types';
import { Picture, RoundButton, Text } from './ui';

export function ProductRow({
  product,
  currency,
  onOpen,
  onAdd,
}: {
  product: Product;
  currency: string;
  onOpen: () => void;
  onAdd: () => void;
}) {
  const palette = usePalette();

  return (
    <View
      style={{
        flexDirection: 'row',
        alignItems: 'center',
        gap: spacing.md,
        borderBottomWidth: 1,
        borderBottomColor: palette.border,
        opacity: product.is_orderable ? 1 : 0.5,
      }}
    >
      <Pressable
        accessibilityRole="button"
        onPress={onOpen}
        disabled={!product.is_orderable}
        style={{ flex: 1, flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingVertical: spacing.md }}
      >
        {product.photo_url ? <Picture url={product.photo_url} icon="image-outline" size={72} /> : null}
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={{ fontWeight: '600' }}>{product.name}</Text>
          {product.description ? (
            <Text variant="caption" muted numberOfLines={2}>
              {product.description}
            </Text>
          ) : null}
          <Text>
            {formatMoney(product.price, currency)}
            {product.unit ? <Text variant="caption" muted>{` / ${product.unit}`}</Text> : null}
          </Text>
        </View>
      </Pressable>
      {product.is_orderable ? (
        <RoundButton icon="add" label={t('store.add', { name: product.name })} onPress={product.options.length > 0 ? onOpen : onAdd} />
      ) : (
        <Text variant="caption" muted>
          {t('store.soldOut')}
        </Text>
      )}
    </View>
  );
}
