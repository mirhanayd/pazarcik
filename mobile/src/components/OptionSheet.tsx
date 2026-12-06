import { FlatList, Modal, Pressable, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';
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
    <Modal visible={visible} animationType="none" presentationStyle="pageSheet" onRequestClose={onClose}>
      <SafeAreaView style={{ flex: 1, backgroundColor: palette.background }}>
        <View
          style={{
            flexDirection: 'row',
            justifyContent: 'space-between',
            alignItems: 'center',
            padding: spacing.md,
            borderBottomWidth: 1,
            borderBottomColor: palette.border,
          }}
        >
          <Text variant="heading">{title}</Text>
          <Pressable accessibilityRole="button" onPress={onClose}>
            <Text style={{ color: palette.accent }}>{t('common.cancel')}</Text>
          </Pressable>
        </View>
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
      </SafeAreaView>
    </Modal>
  );
}
