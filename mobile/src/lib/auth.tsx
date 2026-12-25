import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { AppState } from 'react-native';
import { api, hasToken, loadToken, saveToken } from './api';
import { registerForPush, unregisterPush } from './push';
import type { User } from './types';

type AuthState = {
  user: User | null;
  ready: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (name: string, email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  deleteAccount: (password: string) => Promise<void>;
  refresh: () => Promise<void>;
};

const AuthContext = createContext<AuthState | null>(null);

type TokenResponse = { token: string; user: User };

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);
  const queryClient = useQueryClient();

  const refresh = useCallback(async () => {
    if (!hasToken()) {
      setUser(null);

      return;
    }

    try {
      const me = await api<{ user: User }>('GET', '/me');
      setUser(me.user);
    } catch {
      setUser((current) => (hasToken() ? current : null));
    }
  }, []);

  useEffect(() => {
    loadToken()
      .then(async (stored) => {
        if (stored) {
          await refresh();
          registerForPush().catch(() => undefined);
        }
      })
      .finally(() => setReady(true));
  }, [refresh]);

  useEffect(() => {
    const subscription = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        refresh();
      }
    });

    return () => subscription.remove();
  }, [refresh]);

  const start = useCallback(
    async (response: TokenResponse) => {
      await saveToken(response.token);
      setUser(response.user);
      queryClient.invalidateQueries();
      registerForPush().catch(() => undefined);
    },
    [queryClient],
  );

  const value = useMemo<AuthState>(
    () => ({
      user,
      ready,
      refresh,
      login: async (email, password) => {
        await start(await api<TokenResponse>('POST', '/auth/login', { json: { email, password, device_name: 'mobile' } }));
      },
      register: async (name, email, password) => {
        await start(
          await api<TokenResponse>('POST', '/auth/register', {
            json: { name, email, password, accept_terms: true, device_name: 'mobile' },
          }),
        );
      },
      logout: async () => {
        await unregisterPush().catch(() => undefined);
        await api('POST', '/auth/logout').catch(() => undefined);
        await saveToken(null);
        setUser(null);
        queryClient.clear();
      },
      deleteAccount: async (password) => {
        await api('DELETE', '/me', { json: { password } });
        await saveToken(null);
        setUser(null);
        queryClient.clear();
      },
    }),
    [user, ready, refresh, start, queryClient],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth must be used inside AuthProvider');
  }

  return context;
}
