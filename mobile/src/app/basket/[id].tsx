import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { PlaceSheet, usePlaces } from '@/components/PlaceSheet';
import { Amount, Button, Centered, Chip, Failed, Field, KeyboardSpace, Loading, Notice, Row, Stepper, Text } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useOrderDefaults, useQuote, useStore } from '@/lib/queries';
import { MAX_QUANTITY, useShopping, type Basket, type Place } from '@/lib/shopping';
import { spacing, usePalette } from '@/lib/theme';
import type { Order, OrderDefaults, PaymentMethod, Quote, Store } from '@/lib/types';
import { uuid } from '@/lib/uuid';

export default function BasketScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const storeId = Number(id);
  const { user } = useAuth();
  const { basketOf } = useShopping();
  const basket = basketOf(storeId);
  const menu = useStore(storeId);
  const quote = useQuote(storeId, basket?.lines ?? []);
  const defaults = useOrderDefaults(Boolean(user));
  const places = usePlaces(menu.data?.data.delivery_district_ids);

  if (!basket) {
    return (
      <Centered>
        <Text muted>{t('basket.empty')}</Text>
      </Centered>
    );
  }

  if (menu.isError || quote.isError) {
    return (
      <Failed
        onRetry={() => {
          menu.refetch();
          quote.refetch();
        }}
      />
    );
  }

  if (!menu.data || !quote.data) {
    return <Loading />;
  }

  const store = menu.data.data;

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1 }}>
      <KeyboardSpace>
        <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
          <BasketLines store={store} basket={basket} quote={quote.data} />
          {user ? (
            defaults.data && places.length > 0 ? (
              <Checkout store={store} basket={basket} quote={quote.data} defaults={defaults.data} places={places} settled={!quote.isFetching} />
            ) : defaults.isError ? (
              <Failed onRetry={() => defaults.refetch()} />
            ) : (
              <Loading />
            )
          ) : (
            <View style={{ gap: spacing.sm }}>
              <Button title={t('auth.login')} onPress={() => router.push('/login')} />
              <Button title={t('auth.register')} kind="secondary" onPress={() => router.push('/register')} />
            </View>
          )}
        </ScrollView>
      </KeyboardSpace>
    </SafeAreaView>
  );
}

function BasketLines({ store, basket, quote }: { store: Store; basket: Basket; quote: Quote }) {
  const palette = usePalette();
  const { setQuantity } = useShopping();

  return (
    <View style={{ gap: spacing.md }}>
      <Text variant="heading">{store.name}</Text>
      {basket.lines.map((line, index) => {
        const priced = quote.lines[index]?.product_id === line.product_id ? quote.lines[index] : null;

        return (
          <View
            key={`${line.product_id}-${line.choices.join('-')}-${line.note ?? ''}`}
            style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingBottom: spacing.md, borderBottomWidth: 1, borderBottomColor: palette.border }}
          >
            <View style={{ flex: 1, gap: 2 }}>
              <Text style={{ fontWeight: '600' }}>{priced?.name ?? '…'}</Text>
              {priced?.choices_label ? (
                <Text variant="caption" muted>
                  {priced.choices_label}
                </Text>
              ) : null}
              {line.note ? (
                <Text variant="caption" muted>
                  {line.note}
                </Text>
              ) : null}
              {priced?.problem ? (
                <Text variant="caption" style={{ color: palette.danger }}>
                  {priced.problem}
                </Text>
              ) : (
                <Text>{priced ? formatMoney(priced.total, store.currency) : ''}</Text>
              )}
            </View>
            <Stepper value={line.quantity} min={0} max={MAX_QUANTITY} onChange={(value) => setQuantity(store, index, value)} />
          </View>
        );
      })}
      <Button title={t('basket.addMore')} kind="secondary" onPress={() => router.dismissTo({ pathname: '/store/[id]', params: { id: String(store.id) } })} />
      <View style={{ gap: spacing.sm }}>
        <Amount label={t('basket.subtotal')} value={formatMoney(quote.subtotal, store.currency)} />
        <Amount
          label={t('basket.delivery')}
          value={quote.delivery_fee > 0 ? formatMoney(quote.delivery_fee, store.currency) : t('basket.free')}
        />
        <Amount label={t('basket.total')} value={formatMoney(quote.total, store.currency)} strong />
      </View>
      {quote.missing_for_minimum > 0 ? (
        <Notice tone="warning">{t('basket.missing', { amount: formatMoney(quote.missing_for_minimum, store.currency) })}</Notice>
      ) : null}
      {quote.is_open ? null : <Notice tone="warning">{store.availability}</Notice>}
    </View>
  );
}

