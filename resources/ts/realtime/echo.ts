import type Echo from 'laravel-echo';

export type UserChannel = 'inbox' | 'orders';

interface RealtimeSettings {
    readonly user: string;
    readonly key: string;
    readonly host: string;
    readonly port: number;
    readonly secure: boolean;
}

let connection: Promise<Echo<'reverb'>> | null = null;

function readSettings(): RealtimeSettings | null {
    const { realtimeUser, realtimeKey, realtimeHost, realtimePort, realtimeScheme } = document.body.dataset;

    if (realtimeUser === undefined || realtimeKey === undefined || realtimeHost === undefined) {
        return null;
    }

    return {
        user: realtimeUser,
        key: realtimeKey,
        host: realtimeHost,
        port: Number(realtimePort ?? 443),
        secure: realtimeScheme === 'https',
    };
}

async function open(settings: RealtimeSettings): Promise<Echo<'reverb'>> {
    const [{ default: Client }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);

    return new Client({
        broadcaster: 'reverb',
        Pusher,
        key: settings.key,
        wsHost: settings.host,
        wsPort: settings.port,
        wssPort: settings.port,
        forceTLS: settings.secure,
        enabledTransports: ['ws', 'wss'],
    });
}

export function subscribe<T>(
    channel: UserChannel,
    event: string,
    guard: (payload: unknown) => payload is T,
    listener: (payload: T) => void,
): void {
    const settings = readSettings();

    if (settings === null) {
        return;
    }

    connection ??= open(settings);

    void connection.then((client) => {
        client.private(`users.${settings.user}.${channel}`).listen(`.${event}`, (payload: unknown) => {
            if (guard(payload)) {
                listener(payload);
            }
        });
    });
}
