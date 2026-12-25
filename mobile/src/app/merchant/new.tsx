import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { AccountFields, EMPTY_ACCOUNT, isAccountComplete } from '@/components/AccountFields';
import { PlaceSheet, usePlaces } from '@/components/PlaceSheet';
import { Button, Field, KeyboardSpace, Row, Segmented, Text } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import type { Place } from '@/lib/shopping';
import { spacing, usePalette } from '@/lib/theme';
import type { OwnedStore, StoreType } from '@/lib/types';

const TYPES: StoreType[] = ['restaurant', 'market'];

export default function NewMerchantScreen() {
  const palette = usePalette();
  const queryClient = useQueryClient();
  const { user, register } = useAuth();
  const places = usePlaces();
  const [type, setType] = useState<StoreType>('restaurant');
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [place, setPlace] = useState<Place | null>(null);
  const [address, setAddress] = useState('');
  const [account, setAccount] = useState(EMPTY_ACCOUNT);
  const [choosing, setChoosing] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [problem, setProblem] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const complete = Boolean(name.trim() && phone.trim() && place && address.trim()) && (user !== null || isAccountComplete(account));

  const submit = async () => {
    setBusy(true);
    setErrors({});
    setProblem(null);

    try {
      if (!user) {
        await register(account.name.trim(), account.email.trim(), account.password);
      }

      const { data: store } = await api<{ data: OwnedStore }>('POST', '/me/stores', {
        json: { type, business_name: name.trim(), phone: phone.trim(), district_id: place?.id, address: address.trim() },
      });
      await queryClient.invalidateQueries({ queryKey: ['me', 'stores'] });
      router.replace({ pathname: '/merchant/[id]', params: { id: String(store.id) } });
    } catch (error) {
      setErrors(fieldErrors(error));
      setProblem(errorMessage(error));
    } finally {
      setBusy(false);
    }
  };

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <KeyboardSpace>
        <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
          <Segmented options={TYPES.map((value) => ({ value, label: t(`merchant.type.${value}`) }))} value={type} onChange={setType} />
          <Field label={t('merchant.name')} value={name} onChangeText={setName} maxLength={120} error={errors.business_name} />
          <Field
            label={t('merchant.phone')}
            value={phone}
            onChangeText={setPhone}
            keyboardType="phone-pad"
            autoComplete="tel"
            error={errors.phone}
          />
          <View>
            <Row label={t('location.district')} value={place?.name ?? t('common.select')} onPress={() => setChoosing(true)} />
            {errors.district_id ? (
              <Text variant="caption" style={{ color: palette.danger }}>
                {errors.district_id}
              </Text>
            ) : null}
          </View>
          <Field
            label={t('merchant.address')}
            value={address}
            onChangeText={setAddress}
            autoComplete="street-address"
            maxLength={255}
            error={errors.address}
          />
          {user ? null : (
            <>
              <Text variant="heading">{t('merchant.owner')}</Text>
              <AccountFields account={account} errors={errors} onChange={setAccount} />
            </>
          )}
          {problem ? <Text style={{ color: palette.danger }}>{problem}</Text> : null}
          <Button title={t('merchant.open')} onPress={submit} loading={busy} disabled={!complete} />
          {user ? null : (
            <Pressable accessibilityRole="link" onPress={() => router.push('/login')}>
              <Text style={{ color: palette.accent, textAlign: 'center' }}>{t('auth.haveAccount')}</Text>
            </Pressable>
          )}
        </ScrollView>
      </KeyboardSpace>
      <PlaceSheet
        visible={choosing}
        title={t('location.district')}
        places={places}
        selected={place}
        onSelect={setPlace}
        onClose={() => setChoosing(false)}
      />
    </SafeAreaView>
  );
}
