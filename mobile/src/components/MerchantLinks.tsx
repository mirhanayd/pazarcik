import { router } from 'expo-router';
import { Linking, View } from 'react-native';
import { t } from '@/lib/i18n';
import { spacing } from '@/lib/theme';
import type { OwnedStore } from '@/lib/types';
import { Row, Text } from './ui';

export function MerchantLinks({ store }: { store: OwnedStore }) {
  return (
    <View style={{ gap: spacing.sm }}>
      <View>
        {store.status === 'approved' ? (
          <Row label={t('merchant.viewPage')} onPress={() => router.push({ pathname: '/store/[id]', params: { id: String(store.id) } })} />
        ) : null}
        <Row label={t(`merchant.products.${store.type}`)} value="↗" onPress={() => Linking.openURL(store.links.products)} />
        <Row label={t('merchant.settings')} value="↗" onPress={() => Linking.openURL(store.links.settings)} />
      </View>
      <Text variant="caption" muted>
        {t('merchant.setup.browser')}
      </Text>
    </View>
  );
}
