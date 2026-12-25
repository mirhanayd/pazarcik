import Ionicons from '@expo/vector-icons/Ionicons';
import { Tabs } from 'expo-router';
import type { ComponentProps } from 'react';
import type { ColorValue } from 'react-native';
import { useAuth } from '@/lib/auth';
import { t } from '@/lib/i18n';
import { useInbox, useMyStores } from '@/lib/queries';
import { usePalette } from '@/lib/theme';

type IconName = ComponentProps<typeof Ionicons>['name'];

function icon(name: IconName) {
  function TabIcon({ color, size }: { color: ColorValue; size: number }) {
    return <Ionicons name={name} color={typeof color === 'string' ? color : undefined} size={size} />;
  }

  return TabIcon;
}

export default function TabsLayout() {
  const palette = usePalette();
  const { user } = useAuth();
  const inbox = useInbox(Boolean(user));
  const stores = useMyStores(Boolean(user));
  const unread = inbox.data?.unread_total ?? 0;
  const waiting = stores.data?.data.reduce((sum, store) => sum + store.waiting_orders, 0) ?? 0;

  return (
    <Tabs
      screenOptions={{
        animation: 'none',
        headerShadowVisible: false,
        headerStyle: { backgroundColor: palette.background },
        headerTitleStyle: { color: palette.text },
        tabBarActiveTintColor: palette.accent,
        tabBarInactiveTintColor: palette.textSecondary,
        tabBarStyle: { backgroundColor: palette.background, borderTopColor: palette.border },
        sceneStyle: { backgroundColor: palette.background },
      }}
    >
      <Tabs.Screen name="index" options={{ title: t('tabs.home'), headerShown: false, tabBarIcon: icon('home-outline') }} />
      <Tabs.Screen name="search" options={{ title: t('tabs.search'), headerShown: false, tabBarIcon: icon('search-outline') }} />
      <Tabs.Screen name="sell" options={{ title: t('tabs.sell'), tabBarIcon: icon('add-circle-outline') }} />
      <Tabs.Screen
        name="inbox"
        options={{
          title: t('tabs.inbox'),
          tabBarIcon: icon('chatbubble-outline'),
          tabBarBadge: unread > 0 ? unread : undefined,
        }}
      />
      <Tabs.Screen
        name="profile"
        options={{
          title: t('tabs.profile'),
          tabBarIcon: icon('person-outline'),
          tabBarBadge: waiting > 0 ? waiting : undefined,
        }}
      />
    </Tabs>
  );
}
