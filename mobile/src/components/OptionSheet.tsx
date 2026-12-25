import { FlatList, Pressable } from 'react-native';
import { spacing, usePalette } from '@/lib/theme';
import { Sheet } from './Sheet';
import { Text } from './ui';

export type Option<T> = { value: T; label: string; indent?: boolean };

export function OptionSheet<T>({
  visible,
  title,
  options,
  selected,
  onSelect,
  onClose,
}: {
  visible: boolean;
  title: string;
  options: Option<T>[];
  selected?: T | null;
  onSelect: (value: T) => void;
  onClose: () => void;
}) {
  const palette = usePalette();

  return (
    <Sheet visible={visible} title={title} onClose={onClose}>
      <FlatList
        data={options}
        keyExtractor={(item) => `${String(item.value)}-${item.label}`}
        renderItem={({ item }) => (
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              onSelect(item.value);
              onClose();
            }}
            style={{
              paddingVertical: 14,
              paddingHorizontal: spacing.md,
              paddingLeft: item.indent ? spacing.xl : spacing.md,
              borderBottomWidth: 1,
              borderBottomColor: palette.border,
              flexDirection: 'row',
              justifyContent: 'space-between',
            }}
          >
            <Text muted={item.indent}>{item.label}</Text>
            {item.value === selected ? <Text style={{ color: palette.accent }}>✓</Text> : null}
          </Pressable>
        )}
      />
    </Sheet>
  );
}
