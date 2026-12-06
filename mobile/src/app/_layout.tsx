import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useState } from 'react';
import { AuthProvider } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { usePalette } from '@/lib/theme';

export default function RootLayout() {
  const palette = usePalette();
  const [client] = useState(
    () => new QueryClient({ defaultOptions: { queries: { retry: 1, staleTime: 30000 } } }),
  );

  return (
    <QueryClientProvider client={client}>
      <AuthProvider>
        <StatusBar style="auto" />
        <Stack
          screenOptions={{
            animation: 'none',
            headerShadowVisible: false,
            headerTintColor: palette.accent,
            headerTitleStyle: { color: palette.text },
            headerStyle: { backgroundColor: palette.background },
            contentStyle: { backgroundColor: palette.background },
            headerBackButtonDisplayMode: 'minimal',
          }}
        >
          <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
          <Stack.Screen name="listing/[id]" options={{ title: '' }} />
          <Stack.Screen name="conversation/[id]" options={{ title: t('inbox.title') }} />
          <Stack.Screen name="offers" options={{ title: t('profile.offers') }} />
          <Stack.Screen name="login" options={{ title: t('auth.login'), presentation: 'modal' }} />
          <Stack.Screen name="register" options={{ title: t('auth.register'), presentation: 'modal' }} />
        </Stack>
      </AuthProvider>
    </QueryClientProvider>
  );
}
