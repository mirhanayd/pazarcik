import { useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, Linking, Pressable, View } from 'react-native';
import { api, errorMessage } from '@/lib/api';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
import type { OwnedStore } from '@/lib/types';
import { Button, Card, Notice, Text } from './ui';

export function MerchantSetup({ store }: { store: OwnedStore }) {
  const queryClient = useQueryClient();
  const [busy, setBusy] = useState(false);

  if (!store.setup) {
    return store.status_hint ? <Notice tone="warning">{store.status_hint}</Notice> : null;
  }

  const submit = async () => {
    setBusy(true);

    try {
      await api('POST', `/me/stores/${store.id}/submit`);
    } catch (error) {
      Alert.alert(errorMessage(error));
    } finally {
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores'], exact: true });
      setBusy(false);
    }
  };

  return (
    <Card>
      <Text variant="heading">{t('merchant.setup')}</Text>
      {store.review_note ? <Notice tone="warning">{t('merchant.setup.note', { note: store.review_note })}</Notice> : null}
      <View>
        <Step
          label={t('merchant.setup.details')}
          hint={t('merchant.setup.detailsHint')}
          done={store.setup.details}
          onPress={() => Linking.openURL(store.links.settings)}
        />
        <Step
          label={t(`merchant.products.${store.type}`)}
          hint={t('merchant.setup.products')}
          done={store.setup.products}
          onPress={() => Linking.openURL(store.links.new_product)}
        />
      </View>
      <Text variant="caption" muted>
        {t('merchant.setup.browser')}
      </Text>
      <Button title={t('merchant.setup.submit')} onPress={submit} loading={busy} disabled={!store.setup.details || !store.setup.products} />
      <Text variant="caption" muted>
        {t('merchant.setup.submitHint')}
      </Text>
    </Card>
  );
}

function Step({ label, hint, done, onPress }: { label: string; hint: string; done: boolean; onPress: () => void }) {
  const palette = usePalette();

  return (
    <Pressable
      accessibilityRole="link"
      onPress={onPress}
      style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: palette.border }}
    >
      <View style={{ flex: 1, gap: 2 }}>
        <Text>{label}</Text>
        <Text variant="caption" muted>
          {done ? t('merchant.setup.done') : hint}
        </Text>
      </View>
      <Text style={{ color: done ? palette.accent : palette.textSecondary }}>{done ? '✓' : '↗'}</Text>
    </Pressable>
  );
}
