import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { AndroidImportance } from 'expo-notifications';
import { Platform } from 'react-native';
import { api } from './api';
import { t } from './i18n';

let currentToken: string | null = null;

function projectId(): string | undefined {
  const fromConfig = Constants.expoConfig?.extra?.eas?.projectId as string | undefined;

  return fromConfig || Constants.easConfig?.projectId || undefined;
}

export async function registerForPush(): Promise<void> {
  const id = projectId();

  if (!Device.isDevice || !id) {
    return;
  }

  if (Platform.OS === 'android') {
    await Notifications.setNotificationChannelAsync('default', {
      name: t('push.general'),
      importance: AndroidImportance.DEFAULT,
    });
    await Notifications.setNotificationChannelAsync('orders', {
      name: t('push.orders'),
      importance: AndroidImportance.HIGH,
      sound: 'default',
      vibrationPattern: [0, 400, 200, 400],
    });
  }

  const existing = await Notifications.getPermissionsAsync();
  const status = existing.granted ? existing : await Notifications.requestPermissionsAsync();

  if (!status.granted) {
    return;
  }

  const { data } = await Notifications.getExpoPushTokenAsync({ projectId: id });
  currentToken = data;

  await api('POST', '/devices', { json: { token: data, platform: Platform.OS === 'ios' ? 'ios' : 'android' } });
}

export async function unregisterPush(): Promise<void> {
  if (!currentToken) {
    return;
  }

  await api('DELETE', '/devices', { json: { token: currentToken } });
  currentToken = null;
}
