import { useQueryClient } from '@tanstack/react-query';
import { useEffect } from 'react';
import { AppState } from 'react-native';
import { api } from './api';
import { useMeta } from './queries';
import type { Meta } from './types';

type Config = NonNullable<Meta['realtime']>;

type Frame = { event: string; channel?: string; data?: string | Record<string, unknown> };

type InboxEvent = { conversation?: { id?: number } };

type OrderEvent = { code?: string };

type Listener = { channel: string; event: string; handle: (data: unknown) => void };

function socketUrl(config: Config): string {
  const scheme = config.scheme === 'https' ? 'wss' : 'ws';

  return `${scheme}://${config.host}:${config.port}/app/${config.key}?protocol=7&client=js&version=8.4.0&flash=false`;
}

function parse<T>(value: unknown): T | null {
  if (typeof value !== 'string') {
    return (value as T) ?? null;
  }

  try {
    return JSON.parse(value) as T;
  } catch {
    return null;
  }
}

function connect(config: Config, listeners: Listener[]): () => void {
  let socket: WebSocket | null = null;
  let closed = false;
  let retry: ReturnType<typeof setTimeout> | null = null;
  let attempt = 0;

  const open = () => {
    socket = new WebSocket(socketUrl(config));

    socket.onmessage = async (message) => {
      const frame = parse<Frame>(message.data);

      if (!frame) {
        return;
      }

      if (frame.event === 'pusher:connection_established') {
        attempt = 0;
        const data = parse<{ socket_id: string }>(frame.data);

        if (!data) {
          return;
        }

        try {
          await Promise.all(
            listeners.map(async ({ channel }) => {
              const { auth } = await api<{ auth: string }>('POST', '/broadcasting/auth', {
                json: { socket_id: data.socket_id, channel_name: channel },
              });
              socket?.send(JSON.stringify({ event: 'pusher:subscribe', data: { auth, channel } }));
            }),
          );
        } catch {
          socket?.close();
        }

        return;
      }

      if (frame.event === 'pusher:ping') {
        socket?.send(JSON.stringify({ event: 'pusher:pong', data: {} }));

        return;
      }

      listeners
        .filter(({ channel, event }) => frame.channel === channel && frame.event === event)
        .forEach(({ handle }) => handle(parse<unknown>(frame.data)));
    };

    socket.onclose = () => {
      if (closed) {
        return;
      }

      attempt += 1;
      retry = setTimeout(open, Math.min(30000, 1000 * 2 ** attempt));
    };
  };

  open();

  return () => {
    closed = true;

    if (retry) {
      clearTimeout(retry);
    }

    socket?.close();
  };
}

export function useRealtime(userId: number | null): void {
  const meta = useMeta();
  const queryClient = useQueryClient();
  const configKey = meta.data?.realtime ? JSON.stringify(meta.data.realtime) : null;

  useEffect(() => {
    if (!configKey || userId === null) {
      return;
    }

    const config = JSON.parse(configKey) as Config;

    let disconnect: (() => void) | null = null;

    const refreshOrders = (code?: string) => {
      queryClient.invalidateQueries({ queryKey: ['orders'] });
      queryClient.invalidateQueries({ queryKey: ['me', 'stores'] });
      queryClient.invalidateQueries({ queryKey: code ? ['order', code] : ['order'] });
    };

    const listeners: Listener[] = [
      {
        channel: `private-users.${userId}.inbox`,
        event: 'inbox.message.created',
        handle: (data) => {
          const id = (data as InboxEvent | null)?.conversation?.id;
          queryClient.invalidateQueries({ queryKey: ['inbox'] });

          if (id) {
            queryClient.invalidateQueries({ queryKey: ['thread', id] });
          }
        },
      },
      {
        channel: `private-users.${userId}.orders`,
        event: 'order.updated',
        handle: (data) => refreshOrders((data as OrderEvent | null)?.code),
      },
    ];

    const start = () => {
      disconnect?.();
      disconnect = connect(config, listeners);
    };

    start();

    const subscription = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        start();
        queryClient.invalidateQueries({ queryKey: ['inbox'] });
        refreshOrders();
      } else {
        disconnect?.();
        disconnect = null;
      }
    });

    return () => {
      subscription.remove();
      disconnect?.();
    };
  }, [configKey, userId, queryClient]);
}
