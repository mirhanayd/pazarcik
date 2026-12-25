import { useState } from 'react';
import { View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ListingFeed } from '@/components/ListingFeed';
import { StoreList } from '@/components/StoreList';
import { Segmented, Text } from '@/components/ui';
import { t } from '@/lib/i18n';
import { spacing } from '@/lib/theme';
import type { StoreType } from '@/lib/types';

type Service = 'listings' | StoreType;

const SERVICES: Service[] = ['listings', 'restaurant', 'market'];

export default function HomeScreen() {
  const [service, setService] = useState<Service>('listings');

  return (
    <SafeAreaView edges={['top']} style={{ flex: 1 }}>
      <View style={{ paddingHorizontal: spacing.md, paddingTop: spacing.sm, gap: spacing.sm }}>
        <Text variant="title">{t('home.title')}</Text>
        <Segmented options={SERVICES.map((value) => ({ value, label: t(`service.${value}`) }))} value={service} onChange={setService} />
      </View>
      <View style={{ flex: 1, display: service === 'listings' ? 'flex' : 'none' }}>
        <ListingFeed />
      </View>
      {service === 'listings' ? null : <StoreList key={service} type={service} />}
    </SafeAreaView>
  );
}
