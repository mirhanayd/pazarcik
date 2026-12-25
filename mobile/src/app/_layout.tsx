import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useState } from 'react';
import { Platform } from 'react-native';
import { NotificationTaps } from '@/components/NotificationTaps';
import { AuthProvider, useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { useRealtime } from '@/lib/realtime';
import { ShoppingProvider } from '@/lib/shopping';
import { usePalette } from '@/lib/theme';

export const unstable_settings = { anchor: '(tabs)' };

function Realtime() {
  const { user } = useAuth();
  useRealtime(user?.id ?? null);

  return null;
}

export default function RootLayout() {
  const palette = usePalette();
  const [client] = useState(
    () => new QueryClient({ defaultOptions: { queries: { retry: 1, staleTime: 30000 } } }),
  );

  return (
    <QueryClientProvider client={client}>
      <AuthProvider>
        <ShoppingProvider>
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
            <Stack.Screen name="store/[id]" options={{ title: '' }} />
            <Stack.Screen name="product/[id]" options={{ title: '', presentation: 'modal' }} />
            <Stack.Screen name="basket/[id]" options={{ title: t('basket.title') }} />
            <Stack.Screen name="orders/index" options={{ title: t('orders.mine') }} />
            <Stack.Screen name="orders/[code]" options={{ title: '' }} />
            <Stack.Screen name="merchant/index" options={{ title: t('merchant.mine') }} />
            <Stack.Screen name="merchant/new" options={{ title: t('merchant.new') }} />
            <Stack.Screen name="merchant/[id]" options={{ title: '' }} />
            <Stack.Screen name="login" options={{ title: t('auth.login'), presentation: 'modal' }} />
            <Stack.Screen name="register" options={{ title: t('auth.register'), presentation: 'modal' }} />
          </Stack>
          <Realtime />
          {Platform.OS === 'web' ? null : <NotificationTaps />}
        </ShoppingProvider>
      </AuthProvider>
    </QueryClientProvider>
  );
}
