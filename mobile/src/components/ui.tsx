import Ionicons from '@expo/vector-icons/Ionicons';
import { Image } from 'expo-image';
import { useRef, useState, type ComponentProps, type ComponentRef, type ReactNode } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Pressable,
  RefreshControl,
  Switch,
  Text as RNText,
  TextInput,
  View,
  type StyleProp,
  type TextInputProps,
  type TextStyle,
  type ViewStyle,
} from 'react-native';
import { t } from '@/lib/i18n';
import { radius, spacing, type, usePalette } from '@/lib/theme';

export type IconName = ComponentProps<typeof Ionicons>['name'];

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
        accessibilityLabel={label}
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

export function KeyboardSpace({ children }: { children: ReactNode }) {
  const frame = useRef<ComponentRef<typeof View>>(null);
  const [top, setTop] = useState(0);

  return (
    <View ref={frame} onLayout={() => frame.current?.measureInWindow((_x, y) => setTop(y))} style={{ flex: 1 }}>
      <KeyboardAvoidingView behavior="padding" keyboardVerticalOffset={top} style={{ flex: 1 }}>
        {children}
      </KeyboardAvoidingView>
    </View>
  );
}

export function Segmented<T extends string>({
  options,
  value,
  onChange,
}: {
  options: { value: T; label: string; marked?: boolean }[];
  value: T;
  onChange: (value: T) => void;
}) {
  const palette = usePalette();

  return (
    <View accessibilityRole="tablist" style={{ flexDirection: 'row', padding: 3, borderRadius: radius.md, backgroundColor: palette.surface }}>
      {options.map((option) => {
        const active = option.value === value;

        return (
          <Pressable
            key={option.value}
            accessibilityRole="tab"
            accessibilityState={{ selected: active }}
            onPress={() => onChange(option.value)}
            style={{
              flex: 1,
              minHeight: 40,
              alignItems: 'center',
              justifyContent: 'center',
              borderRadius: 10,
              backgroundColor: active ? palette.raised : 'transparent',
            }}
          >
            <RNText
              numberOfLines={1}
              style={{ fontSize: 15, fontWeight: active ? '600' : '400', color: active ? palette.text : palette.textSecondary }}
            >
              {option.label}
            </RNText>
            {option.marked ? (
              <View style={{ position: 'absolute', top: 6, right: 6, width: 6, height: 6, borderRadius: 3, backgroundColor: palette.danger }} />
            ) : null}
          </Pressable>
        );
      })}
    </View>
  );
}

export function RoundButton({
  icon,
  label,
  onPress,
  disabled = false,
}: {
  icon: IconName;
  label: string;
  onPress: () => void;
  disabled?: boolean;
}) {
  const palette = usePalette();

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      onPress={onPress}
      disabled={disabled}
      hitSlop={6}
      style={{
        width: 36,
        height: 36,
        borderRadius: 18,
        borderWidth: 1,
        borderColor: palette.border,
        alignItems: 'center',
        justifyContent: 'center',
        opacity: disabled ? 0.4 : 1,
      }}
    >
      <Ionicons name={icon} size={20} color={palette.text} />
    </Pressable>
  );
}

export function Stepper({ value, min, max, onChange }: { value: number; min: number; max: number; onChange: (value: number) => void }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: spacing.sm }}>
      <RoundButton icon="remove" label={t('basket.less')} onPress={() => onChange(value - 1)} disabled={value <= min} />
      <Text style={{ minWidth: 26, textAlign: 'center', fontWeight: '600' }}>{value}</Text>
      <RoundButton icon="add" label={t('basket.more')} onPress={() => onChange(value + 1)} disabled={value >= max} />
    </View>
  );
}

export function Picture({ url, icon, size }: { url: string | null; icon: IconName; size: number }) {
  const palette = usePalette();

  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: radius.md,
        overflow: 'hidden',
        backgroundColor: palette.surface,
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      {url ? (
        <Image source={{ uri: url }} style={{ width: size, height: size }} contentFit="cover" transition={0} />
      ) : (
        <Ionicons name={icon} size={size * 0.4} color={palette.textSecondary} />
      )}
    </View>
  );
}

export function Amount({ label, value, strong = false }: { label: string; value: string; strong?: boolean }) {
  const weight = strong ? ({ fontWeight: '600' } as const) : undefined;

  return (
    <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: spacing.md }}>
      <Text muted={!strong} style={weight}>
        {label}
      </Text>
      <Text style={weight}>{value}</Text>
    </View>
  );
}

export function Card({ children, style }: { children: ReactNode; style?: StyleProp<ViewStyle> }) {
  const palette = usePalette();

  return (
    <View style={[{ borderWidth: 1, borderColor: palette.border, borderRadius: radius.lg, padding: spacing.md, gap: spacing.md }, style]}>
      {children}
    </View>
  );
}

export function SearchInput(props: TextInputProps) {
  const palette = usePalette();

  return (
    <TextInput
      placeholderTextColor={palette.textSecondary}
      returnKeyType="search"
      autoCorrect={false}
      accessibilityLabel={props.placeholder}
      {...props}
      style={[
        {
          backgroundColor: palette.surface,
          borderRadius: radius.md,
          paddingHorizontal: spacing.md,
          paddingVertical: 12,
          fontSize: 16,
          color: palette.text,
        },
        props.style,
      ]}
    />
  );
}

export function Centered({ children }: { children: ReactNode }) {
  return <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', padding: spacing.lg, gap: spacing.md }}>{children}</View>;
}

export function Toggle({ label, value, onChange }: { label: string; value: boolean; onChange: (value: boolean) => void }) {
  const palette = usePalette();

  return (
    <Switch
      accessibilityLabel={label}
      value={value}
      onValueChange={onChange}
      trackColor={{ true: palette.accent, false: palette.border }}
      thumbColor="#FFFFFF"
    />
  );
}

export function Refresh({ refreshing, onRefresh, ...props }: { refreshing: boolean; onRefresh: () => unknown }) {
  return (
    <RefreshControl
      {...props}
      refreshing={refreshing}
      onRefresh={() => {
        onRefresh();
      }}
    />
  );
}

export function Failed({ onRetry }: { onRetry: () => void }) {
  return (
    <Centered>
      <Text muted>{t('common.offline')}</Text>
      <Button title={t('common.retry')} kind="secondary" onPress={onRetry} style={{ alignSelf: 'stretch' }} />
    </Centered>
  );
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
      accessibilityState={{ selected: active }}
      onPress={onPress}
      hitSlop={{ top: 5, bottom: 5 }}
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
