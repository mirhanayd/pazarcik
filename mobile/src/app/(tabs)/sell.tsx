import { useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, Alert, KeyboardAvoidingView, Platform, Pressable, ScrollView, View } from 'react-native';
import { AuthGate } from '@/components/AuthGate';
import { CategoryPicker } from '@/components/CategoryPicker';
import { LocationPicker, type LocationValue } from '@/components/LocationPicker';
import { OptionSheet } from '@/components/OptionSheet';
import { Button, Chip, Field, Loading, Notice, Row, Text } from '@/components/ui';
import { api, ApiError, appendImage, type UploadImage } from '@/lib/api';
import { formatPrice } from '@/lib/format';
import { t } from '@/lib/i18n';
import { pickPhotos } from '@/lib/photos';
import { useMeta } from '@/lib/queries';
import { radius, spacing, usePalette } from '@/lib/theme';
import type { Condition, Listing, ListingDraft } from '@/lib/types';

type AiState = { status: 'idle' | 'working' | 'done' | 'unavailable'; priceHint?: string; flagged?: boolean };

const initialLocation: LocationValue = { city: 'Lefke', districtId: null, neighborhoodId: null };

export default function SellScreen() {
  return (
    <AuthGate>
      <SellForm />
    </AuthGate>
  );
}

