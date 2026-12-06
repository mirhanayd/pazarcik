import { router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView } from 'react-native';
import { Button, Field, Text } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';

export default function LoginScreen() {
  const palette = usePalette();
  const { login } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    setBusy(true);
    setError(null);

    try {
      await login(email.trim(), password);
      router.back();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.firstError() : t('common.error'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
        <Field label={t('auth.email')} value={email} onChangeText={setEmail} autoCapitalize="none" keyboardType="email-address" autoComplete="email" />
        <Field label={t('auth.password')} value={password} onChangeText={setPassword} secureTextEntry autoComplete="password" />
        {error ? <Text style={{ color: palette.danger }}>{error}</Text> : null}
        <Button title={t('auth.login')} onPress={submit} loading={busy} disabled={!email || !password} />
        <Pressable accessibilityRole="link" onPress={() => router.replace('/register')}>
          <Text style={{ color: palette.accent, textAlign: 'center' }}>{t('auth.noAccount')}</Text>
        </Pressable>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
