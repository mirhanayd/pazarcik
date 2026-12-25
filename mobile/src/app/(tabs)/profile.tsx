import { router } from 'expo-router';
import { useState } from 'react';
import { Alert, Modal, Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { AuthGate } from '@/components/AuthGate';
import { ListingCard } from '@/components/ListingCard';
import { Avatar, Button, Chip, Field, Row, Text } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useFavorites, useMyListings } from '@/lib/queries';
import { spacing, usePalette } from '@/lib/theme';
import type { Listing } from '@/lib/types';

export default function ProfileScreen() {
  const palette = usePalette();

  return (
    <AuthGate
      footer={
        <Pressable accessibilityRole="link" onPress={() => router.push('/merchant/new')} hitSlop={12}>
          <Text style={{ color: palette.accent }}>{t('merchant.openAccount')}</Text>
        </Pressable>
      }
    >
      <Profile />
    </AuthGate>
  );
}

function Grid({ items, empty }: { items: Listing[]; empty: string }) {
  if (items.length === 0) {
    return (
      <Text muted style={{ paddingVertical: spacing.lg }}>
        {empty}
      </Text>
    );
  }

  const rows: Listing[][] = [];

  for (let index = 0; index < items.length; index += 2) {
    rows.push(items.slice(index, index + 2));
  }

  return (
    <View style={{ gap: spacing.lg }}>
      {rows.map((row) => (
        <View key={row.map((item) => item.id).join('-')} style={{ flexDirection: 'row', gap: spacing.md }}>
          {row.map((item) => (
            <ListingCard key={item.id} listing={item} />
          ))}
          {row.length === 1 ? <View style={{ flex: 1 }} /> : null}
        </View>
      ))}
    </View>
  );
}

function Profile() {
  const palette = usePalette();
  const { user, logout, deleteAccount } = useAuth();
  const [tab, setTab] = useState<'listings' | 'favorites'>('listings');
  const [deleting, setDeleting] = useState(false);
  const [password, setPassword] = useState('');
  const [busy, setBusy] = useState(false);
  const mine = useMyListings(Boolean(user));
  const favorites = useFavorites(Boolean(user) && tab === 'favorites');

  const confirmDelete = async () => {
    setBusy(true);

    try {
      await deleteAccount(password);
      setDeleting(false);
    } catch (error) {
      Alert.alert(error instanceof ApiError ? error.firstError() : t('common.error'));
    } finally {
      setBusy(false);
      setPassword('');
    }
  };

  return (
    <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }}>
      <View style={{ flexDirection: 'row', gap: spacing.md, alignItems: 'center' }}>
        <Avatar name={user?.name ?? ''} size={64} />
        <View style={{ flex: 1 }}>
          <Text variant="heading">{user?.name}</Text>
          <Text muted>{user?.email}</Text>
          {user?.member_since ? (
            <Text variant="caption" muted>
              {t('listing.memberSince', { date: formatDate(user.member_since) })}
            </Text>
          ) : null}
        </View>
      </View>

      <View style={{ flexDirection: 'row', gap: spacing.sm }}>
        <Chip label={t('profile.myListings')} active={tab === 'listings'} onPress={() => setTab('listings')} />
        <Chip label={t('profile.favorites')} active={tab === 'favorites'} onPress={() => setTab('favorites')} />
      </View>

      {tab === 'listings' ? (
        <Grid items={mine.data?.data ?? []} empty={t('profile.emptyListings')} />
      ) : (
        <Grid items={favorites.data?.data ?? []} empty={t('profile.emptyFavorites')} />
      )}

      <View>
        <Row label={t('profile.offers')} onPress={() => router.push('/offers')} />
        <Row label={t('orders.mine')} onPress={() => router.push('/orders')} />
        <Row label={t('merchant.mine')} onPress={() => router.push('/merchant')} />
        <Row label={t('profile.logout')} value="" onPress={() => logout()} />
        <Row label={t('profile.deleteAccount')} value="" danger onPress={() => setDeleting(true)} />
      </View>

      <Modal visible={deleting} animationType="none" presentationStyle="pageSheet" onRequestClose={() => setDeleting(false)}>
        <SafeAreaView style={{ flex: 1, padding: spacing.md, gap: spacing.lg, backgroundColor: palette.background }}>
          <Text variant="heading">{t('profile.deleteAccount')}</Text>
          <Text muted>{t('profile.deleteConfirm')}</Text>
          <Field label={t('auth.password')} value={password} onChangeText={setPassword} secureTextEntry autoCapitalize="none" />
          <Button title={t('profile.deleteAccount')} kind="danger" onPress={confirmDelete} loading={busy} disabled={!password} />
          <Button title={t('common.cancel')} kind="secondary" onPress={() => setDeleting(false)} />
        </SafeAreaView>
      </Modal>
    </ScrollView>
  );
}
