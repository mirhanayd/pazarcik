import { useMemo, useState } from 'react';
import { Pressable, SectionList, View } from 'react-native';
import { searchable } from '@/lib/format';
import { t } from '@/lib/i18n';
import { useMeta } from '@/lib/queries';
import type { Place } from '@/lib/shopping';
import { spacing, usePalette } from '@/lib/theme';
import { Sheet } from './Sheet';
import { SearchInput, Text } from './ui';

export function usePlaces(allowed?: number[]): Place[] {
  const meta = useMeta();

  return useMemo(
    () =>
      (meta.data?.locations ?? []).flatMap((city) =>
        city.districts
          .filter((district) => !allowed || allowed.includes(district.id))
          .map((district) => ({ id: district.id, name: district.name, city: city.name })),
      ),
    [meta.data, allowed],
  );
}

export function PlaceSheet({
  visible,
  title = t('place.choose'),
  places,
  selected,
  allowAll = false,
  onSelect,
  onClose,
}: {
  visible: boolean;
  title?: string;
  places: Place[];
  selected: Place | null;
  allowAll?: boolean;
  onSelect: (place: Place | null) => void;
  onClose: () => void;
}) {
  const palette = usePalette();
  const [text, setText] = useState('');
  const needle = searchable(text.trim());
  const found = places.filter((place) => searchable(`${place.name} ${place.city}`).includes(needle));
  const sections = [...new Set(found.map((place) => place.city))].map((city) => ({
    title: city,
    data: found.filter((place) => place.city === city),
  }));

  const choose = (place: Place | null) => {
    onSelect(place);
    setText('');
    onClose();
  };

  const row = (label: string, active: boolean, onPress: () => void) => (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: active }}
      onPress={onPress}
      style={{
        flexDirection: 'row',
        justifyContent: 'space-between',
        padding: spacing.md,
        borderBottomWidth: 1,
        borderBottomColor: palette.border,
      }}
    >
      <Text>{label}</Text>
      {active ? <Text style={{ color: palette.accent }}>✓</Text> : null}
    </Pressable>
  );

  return (
    <Sheet visible={visible} title={title} onClose={onClose}>
      <View style={{ padding: spacing.md }}>
        <SearchInput value={text} onChangeText={setText} placeholder={t('place.search')} />
      </View>
      <SectionList
        sections={sections}
        keyExtractor={(place) => String(place.id)}
        keyboardShouldPersistTaps="handled"
        keyboardDismissMode="on-drag"
        stickySectionHeadersEnabled={false}
        ListHeaderComponent={allowAll && needle === '' ? row(t('search.allKktc'), selected === null, () => choose(null)) : undefined}
        renderSectionHeader={({ section }) => (
          <Text variant="caption" muted style={{ paddingHorizontal: spacing.md, paddingTop: spacing.lg, paddingBottom: spacing.xs }}>
            {section.title}
          </Text>
        )}
        renderItem={({ item }) => row(item.name, item.id === selected?.id, () => choose(item))}
      />
    </Sheet>
  );
}
