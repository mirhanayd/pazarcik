import { router } from 'expo-router';
import type { ReactNode } from 'react';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { Button, Centered, Loading, Text } from './ui';

export function AuthGate({ children, footer }: { children: ReactNode; footer?: ReactNode }) {
  const { user, ready } = useAuth();

  if (!ready) {
    return <Loading />;
  }

  if (!user) {
    return (
      <Centered>
        <Text muted style={{ textAlign: 'center' }}>
          {t('auth.required')}
        </Text>
        <Button title={t('auth.login')} onPress={() => router.push('/login')} style={{ alignSelf: 'stretch' }} />
        <Button
          title={t('auth.register')}
          kind="secondary"
          onPress={() => router.push('/register')}
          style={{ alignSelf: 'stretch' }}
        />
        {footer}
      </Centered>
    );
  }

  return <>{children}</>;
}
