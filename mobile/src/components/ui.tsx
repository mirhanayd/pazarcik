import type { ReactNode } from 'react';
import {
  ActivityIndicator,
  Pressable,
  Text as RNText,
  TextInput,
  View,
  type StyleProp,
  type TextInputProps,
  type TextStyle,
  type ViewStyle,
} from 'react-native';
import { radius, spacing, type, usePalette } from '@/lib/theme';

type TextVariant = keyof typeof type;

export function Text({
  children,
  variant = 'body',
  muted = false,
  style,
  numberOfLines,
}: {
  children: ReactNode;
  variant?: TextVariant;
  muted?: boolean;
  style?: StyleProp<TextStyle>;
  numberOfLines?: number;
}) {
  const palette = usePalette();

  return (
    <RNText
      numberOfLines={numberOfLines}
      style={[type[variant], { color: muted ? palette.textSecondary : palette.text }, style]}
    >
      {children}
    </RNText>
  );
}

export function Button({
  title,
  onPress,
  kind = 'primary',
  loading = false,
  disabled = false,
  style,
}: {
  title: string;
  onPress: () => void;
  kind?: 'primary' | 'secondary' | 'danger';
  loading?: boolean;
  disabled?: boolean;
  style?: StyleProp<ViewStyle>;
}) {
  const palette = usePalette();
  const background = kind === 'primary' ? palette.accent : palette.surface;
  const color = kind === 'primary' ? palette.accentText : kind === 'danger' ? palette.danger : palette.text;

  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      disabled={disabled || loading}
      style={[
        {
          backgroundColor: background,
          borderRadius: radius.md,
          paddingVertical: 14,
          alignItems: 'center',
          opacity: disabled ? 0.5 : 1,
        },
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator color={color} />
      ) : (
        <RNText style={{ color, fontSize: 16, fontWeight: '600' }}>{title}</RNText>
      )}
    </Pressable>
  );
}

export function Field({ label, hint, error, ...props }: TextInputProps & { label: string; hint?: string; error?: string }) {
  const palette = usePalette();

  return (
    <View style={{ gap: spacing.xs }}>
      <Text variant="caption" muted>
        {label}
      </Text>
      <TextInput
        placeholderTextColor={palette.textSecondary}
        {...props}
        style={[
          {
            borderWidth: 1,
            borderColor: error ? palette.danger : palette.border,
            borderRadius: radius.sm,
            paddingHorizontal: spacing.md,
            paddingVertical: 12,
            fontSize: 16,
            color: palette.text,
            backgroundColor: palette.background,
          },
          props.multiline ? { minHeight: 110, textAlignVertical: 'top' } : null,
          props.style,
        ]}
      />
      {error ? (
        <Text variant="caption" style={{ color: palette.danger }}>
          {error}
        </Text>
      ) : hint ? (
        <Text variant="caption" muted>
          {hint}
        </Text>
      ) : null}
    </View>
  );
}

export function Row({ label, value, onPress, danger = false }: { label: string; value?: string; onPress: () => void; danger?: boolean }) {
  const palette = usePalette();

  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={{
        flexDirection: 'row',
        justifyContent: 'space-between',
        alignItems: 'center',
        paddingVertical: 14,
        borderBottomWidth: 1,
        borderBottomColor: palette.border,
      }}
    >
      <Text style={danger ? { color: palette.danger } : undefined}>{label}</Text>
      <Text muted numberOfLines={1} style={{ maxWidth: '60%', textAlign: 'right' }}>
        {value ?? '›'}
      </Text>
    </Pressable>
  );
}

export function Notice({ children, tone = 'info' }: { children: ReactNode; tone?: 'info' | 'warning' }) {
  const palette = usePalette();

  return (
    <View
      style={{
        backgroundColor: tone === 'warning' ? palette.warningBackground : palette.surface,
        borderRadius: radius.sm,
        padding: spacing.md,
      }}
    >
      <Text variant="caption" style={{ color: tone === 'warning' ? palette.warningText : palette.text }}>
        {children}
      </Text>
    </View>
  );
}

export function Centered({ children }: { children: ReactNode }) {
  return <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', padding: spacing.lg, gap: spacing.md }}>{children}</View>;
}

export function Loading() {
  return (
    <Centered>
      <ActivityIndicator />
    </Centered>
  );
}

export function Avatar({ name, size = 40 }: { name: string; size?: number }) {
  const palette = usePalette();
  const initials = name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toLocaleUpperCase('tr-TR'))
    .join('');

  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: palette.accentSoft,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      <RNText style={{ color: palette.accent, fontWeight: '600', fontSize: size * 0.38 }}>{initials}</RNText>
    </View>
  );
}

export function Chip({ label, active, onPress }: { label: string; active: boolean; onPress: () => void }) {
  const palette = usePalette();

  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={{
        paddingHorizontal: 14,
        paddingVertical: 8,
        borderRadius: 999,
        backgroundColor: active ? palette.text : palette.surface,
      }}
    >
      <RNText style={{ color: active ? palette.background : palette.text, fontSize: 14 }}>{label}</RNText>
    </Pressable>
  );
}