function SellForm() {
  const palette = usePalette();
  const meta = useMeta();
  const queryClient = useQueryClient();
  const [photos, setPhotos] = useState<UploadImage[]>([]);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [price, setPrice] = useState('');
  const [currency, setCurrency] = useState('TRY');
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [condition, setCondition] = useState<Condition | null>(null);
  const [location, setLocation] = useState<LocationValue>(initialLocation);
  const [phone, setPhone] = useState('');
  const [ai, setAi] = useState<AiState>({ status: 'idle' });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [currencyOpen, setCurrencyOpen] = useState(false);

  if (!meta.data) {
    return <Loading />;
  }

  const maxImages = meta.data.max_images;

  const runAi = async (photo: UploadImage) => {
    setAi({ status: 'working' });

    try {
      const form = new FormData();
      appendImage(form, 'image', photo);
      const draft = await api<ListingDraft>('POST', '/ai/listing-draft', { form });

      setTitle((current) => current || draft.title || '');
      setDescription((current) => current || draft.description || '');
      setCategoryId((current) => current ?? draft.category_id ?? null);
      setCondition((current) => current ?? draft.condition ?? null);
      setAi({
        status: 'done',
        flagged: (draft.flags ?? []).length > 0,
        priceHint: draft.price_range
          ? t('sell.aiPrice', {
              min: formatPrice(draft.price_range.min, 'TRY'),
              max: formatPrice(draft.price_range.max, 'TRY'),
            })
          : undefined,
      });
    } catch {
      setAi({ status: 'unavailable' });
    }
  };

  const addPhotos = async (source: 'camera' | 'gallery') => {
    const added = await pickPhotos(source, maxImages - photos.length);

    if (added.length === 0) {
      return;
    }

    const isFirst = photos.length === 0;
    setPhotos((current) => [...current, ...added].slice(0, maxImages));

    if (isFirst && !title) {
      runAi(added[0]);
    }
  };

  const reset = () => {
    setPhotos([]);
    setTitle('');
    setDescription('');
    setPrice('');
    setCategoryId(null);
    setCondition(null);
    setLocation(initialLocation);
    setAi({ status: 'idle' });
    setErrors({});
  };

  const submit = async () => {
    const local: Record<string, string> = {};

    if (photos.length === 0) local.images = t('sell.needPhoto');
    if (!categoryId) local.category_id = t('sell.needCategory');
    if (!location.districtId) local.district_id = t('sell.needLocation');

    setErrors(local);

    if (Object.keys(local).length > 0 || !categoryId || !location.districtId) {
      return;
    }

    const form = new FormData();
    form.append('title', title.trim());
    form.append('description', description.trim());
    form.append('currency', currency);
    form.append('category_id', String(categoryId));
    form.append('district_id', String(location.districtId));

    if (price.trim()) form.append('price', price.replace(',', '.').trim());
    if (condition) form.append('condition', condition);
    if (location.neighborhoodId) form.append('neighborhood_id', String(location.neighborhoodId));
    if (phone.trim()) form.append('contact_phone', phone.trim());

    photos.forEach((photo) => appendImage(form, 'images[]', photo));

    setSubmitting(true);

    try {
      const created = await api<{ data: Listing }>('POST', '/listings', { form });
      await queryClient.invalidateQueries({ queryKey: ['listings'] });
      await queryClient.invalidateQueries({ queryKey: ['me'] });
      reset();
      Alert.alert(t('sell.published'));
      router.push({ pathname: '/listing/[id]', params: { id: String(created.data.id) } });
    } catch (error) {
      if (error instanceof ApiError) {
        setErrors(Object.fromEntries(Object.entries(error.errors).map(([key, value]) => [key.split('.')[0], value[0]])));
        Alert.alert(error.firstError());
      } else {
        Alert.alert(t('common.error'));
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
        <View style={{ gap: spacing.sm }}>
          <Text variant="heading">{t('sell.photos')}</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: spacing.sm }}>
            {photos.map((photo, index) => (
              <Pressable
                key={photo.uri}
                accessibilityRole="button"
                onLongPress={() => setPhotos((current) => current.filter((_, i) => i !== index))}
              >
                <Image source={{ uri: photo.uri }} style={{ width: 96, height: 96, borderRadius: radius.sm }} contentFit="cover" />
              </Pressable>
            ))}
          </ScrollView>
          {photos.length < maxImages ? (
            <View style={{ flexDirection: 'row', gap: spacing.sm }}>
              <Button title={t('sell.camera')} kind="secondary" onPress={() => addPhotos('camera')} style={{ flex: 1 }} />
              <Button title={t('sell.gallery')} kind="secondary" onPress={() => addPhotos('gallery')} style={{ flex: 1 }} />
            </View>
          ) : null}
          {photos.length === 0 && ai.status === 'idle' ? <Notice>{t('sell.aiHint')}</Notice> : null}
          {errors.images ? <Text style={{ color: palette.danger }}>{errors.images}</Text> : null}
          {ai.status === 'working' ? (
            <View style={{ flexDirection: 'row', gap: spacing.sm, alignItems: 'center' }}>
              <ActivityIndicator />
              <Text muted>{t('sell.aiWorking')}</Text>
            </View>
          ) : null}
          {ai.status === 'done' ? <Notice>{[t('sell.aiDone'), ai.priceHint].filter(Boolean).join(' ')}</Notice> : null}
          {ai.status === 'done' && ai.flagged ? <Notice tone="warning">{t('sell.aiFlagged')}</Notice> : null}
          {ai.status === 'unavailable' ? <Notice>{t('sell.aiUnavailable')}</Notice> : null}
        </View>

        <Field label={t('sell.fieldTitle')} value={title} onChangeText={setTitle} maxLength={120} error={errors.title} />
        <Field
          label={t('sell.fieldDescription')}
          value={description}
          onChangeText={setDescription}
          multiline
          maxLength={5000}
          error={errors.description}
        />

        <View style={{ flexDirection: 'row', gap: spacing.md, alignItems: 'flex-start' }}>
          <View style={{ flex: 1 }}>
            <Field
              label={t('sell.fieldPrice')}
              value={price}
              onChangeText={setPrice}
              keyboardType="decimal-pad"
              hint={t('sell.fieldPriceHint')}
              error={errors.price}
            />
          </View>
          <View style={{ paddingTop: 22 }}>
            <Button title={currency} kind="secondary" onPress={() => setCurrencyOpen(true)} style={{ paddingHorizontal: spacing.md }} />
          </View>
        </View>
        <OptionSheet
          visible={currencyOpen}
          title={t('sell.fieldPrice')}
          options={meta.data.currencies.map((code) => ({ value: code, label: code }))}
          selected={currency}
          onSelect={setCurrency}
          onClose={() => setCurrencyOpen(false)}
        />

        <View style={{ gap: spacing.sm }}>
          <Text variant="caption" muted>
            {t('sell.fieldCondition')}
          </Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm }}>
            {meta.data.conditions.map((item) => (
              <Chip key={item} label={t(`condition.${item}`)} active={condition === item} onPress={() => setCondition(item)} />
            ))}
          </View>
        </View>

        <View>
          <CategoryPicker categories={meta.data.categories} value={categoryId} onChange={setCategoryId} />
          {errors.category_id ? <Text style={{ color: palette.danger }}>{errors.category_id}</Text> : null}
        </View>

        <View>
          <Text variant="caption" muted>
            {t('sell.fieldLocation')}
          </Text>
          <LocationPicker locations={meta.data.locations} value={location} onChange={setLocation} />
          {errors.district_id ? <Text style={{ color: palette.danger }}>{errors.district_id}</Text> : null}
        </View>

        <Field label={t('sell.fieldPhone')} value={phone} onChangeText={setPhone} keyboardType="phone-pad" error={errors.contact_phone} />

        <Button title={submitting ? t('sell.submitting') : t('sell.submit')} onPress={submit} loading={submitting} />
        <Row label={t('search.clear')} value="" onPress={reset} />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
