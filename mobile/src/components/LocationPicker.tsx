import { useState } from 'react';
import { View } from 'react-native';
import { t } from '@/lib/i18n';
import type { CityNode } from '@/lib/types';
import { OptionSheet, type Option } from './OptionSheet';
import { Row } from './ui';

export type LocationValue = { city: string | null; districtId: number | null; neighborhoodId: number | null };

export function LocationPicker({
  locations,
  value,
  onChange,
  allowAll = false,
}: {
  locations: CityNode[];
  value: LocationValue;
  onChange: (value: LocationValue) => void;
  allowAll?: boolean;
}) {
  const [open, setOpen] = useState<'city' | 'district' | 'neighborhood' | null>(null);
  const city = locations.find((item) => item.name === value.city);
  const district = city?.districts.find((item) => item.id === value.districtId);
  const neighborhood = district?.neighborhoods.find((item) => item.id === value.neighborhoodId);

  const cityOptions: Option<string | null>[] = [
    ...(allowAll ? [{ value: null, label: t('search.allKktc') }] : []),
    ...locations.map((item) => ({ value: item.name, label: item.name })),
  ];

  const districtOptions: Option<number | null>[] = [
    ...(allowAll ? [{ value: null, label: t('search.allVillages') }] : []),
    ...(city?.districts ?? []).map((item) => ({ value: item.id, label: item.name })),
  ];

  const neighborhoodOptions: Option<number | null>[] = [
    { value: null, label: '—' },
    ...(district?.neighborhoods ?? []).map((item) => ({ value: item.id, label: item.name })),
  ];

  return (
    <View>
      <Row
        label={t('location.city')}
        value={city?.name ?? (allowAll ? t('search.allKktc') : t('common.select'))}
        onPress={() => setOpen('city')}
      />
      {city ? (
        <Row
          label={t('location.district')}
          value={district?.name ?? (allowAll ? t('search.allVillages') : t('common.select'))}
          onPress={() => setOpen('district')}
        />
      ) : null}
      {district && district.neighborhoods.length > 0 ? (
        <Row label={t('location.neighborhood')} value={neighborhood?.name ?? '—'} onPress={() => setOpen('neighborhood')} />
      ) : null}

      <OptionSheet
        visible={open === 'city'}
        title={t('location.city')}
        options={cityOptions}
        selected={value.city}
        onSelect={(name) => onChange({ city: name, districtId: null, neighborhoodId: null })}
        onClose={() => setOpen(null)}
      />
      <OptionSheet
        visible={open === 'district'}
        title={t('location.district')}
        options={districtOptions}
        selected={value.districtId}
        onSelect={(id) => onChange({ city: value.city, districtId: id, neighborhoodId: null })}
        onClose={() => setOpen(null)}
      />
      <OptionSheet
        visible={open === 'neighborhood'}
        title={t('location.neighborhood')}
        options={neighborhoodOptions}
        selected={value.neighborhoodId}
        onSelect={(id) => onChange({ ...value, neighborhoodId: id })}
        onClose={() => setOpen(null)}
      />
    </View>
  );
}
