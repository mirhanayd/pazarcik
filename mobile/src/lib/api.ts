import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { API_BASE } from './config';
import { locale, t } from './i18n';

const TOKEN_KEY = 'pazarcik.token';

let token: string | null = null;

export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
  }

  firstError(): string {
    const first = Object.values(this.errors)[0]?.[0];

    return first ?? this.message;
  }
}

const storage = {
  get: (): Promise<string | null> =>
    Platform.OS === 'web' ? Promise.resolve(globalThis.localStorage?.getItem(TOKEN_KEY) ?? null) : SecureStore.getItemAsync(TOKEN_KEY),
  set: async (value: string): Promise<void> => {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.setItem(TOKEN_KEY, value);
    } else {
      await SecureStore.setItemAsync(TOKEN_KEY, value);
    }
  },
  remove: async (): Promise<void> => {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.removeItem(TOKEN_KEY);
    } else {
      await SecureStore.deleteItemAsync(TOKEN_KEY);
    }
  },
};

export async function loadToken(): Promise<string | null> {
  token = await storage.get();

  return token;
}

export async function saveToken(value: string | null): Promise<void> {
  token = value;

  if (value) {
    await storage.set(value);
  } else {
    await storage.remove();
  }
}

export function hasToken(): boolean {
  return token !== null;
}

type Query = Record<string, string | number | boolean | null | undefined>;

type Options = {
  query?: Query;
  json?: unknown;
  form?: FormData;
};

function buildUrl(path: string, query?: Query): string {
  const params = Object.entries(query ?? {})
    .filter(([, value]) => value !== undefined && value !== null && value !== '')
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`)
    .join('&');

  return `${API_BASE}${path}${params ? `?${params}` : ''}`;
}

export async function api<T>(method: 'GET' | 'POST' | 'PATCH' | 'DELETE', path: string, options: Options = {}): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Accept-Language': locale,
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let body: string | FormData | undefined;

  if (options.form) {
    body = options.form;
  } else if (options.json !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(options.json);
  }

  let response: Response;

  try {
    response = await fetch(buildUrl(path, options.query), { method, headers, body });
  } catch {
    throw new ApiError(t('common.offline'), 0);
  }

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401) {
      await saveToken(null);
    }

    throw new ApiError(
      typeof payload?.message === 'string' ? payload.message : t('common.error'),
      response.status,
      payload?.errors ?? {},
    );
  }

  return payload as T;
}

export type UploadImage = { uri: string; name: string; type: string };

export function appendImage(form: FormData, field: string, image: UploadImage): void {
  form.append(field, image as unknown as Blob);
}
