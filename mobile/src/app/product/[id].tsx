import Ionicons from '@expo/vector-icons/Ionicons';
import { Image } from 'expo-image';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Button, Failed, Field, KeyboardSpace, Loading, Stepper, Text } from '@/components/ui';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useStore } from '@/lib/queries';
import { MAX_QUANTITY, useShopping } from '@/lib/shopping';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { OptionGroup, Product, Store } from '@/lib/types';

export default function ProductScreen() {
  const { id, store } = useLocalSearchParams<{ id: string; store: string }>();
  const menu = useStore(Number(store));
  const product = menu.data?.sections.flatMap((section) => section.products).find((item) => item.id === Number(id));

  if (menu.isLoading) {
    return <Loading />;
  }

  if (!menu.data || !product) {
    return <Failed onRetry={() => menu.refetch()} />;
  }

  return <ProductForm store={menu.data.data} product={product} />;
}

function countIn(group: OptionGroup, chosen: string[]): number {
  return group.choices.filter((choice) => chosen.includes(choice.key)).length;
}

function toggled(group: OptionGroup, key: string, chosen: string[]): string[] {
  if (chosen.includes(key)) {
    return group.min > 0 && group.max === 1 ? chosen : chosen.filter((item) => item !== key);
  }

  if (group.max === 1) {
    return [...chosen.filter((item) => !group.choices.some((choice) => choice.key === item)), key];
  }

  return countIn(group, chosen) < group.max ? [...chosen, key] : chosen;
}

function ProductForm({ store, product }: { store: Store; product: Product }) {
  const palette = usePalette();
  const { add } = useShopping();
  const [chosen, setChosen] = useState<string[]>([]);
  const [quantity, setQuantity] = useState(1);
  const [note, setNote] = useState('');
  const [checked, setChecked] = useState(false);
  const extra = product.options
    .flatMap((group) => group.choices)
    .filter((choice) => chosen.includes(choice.key))
    .reduce((sum, choice) => sum + choice.price, 0);
  const limit = Math.min(MAX_QUANTITY, product.stock ?? MAX_QUANTITY);

  const submit = () => {
    setChecked(true);

    if (product.options.every((group) => countIn(group, chosen) >= group.min)) {
      add(store, { product_id: product.id, quantity, choices: chosen, note: note.trim() || null });
      router.back();
    }
  };

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <Stack.Screen options={{ title: product.name }} />
      <KeyboardSpace>
        <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
          {product.photo_url ? (
            <Image
              source={{ uri: product.photo_url }}
              style={{ aspectRatio: 1.5, borderRadius: radius.lg, backgroundColor: palette.surface }}
              contentFit="cover"
              transition={0}
            />
          ) : null}
          <View style={{ gap: spacing.xs }}>
            {product.description ? <Text>{product.description}</Text> : null}
            <Text muted>
              {[formatMoney(product.price, store.currency), product.unit].filter(Boolean).join(' / ')}
            </Text>
          </View>

          {product.options.map((group) => (
            <View key={group.key}>
              <Text style={{ fontWeight: '600' }}>{group.name}</Text>
              <Text variant="caption" muted>
                {[
                  group.min > 0 ? t('product.required') : t('product.optional'),
                  group.max > 1 ? t('product.upTo', { count: group.max }) : null,
                ]
                  .filter(Boolean)
                  .join(' · ')}
              </Text>
              {group.choices.map((choice) => {
                const active = chosen.includes(choice.key);
                const single = group.max === 1;

                return (
                  <Pressable
                    key={choice.key}
                    accessibilityRole={single ? 'radio' : 'checkbox'}
                    accessibilityState={{ checked: active }}
                    onPress={() => setChosen((current) => toggled(group, choice.key, current))}
                    style={{
                      flexDirection: 'row',
                      alignItems: 'center',
                      gap: spacing.md,
                      paddingVertical: 12,
                      borderBottomWidth: 1,
                      borderBottomColor: palette.border,
                    }}
                  >
                    <Ionicons
                      name={single ? (active ? 'radio-button-on' : 'radio-button-off') : active ? 'checkbox' : 'square-outline'}
                      size={22}
                      color={active ? palette.accent : palette.textSecondary}
                    />
                    <Text style={{ flex: 1 }}>{choice.name}</Text>
                    {choice.price > 0 ? <Text muted>{`+${formatMoney(choice.price, store.currency)}`}</Text> : null}
                  </Pressable>
                );
              })}
              {checked && countIn(group, chosen) < group.min ? (
                <Text variant="caption" style={{ color: palette.danger, paddingTop: spacing.xs }}>
                  {t('product.choose')}
                </Text>
              ) : null}
            </View>
          ))}

          <Field label={t('product.note')} value={note} onChangeText={setNote} maxLength={140} placeholder={t('product.notePlaceholder')} />
        </ScrollView>

        <View style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.md, padding: spacing.md }}>
          <Stepper value={quantity} min={1} max={limit} onChange={setQuantity} />
          <Button
            title={t('product.add', { amount: formatMoney((product.price + extra) * quantity, store.currency) })}
            onPress={submit}
            disabled={!product.is_orderable}
            style={{ flex: 1 }}
          />
        </View>
      </KeyboardSpace>
    </SafeAreaView>
  );
}
