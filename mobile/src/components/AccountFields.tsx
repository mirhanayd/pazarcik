import { View } from 'react-native';
import { t } from '@/lib/i18n';
import { spacing } from '@/lib/theme';
import { Field, Text, Toggle } from './ui';

export type Account = { name: string; email: string; password: string; accepted: boolean };

export const EMPTY_ACCOUNT: Account = { name: '', email: '', password: '', accepted: false };

export function isAccountComplete({ name, email, password, accepted }: Account): boolean {
  return Boolean(name.trim() && email.trim()) && password.length >= 8 && accepted;
}

export function AccountFields({
  account,
  errors,
  onChange,
}: {
  account: Account;
  errors: Record<string, string>;
  onChange: (account: Account) => void;
}) {
  const change = (values: Partial<Account>) => onChange({ ...account, ...values });

  return (
    <>
      <Field
        label={t('auth.name')}
        value={account.name}
        onChangeText={(name) => change({ name })}
        autoComplete="name"
        maxLength={80}
        error={errors.name}
      />
      <Field
        label={t('auth.email')}
        value={account.email}
        onChangeText={(email) => change({ email })}
        autoCapitalize="none"
        keyboardType="email-address"
        autoComplete="email"
        error={errors.email}
      />
      <Field
        label={t('auth.password')}
        value={account.password}
        onChangeText={(password) => change({ password })}
        secureTextEntry
        autoComplete="new-password"
        error={errors.password}
      />
      <View style={{ flexDirection: 'row', gap: spacing.md, alignItems: 'center' }}>
        <Toggle label={t('auth.terms')} value={account.accepted} onChange={(accepted) => change({ accepted })} />
        <Text variant="caption" style={{ flex: 1 }}>
          {t('auth.terms')}
        </Text>
      </View>
    </>
  );
}
