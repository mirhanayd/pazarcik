import Ionicons from '@expo/vector-icons/Ionicons';
import { useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Dimensions, Linking, Modal, Pressable, ScrollView, Share, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ListingCard } from '@/components/ListingCard';
import { OptionSheet } from '@/components/OptionSheet';
import { Avatar, Button, Centered, Field, Loading, Notice, Row, Text } from '@/components/ui';
import { api, ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatDate, formatPlace, formatPrice, parseAmount } from '@/lib/format';
import { reportReason, t } from '@/lib/i18n';
import { useListing, useMeta } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { Listing, Thread } from '@/lib/types';

const width = Dimensions.get('window').width;

export default function ListingScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const listingId = Number(id);
  const palette = usePalette();
  const { user } = useAuth();
  const meta = useMeta();
  const queryClient = useQueryClient();
  const query = useListing(listingId);
  const [offerOpen, setOfferOpen] = useState(false);
  const [reportOpen, setReportOpen] = useState(false);
  const [amount, setAmount] = useState('');
  const [busy, setBusy] = useState(false);
  const [imageIndex, setImageIndex] = useState(0);

  if (query.isLoading) {
    return <Loading />;
  }

  if (!query.data) {
    return (
      <Centered>
        <Text muted>{t('common.error')}</Text>
        <Button title={t('common.retry')} kind="secondary" onPress={() => query.refetch()} />
      </Centered>
    );
  }

  const listing = query.data.data;
  const related = query.data.related;

  const requireLogin = (): boolean => {
    if (!user) {
      router.push('/login');

      return false;
    }

    return true;
  };

  const refresh = async () => {
    await queryClient.invalidateQueries({ queryKey: ['listing', listingId] });
    await queryClient.invalidateQueries({ queryKey: ['listings'] });
    await queryClient.invalidateQueries({ queryKey: ['me'] });
  };

  const run = async (action: () => Promise<unknown>, done?: string) => {
    setBusy(true);

    try {
      await action();
      await refresh();

      if (done) {
        Alert.alert(done);
      }
    } catch (error) {
      Alert.alert(error instanceof ApiError ? error.firstError() : t('common.error'));
    } finally {
      setBusy(false);
    }
  };

  const toggleFavorite = () => {
    if (requireLogin()) {
      run(() => api('POST', `/listings/${listing.id}/favorite`));
    }
  };

  const message = async () => {
    if (!requireLogin()) {
      return;
    }

    try {
      const thread = await api<Thread>('POST', `/listings/${listing.id}/conversation`, { json: {} });
      router.push({ pathname: '/conversation/[id]', params: { id: String(thread.conversation.id) } });
    } catch (error) {
      Alert.alert(error instanceof ApiError ? error.firstError() : t('common.error'));
    }
  };

  const sendOffer = () =>
    run(async () => {
      await api('POST', `/listings/${listing.id}/offers`, { json: { amount: Number(parseAmount(amount)) } });
      setOfferOpen(false);
      setAmount('');
    }, t('listing.offerSent'));

  const report = (reason: string) =>
    run(
      () => api('POST', '/reports', { json: { subject_type: 'listing', subject_id: listing.id, reason } }),
      t('listing.reported'),
    );

  const ownerActions = (item: Listing) => (
    <View style={{ gap: spacing.sm }}>
      {item.status === 'active' ? (
        <Button title={t('listing.markSold')} kind="secondary" loading={busy} onPress={() => run(() => api('POST', `/listings/${item.id}/sold`))} />
      ) : null}
      <Button
        title={t('listing.delete')}
        kind="danger"
        onPress={() =>
          Alert.alert(t('listing.deleteConfirm'), undefined, [
            { text: t('common.cancel'), style: 'cancel' },
            {
              text: t('listing.delete'),
              style: 'destructive',
              onPress: () =>
                run(async () => {
                  await api('DELETE', `/listings/${item.id}`);
                  router.back();
                }),
            },
          ])
        }
      />
    </View>
  );

  return (
    <>
      <Stack.Screen
        options={{
          headerRight: () => (
            <View style={{ flexDirection: 'row', gap: spacing.lg }}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="share"
                onPress={() => Share.share({ message: `${listing.title} ${listing.web_url}` })}
              >
                <Ionicons name="share-outline" size={22} color={palette.accent} />
              </Pressable>
              {!listing.is_owner ? (
                <Pressable accessibilityRole="button" accessibilityLabel="favorite" onPress={toggleFavorite}>
                  <Ionicons name={listing.is_favorite ? 'heart' : 'heart-outline'} size={22} color={palette.accent} />
                </Pressable>
              ) : null}
            </View>
          ),
        }}
      />
      <ScrollView contentContainerStyle={{ paddingBottom: spacing.xl }}>
        <View>
          <ScrollView
            horizontal
            pagingEnabled
            showsHorizontalScrollIndicator={false}
            onMomentumScrollEnd={(event) => setImageIndex(Math.round(event.nativeEvent.contentOffset.x / width))}
          >
            {(listing.images ?? []).map((image, index) => (
              <Image
                key={`${image.url}-${index}`}
                source={{ uri: image.url ?? undefined }}
                style={{ width, height: width, backgroundColor: palette.surface }}
                contentFit="cover"
              />
            ))}
          </ScrollView>
          {(listing.images ?? []).length > 1 ? (
            <View
              style={{
                position: 'absolute',
                right: spacing.md,
                bottom: spacing.md,
                backgroundColor: 'rgba(0,0,0,0.55)',
                borderRadius: 999,
                paddingHorizontal: 10,
                paddingVertical: 4,
              }}
            >
              <Text variant="caption" style={{ color: '#FFFFFF' }}>
                {imageIndex + 1} / {(listing.images ?? []).length}
              </Text>
            </View>
          ) : null}
        </View>

        <View style={{ padding: spacing.md, gap: spacing.md }}>
          <View style={{ gap: spacing.xs }}>
            <Text variant="title">{formatPrice(listing.price, listing.currency)}</Text>
            <Text variant="heading">{listing.title}</Text>
            <Text muted>
              {[formatPlace(listing.location), listing.condition ? t(`condition.${listing.condition}`) : null, listing.category?.name]
                .filter(Boolean)
                .join(' · ')}
            </Text>
            {listing.status !== 'active' ? (
              <Notice tone="warning">{listing.status === 'sold' ? t('listing.sold') : t('listing.pending')}</Notice>
            ) : null}
          </View>

          {listing.description ? <Text>{listing.description}</Text> : null}

          {listing.is_owner ? (
            ownerActions(listing)
          ) : listing.status === 'active' ? (
            <View style={{ gap: spacing.sm }}>
              <Button title={t('listing.message')} onPress={message} />
              <View style={{ flexDirection: 'row', gap: spacing.sm }}>
                <Button
                  title={t('listing.offer')}
                  kind="secondary"
                  onPress={() => requireLogin() && setOfferOpen(true)}
                  style={{ flex: 1 }}
                />
                {listing.contact_phone ? (
                  <Button
                    title={t('listing.call')}
                    kind="secondary"
                    onPress={() => Linking.openURL(`tel:${listing.contact_phone}`)}
                    style={{ flex: 1 }}
                  />
                ) : null}
              </View>
            </View>
          ) : null}

          <Notice>{t('listing.safety')}</Notice>

          {listing.seller ? (
            <View style={{ flexDirection: 'row', gap: spacing.md, alignItems: 'center' }}>
              <Avatar name={listing.seller.name} />
              <View style={{ flex: 1 }}>
                <Text style={{ fontWeight: '600' }}>{listing.seller.name}</Text>
                {listing.seller.member_since ? (
                  <Text variant="caption" muted>
                    {t('listing.memberSince', { date: formatDate(listing.seller.member_since) })}
                  </Text>
                ) : null}
              </View>
            </View>
          ) : null}

          {!listing.is_owner && user ? <Row label={t('listing.report')} value="" onPress={() => setReportOpen(true)} /> : null}

          {related.length > 0 ? (
            <View style={{ gap: spacing.md }}>
              <Text variant="heading">{t('listing.related')}</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.md }}>
                {related.map((item) => (
                  <View key={item.id} style={{ width: 160 }}>
                    <ListingCard listing={item} />
                  </View>
                ))}
              </ScrollView>
            </View>
          ) : null}
        </View>
      </ScrollView>

      <Modal visible={offerOpen} animationType="none" presentationStyle="pageSheet" onRequestClose={() => setOfferOpen(false)}>
        <SafeAreaView style={{ flex: 1, padding: spacing.md, gap: spacing.lg, backgroundColor: palette.background }}>
          <Text variant="heading">{t('listing.offer')}</Text>
          <Text muted>{formatPrice(listing.price, listing.currency)}</Text>
          <Field
            label={t('listing.offerAmount', { currency: listing.currency })}
            value={amount}
            onChangeText={setAmount}
            keyboardType="decimal-pad"
            autoFocus
          />
          <Button title={t('listing.offer')} onPress={sendOffer} loading={busy} disabled={!amount} />
          <Button title={t('common.cancel')} kind="secondary" onPress={() => setOfferOpen(false)} />
        </SafeAreaView>
      </Modal>

      <OptionSheet
        visible={reportOpen}
        title={t('listing.report')}
        options={(meta.data?.report_reasons ?? []).map((reason) => ({ value: reason, label: reportReason(reason) }))}
        onSelect={report}
        onClose={() => setReportOpen(false)}
      />
    </>
  );
}
