import { router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, Switch, View } from 'react-native';
import { Button, Field, Text } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';

export default function RegisterScreen() {
  const palette = usePalette();
  const { register } = useAuth();
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [accepted, setAccepted] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    setBusy(true);
    setErrors({});

    try {
      await register(name.trim(), email.trim(), password);
      router.back();
    } catch (caught) {
      if (caught instanceof ApiError) {
        setErrors({
          ...Object.fromEntries(Object.entries(caught.errors).map(([key, value]) => [key, value[0]])),
          form: Object.keys(caught.errors).length === 0 ? caught.message : '',
        });
      } else {
        setErrors({ form: t('common.error') });
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
        <Field label={t('auth.name')} value={name} onChangeText={setName} autoComplete="name" error={errors.name} />
        <Field
          label={t('auth.email')}
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          keyboardType="email-address"
          autoComplete="email"
          error={errors.email}
        />
        <Field
          label={t('auth.password')}
          value={password}
          onChangeText={setPassword}
          secureTextEntry
          autoComplete="new-password"
          error={errors.password}
        />
        <View style={{ flexDirection: 'row', gap: spacing.md, alignItems: 'center' }}>
          <Switch value={accepted} onValueChange={setAccepted} />
          <Text variant="caption" style={{ flex: 1 }}>
            {t('auth.terms')}
          </Text>
        </View>
        {errors.form ? <Text style={{ color: palette.danger }}>{errors.form}</Text> : null}
        <Button title={t('auth.register')} onPress={submit} loading={busy} disabled={!name || !email || password.length < 8 || !accepted} />
        <Pressable accessibilityRole="link" onPress={() => router.replace('/login')}>
          <Text style={{ color: palette.accent, textAlign: 'center' }}>{t('auth.haveAccount')}</Text>
        </Pressable>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
