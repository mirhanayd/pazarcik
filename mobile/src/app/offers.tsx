import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'expo-router';
import { useState } from 'react';
import { Alert, FlatList, Pressable, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { Button, Centered, Chip, Text } from '@/components/ui';
import { api, ApiError } from '@/lib/api';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';

type Offer = {
  id: number;
  amount_label: string;
  message: string | null;
  status: 'pending' | 'accepted' | 'declined' | 'withdrawn';
  is_mine: boolean;
  listing: { id: number; title: string } | null;
};

export default function OffersScreen() {
  return (
    <AuthGate>
      <Offers />
    </AuthGate>
  );
}

function Offers() {
  const palette = usePalette();
  const queryClient = useQueryClient();
  const [box, setBox] = useState<'received' | 'sent'>('received');
  const offers = useQuery({
    queryKey: ['offers', box],
    queryFn: () => api<{ data: Offer[] }>('GET', '/offers', { query: { box } }),
  });

  const respond = async (offer: Offer, action: 'accept' | 'decline' | 'withdraw') => {
    try {
      await api('POST', `/offers/${offer.id}/${action}`);
      await queryClient.invalidateQueries({ queryKey: ['offers'] });
    } catch (error) {
      Alert.alert(error instanceof ApiError ? error.firstError() : t('common.error'));
    }
  };

  return (
    <FlatList
      data={offers.data?.data ?? []}
      keyExtractor={(item) => String(item.id)}
      contentContainerStyle={{ padding: spacing.md, gap: spacing.md }}
      ListHeaderComponent={
        <View style={{ flexDirection: 'row', gap: spacing.sm }}>
          <Chip label={t('offers.received')} active={box === 'received'} onPress={() => setBox('received')} />
          <Chip label={t('offers.sent')} active={box === 'sent'} onPress={() => setBox('sent')} />
        </View>
      }
      ListEmptyComponent={
        offers.isLoading ? undefined : (
          <Centered>
            <Text muted>{t('offers.empty')}</Text>
          </Centered>
        )
      }
      renderItem={({ item }) => (
        <View style={{ gap: spacing.sm, paddingBottom: spacing.md, borderBottomWidth: 1, borderBottomColor: palette.border }}>
          {item.listing ? (
            <Link href={{ pathname: '/listing/[id]', params: { id: String(item.listing.id) } }} asChild>
              <Pressable accessibilityRole="link">
                <Text style={{ fontWeight: '600' }} numberOfLines={1}>
                  {item.listing.title}
                </Text>
              </Pressable>
            </Link>
          ) : null}
          <Text variant="heading">{item.amount_label}</Text>
          {item.message ? <Text muted>{item.message}</Text> : null}
          <Text variant="caption" muted>
            {t(`offers.status.${item.status}`)}
          </Text>
          {item.status === 'pending' && box === 'received' ? (
            <View style={{ flexDirection: 'row', gap: spacing.sm }}>
              <Button title={t('offers.accept')} onPress={() => respond(item, 'accept')} style={{ flex: 1 }} />
              <Button title={t('offers.decline')} kind="secondary" onPress={() => respond(item, 'decline')} style={{ flex: 1 }} />
            </View>
          ) : null}
          {item.status === 'pending' && box === 'sent' ? (
            <Button title={t('offers.withdraw')} kind="secondary" onPress={() => respond(item, 'withdraw')} />
          ) : null}
        </View>
      )}
    />
  );
}