function Checkout({
  store,
  basket,
  quote,
  defaults,
  places,
  settled,
}: {
  store: Store;
  basket: Basket;
  quote: Quote;
  defaults: OrderDefaults;
  places: Place[];
  settled: boolean;
}) {
  const palette = usePalette();
  const queryClient = useQueryClient();
  const shopping = useShopping();
  const [place, setPlace] = useState<Place | null>(
    () => places.find((item) => item.id === shopping.place?.id) ?? places.find((item) => item.id === defaults.district_id) ?? null,
  );
  const [name, setName] = useState(defaults.name ?? '');
  const [phone, setPhone] = useState(defaults.phone ?? '');
  const [address, setAddress] = useState(() => (place && place.id === defaults.district_id ? (defaults.address ?? '') : ''));
  const [payment, setPayment] = useState<PaymentMethod | undefined>(store.payment_methods[0]);
  const [note, setNote] = useState('');
  const [requestKey] = useState(uuid);
  const [choosing, setChoosing] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [problem, setProblem] = useState<string | null>(null);
  const [sending, setSending] = useState(false);

  const submit = async () => {
    setSending(true);
    setErrors({});
    setProblem(null);

    try {
      const { data: order } = await api<{ data: Order }>('POST', `/stores/${store.id}/orders`, {
        json: {
          name: name.trim(),
          phone: phone.trim(),
          district_id: place?.id,
          address: address.trim(),
          payment_method: payment,
          note: note.trim() || null,
          total: quote.total_minor,
          request_key: requestKey,
          lines: basket.lines,
        },
      });
      queryClient.setQueryData(['order', order.code], { data: order });
      queryClient.invalidateQueries({ queryKey: ['orders'] });
      queryClient.invalidateQueries({ queryKey: ['store', store.id] });
      router.dismissAll();
      router.push({ pathname: '/orders/[code]', params: { code: order.code } });
      shopping.setPlace(place);
      shopping.clear(store.id);
    } catch (error) {
      setErrors(fieldErrors(error));
      setProblem(errorMessage(error));
      queryClient.invalidateQueries({ queryKey: ['quote', store.id] });
    } finally {
      setSending(false);
    }
  };

  return (
    <View style={{ gap: spacing.md }}>
      <Text variant="heading">{t('basket.details')}</Text>
      <Field label={t('basket.name')} value={name} onChangeText={setName} autoComplete="name" maxLength={120} error={errors.name} />
      <Field label={t('basket.phone')} value={phone} onChangeText={setPhone} keyboardType="phone-pad" autoComplete="tel" error={errors.phone} />
      <View>
        <Row label={t('place.title')} value={place?.name ?? t('common.select')} onPress={() => setChoosing(true)} />
        {errors.district_id ? (
          <Text variant="caption" style={{ color: palette.danger }}>
            {errors.district_id}
          </Text>
        ) : null}
      </View>
      <Field
        label={t('basket.address')}
        value={address}
        onChangeText={setAddress}
        placeholder={t('basket.addressPlaceholder')}
        autoComplete="street-address"
        maxLength={255}
        error={errors.address}
      />
      <View style={{ gap: spacing.sm }}>
        <Text variant="caption" muted>
          {t('basket.payment')}
        </Text>
        <View style={{ flexDirection: 'row', gap: spacing.sm }}>
          {store.payment_methods.map((method) => (
            <Chip key={method} label={t(`payment.${method}`)} active={payment === method} onPress={() => setPayment(method)} />
          ))}
        </View>
      </View>
      <Field label={t('basket.note')} value={note} onChangeText={setNote} maxLength={280} error={errors.note} />
      {problem ? <Notice tone="warning">{problem}</Notice> : null}
      <Button
        title={`${t('basket.send')} · ${formatMoney(quote.total, store.currency)}`}
        onPress={submit}
        loading={sending}
        disabled={!settled || !quote.is_ready || !name.trim() || !phone.trim() || !place || !address.trim()}
      />
      <Text variant="caption" muted>
        {t('basket.privacy')}
      </Text>
      <PlaceSheet visible={choosing} places={places} selected={place} onSelect={setPlace} onClose={() => setChoosing(false)} />
    </View>
  );
}
