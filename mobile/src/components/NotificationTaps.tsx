import * as Notifications from 'expo-notifications';
import { useRouter, type Href } from 'expo-router';
import { useEffect } from 'react';

function destination(data: Record<string, unknown> | undefined): Href | null {
  switch (data?.type) {
    case 'order':
      return data.role === 'store'
        ? { pathname: '/merchant/[id]', params: { id: String(data.store_id), section: 'orders' } }
        : { pathname: '/orders/[code]', params: { code: String(data.code) } };
    case 'store':
      return '/merchant';
    case 'message':
      return { pathname: '/conversation/[id]', params: { id: String(data.conversation_id) } };
    case 'offer':
      return '/offers';
    default:
      return null;
  }
}

export function NotificationTaps() {
  const router = useRouter();
  const response = Notifications.useLastNotificationResponse();

  useEffect(() => {
    if (!response) {
      return;
    }

    const href = destination(response.notification.request.content.data);
    Notifications.clearLastNotificationResponse();

    if (href) {
      router.push(href);
    }
  }, [response, router]);

  return null;
}
