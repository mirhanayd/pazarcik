import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, ScrollView } from 'react-native';
import { AccountFields, EMPTY_ACCOUNT, isAccountComplete } from '@/components/AccountFields';
import { Button, KeyboardSpace, Text } from '@/components/ui';
import { errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { spacing, usePalette } from '@/lib/theme';

export default function RegisterScreen() {
  const palette = usePalette();
  const { register } = useAuth();
  const [account, setAccount] = useState(EMPTY_ACCOUNT);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [problem, setProblem] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async () => {
    setBusy(true);
    setErrors({});
    setProblem(null);

    try {
      await register(account.name.trim(), account.email.trim(), account.password);
      router.back();
    } catch (error) {
      const invalid = fieldErrors(error);
      setErrors(invalid);
      setProblem(Object.keys(invalid).length === 0 ? errorMessage(error) : null);
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardSpace>
      <ScrollView contentContainerStyle={{ padding: spacing.md, gap: spacing.lg }} keyboardShouldPersistTaps="handled">
        <AccountFields account={account} errors={errors} onChange={setAccount} />
        {problem ? <Text style={{ color: palette.danger }}>{problem}</Text> : null}
        <Button title={t('auth.register')} onPress={submit} loading={busy} disabled={!isAccountComplete(account)} />
        <Pressable accessibilityRole="link" onPress={() => router.replace('/login')}>
          <Text style={{ color: palette.accent, textAlign: 'center' }}>{t('auth.haveAccount')}</Text>
        </Pressable>
      </ScrollView>
    </KeyboardSpace>
  );
}
